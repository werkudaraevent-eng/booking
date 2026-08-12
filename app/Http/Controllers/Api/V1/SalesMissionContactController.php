<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SalesMissionDetail;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SalesMissionContactController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'search' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'updated_since' => ['nullable', 'date'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'One or more query parameters are invalid.',
                    'details' => $validator->errors(),
                ],
            ], 422);
        }

        $filters = $validator->validated();
        $perPage = (int) ($filters['per_page'] ?? 50);

        $groups = $this->contactGroups($filters)->paginate($perPage)->withQueryString();
        $latestDetails = SalesMissionDetail::with(['activity.teamAssignments.team'])
            ->whereIn('id', collect($groups->items())->pluck('latest_detail_id'))
            ->get()
            ->keyBy('id');

        $data = collect($groups->items())->map(function ($group) use ($latestDetails) {
            $detail = $latestDetails->get($group->latest_detail_id);
            $activity = $detail?->activity;
            $updatedAt = collect([$group->detail_updated_at, $group->activity_updated_at])
                ->filter()
                ->max();

            return [
                'id' => hash('sha256', $group->company_key.'|'.$group->contact_key),
                'name' => $detail?->company_pic,
                'position' => $detail?->company_position,
                'phone' => $detail?->company_contact,
                'email' => $detail?->company_email,
                'company' => [
                    'name' => $detail?->company_name,
                    'address' => $detail?->company_address,
                    'city' => $activity?->city,
                    'province' => $activity?->province,
                ],
                'sales_mission' => [
                    'sales_name' => $activity?->name,
                    'assigned_teams' => $activity?->teamAssignments
                        ?->pluck('team.name')->filter()->unique()->values()->all() ?? [],
                    'total_visits' => (int) $group->total_visits,
                    'first_visit_at' => $this->isoDate($group->first_visit_at),
                    'last_visit_at' => $this->isoDate($group->last_visit_at),
                ],
                'source' => [
                    'latest_sales_mission_detail_id' => (int) $group->latest_detail_id,
                    'updated_at' => $this->isoDate($updatedAt),
                ],
            ];
        })->values();

        return response()->json([
            'api_version' => 'v1',
            'data' => $data,
            'meta' => $this->paginationMeta($groups),
            'links' => [
                'first' => $groups->url(1),
                'last' => $groups->url($groups->lastPage()),
                'prev' => $groups->previousPageUrl(),
                'next' => $groups->nextPageUrl(),
            ],
        ]);
    }

    private function contactGroups(array $filters)
    {
        $query = DB::table('sales_mission_details as smd')
            ->join('activities as a', 'a.id', '=', 'smd.activity_id')
            ->where('a.activity_type', 'Sales Mission')
            ->whereNotNull('smd.company_name')
            ->whereRaw("TRIM(smd.company_name) <> ''")
            ->whereNotNull('smd.company_pic')
            ->whereRaw("TRIM(smd.company_pic) <> ''")
            ->selectRaw('LOWER(TRIM(smd.company_name)) as company_key')
            ->selectRaw('LOWER(TRIM(smd.company_pic)) as contact_key')
            ->selectRaw('MAX(smd.id) as latest_detail_id')
            ->selectRaw('COUNT(*) as total_visits')
            ->selectRaw('MIN(a.start_datetime) as first_visit_at')
            ->selectRaw('MAX(a.start_datetime) as last_visit_at')
            ->selectRaw('MAX(smd.updated_at) as detail_updated_at')
            ->selectRaw('MAX(a.updated_at) as activity_updated_at')
            ->groupByRaw('LOWER(TRIM(smd.company_name)), LOWER(TRIM(smd.company_pic))')
            ->orderByDesc('last_visit_at')
            ->orderBy('company_key')
            ->orderBy('contact_key');

        if (! empty($filters['search'])) {
            $search = '%'.$filters['search'].'%';
            $query->where(function ($builder) use ($search) {
                $builder->where('smd.company_name', 'like', $search)
                    ->orWhere('smd.company_pic', 'like', $search)
                    ->orWhere('smd.company_position', 'like', $search)
                    ->orWhere('smd.company_contact', 'like', $search)
                    ->orWhere('smd.company_email', 'like', $search)
                    ->orWhere('a.city', 'like', $search)
                    ->orWhere('a.province', 'like', $search);
            });
        }

        if (! empty($filters['city'])) {
            $query->where('a.city', $filters['city']);
        }

        if (! empty($filters['province'])) {
            $query->where('a.province', $filters['province']);
        }

        if (! empty($filters['updated_since'])) {
            $updatedSince = Carbon::parse($filters['updated_since'])->utc()->format('Y-m-d H:i:s');
            $query->havingRaw(
                '(MAX(smd.updated_at) >= ? OR MAX(a.updated_at) >= ?)',
                [$updatedSince, $updatedSince]
            );
        }

        return $query;
    }

    private function isoDate(?string $value): ?string
    {
        return $value ? Carbon::parse($value)->toIso8601String() : null;
    }

    private function paginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'from' => $paginator->firstItem(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'to' => $paginator->lastItem(),
            'total' => $paginator->total(),
        ];
    }
}
