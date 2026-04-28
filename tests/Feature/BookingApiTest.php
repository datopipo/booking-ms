<?php

namespace Tests\Feature;

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_factory_creates_valid_booking(): void
    {
        $booking = Booking::factory()->create();

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'room_id' => $booking->room_id,
            'uid' => $booking->uid,
        ]);

        $this->assertTrue($booking->start_time->lessThan($booking->end_time));
    }

    public function test_booking_can_be_created(): void
    {
        $response = $this->postJson('/api/bookings', [
            'room_id' => 1,
            'uid' => 'employee-1',
            'start_time' => '2026-05-01 09:00:00',
            'end_time' => '2026-05-01 10:00:00',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.room_id', 1)
            ->assertJsonPath('data.uid', 'employee-1');

        $this->assertDatabaseHas('bookings', [
            'room_id' => 1,
            'uid' => 'employee-1',
        ]);
    }

    public function test_overlapping_booking_for_same_room_is_rejected(): void
    {
        Booking::factory()->create([
            'room_id' => 1,
            'start_time' => '2026-05-01 09:00:00',
            'end_time' => '2026-05-01 10:00:00',
        ]);

        $response = $this->postJson('/api/bookings', [
            'room_id' => 1,
            'uid' => 'employee-2',
            'start_time' => '2026-05-01 09:30:00',
            'end_time' => '2026-05-01 10:30:00',
        ]);

        $response
            ->assertConflict()
            ->assertJsonPath('message', 'The room is already booked for the requested time interval.');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_adjacent_booking_for_same_room_is_allowed(): void
    {
        Booking::factory()->create([
            'room_id' => 1,
            'start_time' => '2026-05-01 09:00:00',
            'end_time' => '2026-05-01 10:00:00',
        ]);

        $response = $this->postJson('/api/bookings', [
            'room_id' => 1,
            'uid' => 'employee-2',
            'start_time' => '2026-05-01 10:00:00',
            'end_time' => '2026-05-01 11:00:00',
        ]);

        $response->assertCreated();

        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_overlapping_booking_for_different_rooms_is_allowed(): void
    {
        Booking::factory()->create([
            'room_id' => 1,
            'start_time' => '2026-05-01 09:00:00',
            'end_time' => '2026-05-01 10:00:00',
        ]);

        $response = $this->postJson('/api/bookings', [
            'room_id' => 2,
            'uid' => 'employee-2',
            'start_time' => '2026-05-01 09:00:00',
            'end_time' => '2026-05-01 10:00:00',
        ]);

        $response->assertCreated();

        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_end_time_must_be_after_start_time(): void
    {
        $response = $this->postJson('/api/bookings', [
            'room_id' => 1,
            'uid' => 'employee-1',
            'start_time' => '2026-05-01 10:00:00',
            'end_time' => '2026-05-01 09:00:00',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_time']);
    }

    public function test_required_fields_are_validated(): void
    {
        $this->postJson('/api/bookings', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['room_id', 'uid', 'start_time', 'end_time']);
    }

    public function test_bookings_can_be_listed_by_user(): void
    {
        Booking::factory()->create(['uid' => 'employee-1', 'room_id' => 1]);
        Booking::factory()->create(['uid' => 'employee-1', 'room_id' => 2]);
        Booking::factory()->create(['uid' => 'employee-2', 'room_id' => 1]);

        $this->getJson('/api/bookings?uid=employee-1')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_bookings_can_be_listed_by_room(): void
    {
        Booking::factory()->create(['room_id' => 1]);
        Booking::factory()->create(['room_id' => 1]);
        Booking::factory()->create(['room_id' => 2]);

        $this->getJson('/api/bookings?room_id=1')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
