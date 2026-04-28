# Meeting Room Booking API

A small Laravel JSON API for booking company meeting rooms. It uses SQLite by default and intentionally avoids authentication, queues, roles, or extra infrastructure.

## Requirements

- PHP 8.3+
- Composer

## Local Setup

Install dependencies:

```bash
composer install
```

Create the environment file and application key:

```bash
cp .env.example .env
php artisan key:generate
```

Create the SQLite database file if it does not already exist:

```bash
touch database/database.sqlite
```

Run migrations:

```bash
php artisan migrate
```

Start the local server:

```bash
php artisan serve
```

The API will be available at `http://127.0.0.1:8000/api`.

## API Endpoints

### Create a Booking

`POST /api/bookings`

```bash
curl -X POST http://127.0.0.1:8000/api/bookings \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "room_id": 1,
    "uid": "employee-123",
    "start_time": "2026-05-01 09:00:00",
    "end_time": "2026-05-01 10:00:00"
  }'
```

Successful response:

```json
{
  "data": {
    "id": 1,
    "room_id": 1,
    "uid": "employee-123",
    "start_time": "2026-05-01T09:00:00.000000Z",
    "end_time": "2026-05-01T10:00:00.000000Z",
    "created_at": "2026-04-28T10:00:00.000000Z",
    "updated_at": "2026-04-28T10:00:00.000000Z"
  }
}
```

Validation errors return `422`:

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "end_time": ["The end time field must be a date after start time."]
  }
}
```

Overlapping room bookings return `409`:

```json
{
  "message": "The room is already booked for the requested time interval."
}
```

### List Bookings by User

`GET /api/bookings?uid={uid}`

```bash
curl "http://127.0.0.1:8000/api/bookings?uid=employee-123" \
  -H "Accept: application/json"
```

### List Bookings by Room

`GET /api/bookings?room_id={room_id}`

```bash
curl "http://127.0.0.1:8000/api/bookings?room_id=1" \
  -H "Accept: application/json"
```

At least one of `uid` or `room_id` is required when listing bookings.

## Booking Rules

- `room_id` is required and must be a positive integer.
- `uid` is required and identifies the employee making the booking.
- `start_time` and `end_time` are required valid dates.
- `start_time` must be earlier than `end_time`.
- A room cannot have overlapping bookings.
- Adjacent bookings are allowed, for example `09:00-10:00` and `10:00-11:00`.

## Tests

Run the test suite:

```bash
php artisan test
```
