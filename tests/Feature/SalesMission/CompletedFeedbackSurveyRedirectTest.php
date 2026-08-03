<?php

namespace Tests\Feature\SalesMission;

use App\Domains\Sales\Controllers\SalesMission\FeedbackSurveyController;
use App\Services\FontneService;
use Mockery;
use Tests\TestCase;

class CompletedFeedbackSurveyRedirectTest extends TestCase
{
    public function test_completed_survey_redirects_to_its_public_feedback_view(): void
    {
        $identifier = 'nindy-amalia-werkudara';
        $survey = (object) ['is_completed' => true];

        Mockery::mock('alias:App\Models\FeedbackSurvey')
            ->shouldReceive('findByIdentifier')
            ->once()
            ->with($identifier)
            ->andReturn($survey);

        $controller = new FeedbackSurveyController(Mockery::mock(FontneService::class));
        $response = $controller->publicSurvey($identifier);

        $this->assertSame(
            route('sales_mission.surveys.public.view_feedback', ['identifier' => $identifier]),
            $response->getTargetUrl(),
        );
    }
}
