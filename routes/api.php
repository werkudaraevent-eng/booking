<?php

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/bookings', function (Request $request) {
    $bookings = Booking::with('meetingRoom')->get();
    $events = $bookings->map(function ($booking) {
        return [
            'title' => $booking->start_time.' - '.$booking->end_time,
            'start' => $booking->date.'T'.$booking->start_time,
            'end' => $booking->date.'T'.$booking->end_time,
        ];
    });

    return response()->json($events);
});
