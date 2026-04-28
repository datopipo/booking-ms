<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $bookings = Booking::query()
            ->when($request->query('uid'), fn ($query, string $uid) => $query->where('uid', $uid))
            ->when($request->query('room_id'), fn ($query, string $roomId) => $query->where('room_id', $roomId))
            ->orderBy('start_time')
            ->get();

        return response()->json(['data' => $bookings]);
    }

    public function store(Request $request)
    {
        $booking = Booking::create($request->only([
            'room_id',
            'uid',
            'start_time',
            'end_time',
        ]));

        return response()->json(['data' => $booking], Response::HTTP_CREATED);
    }
}
