<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListBookingsRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class BookingController extends Controller
{
    public function index(ListBookingsRequest $request): JsonResponse
    {
        $bookings = Booking::query()
            ->when($request->query('uid'), fn ($query, string $uid) => $query->where('uid', $uid))
            ->when($request->query('room_id'), fn ($query, string $roomId) => $query->where('room_id', $roomId))
            ->orderBy('start_time')
            ->get();

        return response()->json(['data' => $bookings]);
    }

    public function store(StoreBookingRequest $request, BookingService $bookings): JsonResponse
    {
        $data = $request->validated();

        if ($bookings->roomHasOverlap($data['room_id'], $data['start_time'], $data['end_time'])) {
            return response()->json([
                'message' => 'The room is already booked for the requested time interval.',
            ], Response::HTTP_CONFLICT);
        }

        $booking = Booking::create($data);

        return response()->json(['data' => $booking], Response::HTTP_CREATED);
    }
}
