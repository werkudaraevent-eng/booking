<?php

namespace App\Providers;

use App\Models\Activity;
use App\Services\FontneService;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register FontneService as a singleton
        $this->app->singleton(FontneService::class, function ($app) {
            return new FontneService;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('sales-contacts', function (Request $request) {
            $limit = max(1, (int) config('sales-contacts-api.rate_limit', 60));
            $tokenFingerprint = hash('sha256', (string) $request->bearerToken());

            return Limit::perMinute($limit)->by($tokenFingerprint);
        });

        // Add automatic status updates for activities based on current time
        Activity::retrieved(function ($activity) {
            if (! isset($activity->status)) {
                $now = Carbon::now();
                $startTime = $activity->start_datetime;
                $endTime = $activity->end_datetime;

                if ($now->lt($startTime)) {
                    $activity->setAttribute('status', 'scheduled');
                } elseif ($now->gte($startTime) && $now->lte($endTime)) {
                    $activity->setAttribute('status', 'ongoing');
                } elseif ($now->gt($endTime)) {
                    $activity->setAttribute('status', 'completed');
                }
            }
        });
    }
}
