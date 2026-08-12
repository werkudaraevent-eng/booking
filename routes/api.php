<?php

use App\Http\Controllers\Api\V1\SalesMissionContactController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/sales-mission')
    ->middleware(['sales.contacts.token', 'throttle:sales-contacts'])
    ->group(function () {
        Route::get('/contacts', SalesMissionContactController::class)
            ->name('api.v1.sales-mission.contacts.index');
    });
