<?php

namespace App\Domains\Sales\Services;

use App\Models\FeedbackSurvey;
use Illuminate\Http\Request;
use RuntimeException;

class FeedbackSurveyAttachmentService
{
    private const ATTACHMENTS = [
        'visit_photo' => [
            'path_column' => 'visit_photo_path',
            'flag_column' => 'has_documentation',
            'route_type' => 'visit-photo',
        ],
        'business_card' => [
            'path_column' => 'business_card_path',
            'flag_column' => 'has_business_card',
            'route_type' => 'business-card',
        ],
    ];

    public static function validationRules(): array
    {
        $imageRule = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'];

        return [
            'visit_photo' => $imageRule,
            'business_card' => $imageRule,
        ];
    }

    public function store(Request $request, FeedbackSurvey $survey): array
    {
        $updates = [];

        foreach (self::ATTACHMENTS as $input => $attachment) {
            if (! $request->hasFile($input)) {
                continue;
            }

            $path = $request->file($input)->store("feedback-surveys/{$survey->getKey()}", 'local');
            if (! $path) {
                throw new RuntimeException("Failed to store feedback survey attachment: {$input}");
            }

            $updates[$attachment['path_column']] = $path;
            $updates[$attachment['flag_column']] = true;
        }

        return $updates;
    }

    public static function pathColumnForType(string $type): ?string
    {
        foreach (self::ATTACHMENTS as $attachment) {
            if ($attachment['route_type'] === $type) {
                return $attachment['path_column'];
            }
        }

        return null;
    }
}
