<?php

namespace App\Services;

use App\Models\Booking;

class BookingService
{
    public function roomHasOverlap(int $roomId, string $startTime, string $endTime): bool
    {
        return Booking::query()
            ->where('room_id', $roomId)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->exists();
    }

    /**
     * @param  array{room_id: int, uid: string, start_time: string, end_time: string}  $data
     */
    public function create(array $data): Booking
    {
        return Booking::create($data);
    }
}
