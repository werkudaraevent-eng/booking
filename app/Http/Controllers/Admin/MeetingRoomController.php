<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MeetingRoom;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MeetingRoomController extends Controller
{
    /**
     * Helper method untuk mendapatkan view berdasarkan role user
     */
    private function getViewByRole($adminView, $defaultView = null)
    {
        if (session('user_role') === 'superadmin') {
            $superadminView = str_replace('admin.', 'superadmin.', $adminView);

            if (view()->exists($superadminView)) {
                return $superadminView;
            }
        }

        return $defaultView ?: $adminView;
    }

    public function index()
    {
        $rooms = MeetingRoom::orderBy('name', 'asc')->get();
        $view = $this->getViewByRole('admin.meeting-rooms.index');

        return view($view, compact('rooms'));
    }

    public function create()
    {
        if (Auth::check() && Auth::user()->role === 'admin_bas') {
            return redirect()->route('bas.meeting_rooms');
        }

        if (Auth::check() && Auth::user()->role === 'superadmin') {
            return redirect()->route('superadmin.meeting_rooms.index');
        }

        return redirect()->route('admin.meeting_rooms.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'capacity' => 'nullable|integer|min:1',
            'min_capacity' => 'nullable|integer|min:1|lte:capacity',
            'facilities' => 'nullable|array',
            'facilities.*' => 'in:projector,whiteboard,ac,wifi',
        ], [
            'min_capacity.lte' => 'Kapasitas minimum tidak boleh lebih besar dari kapasitas maksimum.',
        ]);

        // Convert facilities array to JSON
        if (isset($validated['facilities'])) {
            $validated['facilities'] = json_encode($validated['facilities']);
        }

        MeetingRoom::create($validated);

        ActivityLogService::logCreate(
            'meeting_rooms',
            'Menambahkan meeting room baru: '.$validated['name'],
            $validated
        );

        $routeName = 'admin.meeting_rooms';
        if (session('user_role') === 'superadmin') {
            $routeName = 'superadmin.meeting_rooms';
        }

        return redirect()->route($routeName)->with('success', 'Meeting room berhasil ditambahkan!');
    }

    public function edit($id)
    {
        $room = MeetingRoom::findOrFail($id);
        $view = $this->getViewByRole('admin.meeting-rooms.edit');

        return view($view, compact('room'));
    }

    public function update(Request $request, $id)
    {
        $room = MeetingRoom::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'capacity' => 'nullable|integer|min:1',
            'min_capacity' => 'nullable|integer|min:1|lte:capacity',
            'facilities' => 'nullable|array',
            'facilities.*' => 'in:projector,whiteboard,ac,wifi',
        ], [
            'min_capacity.lte' => 'Kapasitas minimum tidak boleh lebih besar dari kapasitas maksimum.',
        ]);

        // Convert facilities array to JSON
        if (isset($validated['facilities'])) {
            $validated['facilities'] = json_encode($validated['facilities']);
        } else {
            $validated['facilities'] = null;
        }

        $room->update($validated);

        ActivityLogService::logUpdate(
            'meeting_rooms',
            'Mengupdate meeting room: '.$room->name,
            $validated
        );

        $routeName = 'admin.meeting_rooms';
        if (session('user_role') === 'superadmin') {
            $routeName = 'superadmin.meeting_rooms';
        }

        return redirect()->route($routeName)->with('success', 'Meeting room berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $room = MeetingRoom::findOrFail($id);
        $roomName = $room->name;
        $room->delete();

        ActivityLogService::logDelete(
            'meeting_rooms',
            'Menghapus meeting room: '.$roomName,
            ['id' => $id, 'name' => $roomName]
        );

        $routeName = 'admin.meeting_rooms';
        if (session('user_role') === 'superadmin') {
            $routeName = 'superadmin.meeting_rooms';
        }

        return redirect()->route($routeName)->with('success', 'Meeting room berhasil dihapus.');
    }
}
