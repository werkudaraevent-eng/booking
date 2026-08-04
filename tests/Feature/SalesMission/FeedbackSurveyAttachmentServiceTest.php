<?php

namespace Tests\Feature\SalesMission;

use App\Domains\Sales\Services\FeedbackSurveyAttachmentService;
use App\Models\FeedbackSurvey;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class FeedbackSurveyAttachmentServiceTest extends TestCase
{
    public function test_optional_visit_attachments_are_stored_on_the_private_disk(): void
    {
        Storage::fake('local');

        $survey = (new FeedbackSurvey)->forceFill(['id' => 'survey-123']);
        $request = Request::create('/', 'POST', [], [], [
            'visit_photo' => UploadedFile::fake()->create('visit.jpg', 120, 'image/jpeg'),
            'business_card' => UploadedFile::fake()->create('card.png', 80, 'image/png'),
        ]);

        $updates = (new FeedbackSurveyAttachmentService)->store($request, $survey);

        $this->assertTrue($updates['has_documentation']);
        $this->assertTrue($updates['has_business_card']);
        Storage::disk('local')->assertExists($updates['visit_photo_path']);
        Storage::disk('local')->assertExists($updates['business_card_path']);
    }

    public function test_executable_files_are_rejected_by_attachment_validation(): void
    {
        $validator = Validator::make([
            'visit_photo' => UploadedFile::fake()->create('payload.php', 10, 'application/x-php'),
        ], FeedbackSurveyAttachmentService::validationRules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('visit_photo', $validator->errors()->toArray());
    }
}
