<?php

namespace Tests\Feature\SalesMission;

use App\Models\FeedbackSurvey;
use Tests\TestCase;

class FeedbackSurveyReportUrlTest extends TestCase
{
    public function test_attachment_urls_use_the_public_attachment_route(): void
    {
        $survey = (new FeedbackSurvey)->forceFill([
            'survey_token' => 'survey-token',
            'url_slug' => 'sales-blitz-example',
            'visit_photo_path' => 'feedback-surveys/example/visit-photo.jpg',
            'business_card_path' => 'feedback-surveys/example/business-card.png',
        ]);

        $this->assertSame(
            route('sales_mission.surveys.public.attachment', [
                'identifier' => 'sales-blitz-example',
                'type' => 'visit-photo',
            ]),
            $survey->visit_photo_url
        );

        $this->assertSame(
            route('sales_mission.surveys.public.attachment', [
                'identifier' => 'sales-blitz-example',
                'type' => 'business-card',
            ]),
            $survey->business_card_url
        );
    }

    public function test_attachment_urls_are_null_when_no_file_was_uploaded(): void
    {
        $survey = (new FeedbackSurvey)->forceFill([
            'survey_token' => 'survey-token',
        ]);

        $this->assertNull($survey->visit_photo_url);
        $this->assertNull($survey->business_card_url);
    }
}
