# Meeting Room Booking API

Небольшой JSON API сервис для бронирования переговорных комнат.

Репозиторий: https://github.com/datopipo/booking-ms

Стек: Laravel, SQLite. Авторизации и фронтенда нет: `uid` сотрудника передается прямо в запросах.

## Требования

- PHP 8.3+
- Composer
- SQLite, отдельный сервер БД не нужен

## Как запустить локально

```bash
git clone https://github.com/datopipo/booking-ms.git
cd booking-ms
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

API endpoints будут доступны с префиксом:

```text
http://127.0.0.1:8000/api
```

Например: `http://127.0.0.1:8000/api/bookings`.

## Endpoints

### Создать бронирование

```http
POST /api/bookings
```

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

Успешный ответ: `201 Created`.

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

### Получить бронирования по сотруднику

```http
GET /api/bookings?uid=employee-123
```

```bash
curl "http://127.0.0.1:8000/api/bookings?uid=employee-123" \
  -H "Accept: application/json"
```

### Получить бронирования по комнате

```http
GET /api/bookings?room_id=1
```

```bash
curl "http://127.0.0.1:8000/api/bookings?room_id=1" \
  -H "Accept: application/json"
```

Можно передать оба фильтра сразу: `uid` и `room_id`.

## Ошибки

Невалидные данные возвращают `422`:

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "end_time": ["The end time field must be a date after start time."]
  }
}
```

Если комната уже занята в пересекающийся интервал, API возвращает `409`:

```json
{
  "message": "The room is already booked for the requested time interval."
}
```

## Правила бронирования

- `room_id` обязателен и должен быть положительным числом.
- `uid` обязателен, это идентификатор сотрудника.
- `start_time` и `end_time` обязательны и должны быть валидными датами.
- `start_time` должен быть раньше `end_time`.
- Нельзя создать бронирование, если у этой комнаты уже есть пересечение по времени.
- Соседние интервалы разрешены: `09:00-10:00` и `10:00-11:00`.

## Тесты

```bash
php artisan test
```

Тесты используют SQLite in-memory базу из `phpunit.xml`.
# Meeting Room Booking API

A small Laravel JSON API for booking company meeting rooms. It uses SQLite by default and intentionally avoids authentication, queues, roles, or extra infrastructure.

## Requirements

- PHP 8.3+ (tested on 8.4)
- Composer 2.x
- SQLite is used out of the box, no extra database server required

## Quickstart

```bash
git clone <this-repo-url> nexmo-test-task
cd nexmo-test-task
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

API endpoints are available under the `http://127.0.0.1:8000/api` prefix, for example `http://127.0.0.1:8000/api/bookings`.

> Note: `composer create-project` and `composer install` automatically run `key:generate` and create the SQLite file via post-install scripts, so on a fresh clone you usually only need `composer install` and `php artisan migrate`. The full sequence above is shown for clarity.

## Configuration

The default `.env.example` is configured for SQLite, so no changes are required for local development. Relevant settings:

```env
DB_CONNECTION=sqlite
# DB_DATABASE=/absolute/path/to/database.sqlite   # optional, defaults to database/database.sqlite
```

To use MySQL or PostgreSQL instead, change `DB_CONNECTION` and the corresponding `DB_*` variables in `.env`, then run `php artisan migrate` again.

## Running Tests

The test suite uses an in-memory SQLite database (configured in `phpunit.xml`), so you do not need to touch your local database file to run tests.

```bash
php artisan test
```

Expected output: 8 passing tests covering successful creation, overlap rejection, adjacent bookings, validation, and listing by user / room.

## API Endpoints

### Create a Booking

`POST /api/bookings`

Request body:

| Field | Type | Required | Notes |
|---|---|---|---|
| `room_id` | integer | yes | Positive integer identifying the room |
| `uid` | string | yes | Free-form employee identifier |
| `start_time` | datetime | yes | Any value parseable by Laravel (e.g. `2026-05-01 09:00:00` or ISO 8601) |
| `end_time` | datetime | yes | Must be strictly after `start_time` |

Example:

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

`201 Created`:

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

`422 Unprocessable Entity` (invalid input):

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "end_time": ["The end time field must be a date after start time."]
  }
}
```

`409 Conflict` (room already booked for an overlapping interval):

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

You can also combine both filters: `GET /api/bookings?uid=employee-123&room_id=1`.
At least one of `uid` or `room_id` must be provided.

Response shape (both list endpoints):

```json
{
  "data": [
    {
      "id": 1,
      "room_id": 1,
      "uid": "employee-123",
      "start_time": "2026-05-01T09:00:00.000000Z",
      "end_time": "2026-05-01T10:00:00.000000Z",
      "created_at": "2026-04-28T10:00:00.000000Z",
      "updated_at": "2026-04-28T10:00:00.000000Z"
    }
  ]
}
```

## Booking Rules

- `room_id` is required and must be a positive integer.
- `uid` is required and identifies the employee making the booking. No authentication is performed; the `uid` is taken from the request as-is.
- `start_time` and `end_time` are required valid dates.
- `start_time` must be strictly earlier than `end_time`.
- A room cannot have overlapping bookings. Two intervals `[a, b)` and `[c, d)` overlap when `a < d` and `b > c`.
- Adjacent bookings on the same room are allowed, e.g. `09:00-10:00` and `10:00-11:00`.

## Project Layout

```
app/
  Http/
    Controllers/BookingController.php   # thin controller, delegates to service
    Requests/StoreBookingRequest.php    # POST validation
    Requests/ListBookingsRequest.php    # GET query validation
  Models/Booking.php                    # Eloquent model with HasFactory + casts
  Services/BookingService.php           # overlap check + creation
bootstrap/app.php                       # registers routes/api.php and JSON validation handler
database/
  factories/BookingFactory.php          # used by tests
  migrations/*_create_bookings_table.php
routes/api.php                          # GET/POST /api/bookings
tests/Feature/BookingApiTest.php        # business-logic tests
```
