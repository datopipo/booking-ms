# Meeting Room Booking API

[English version](README.md)

Небольшой JSON API сервис для бронирования переговорных комнат. По умолчанию используется SQLite. Авторизации, очередей, ролей и дополнительной инфраструктуры нет.

Репозиторий: https://github.com/datopipo/booking-ms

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

API endpoints доступны с префиксом `http://127.0.0.1:8000/api`, например `http://127.0.0.1:8000/api/bookings`.

Опционально можно добавить 10 демо-бронирований одной командой. Все они будут созданы для `uid=employee-123`, чтобы пример фильтрации по сотруднику сразу возвращал данные:

```bash
php artisan tinker --execute="App\Models\Booking::factory()->count(10)->create(['uid' => 'employee-123']);"
```

> Примечание: `composer create-project` и `composer install` автоматически запускают `key:generate` и создают SQLite-файл через post-install scripts. На свежем клоне обычно достаточно выполнить `composer install` и `php artisan migrate`, но полный набор команд выше оставлен для ясности.

## Конфигурация

`.env.example` уже настроен на SQLite, поэтому для локального запуска ничего менять не нужно. Основные настройки:

```env
DB_CONNECTION=sqlite
# DB_DATABASE=/absolute/path/to/database.sqlite   # optional, defaults to database/database.sqlite
```

Чтобы использовать MySQL или PostgreSQL, измените `DB_CONNECTION` и соответствующие переменные `DB_*` в `.env`, затем снова выполните `php artisan migrate`.

## Тесты

Тесты используют SQLite in-memory базу из `phpunit.xml`, поэтому локальный файл базы не затрагивается.

```bash
php artisan test
```

Ожидаемый результат: 9 passing tests, которые покрывают создание бронирования, отказ при пересечении интервалов, соседние бронирования, валидацию и список по сотруднику / комнате.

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
Нужно передать хотя бы один фильтр: `uid` или `room_id`.

Формат ответа для списков:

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
- `uid` обязателен, это идентификатор сотрудника. Авторизация не выполняется, `uid` берется из запроса как есть.
- `start_time` и `end_time` обязательны и должны быть валидными датами.
- `start_time` должен быть раньше `end_time`.
- Нельзя создать бронирование, если у этой комнаты уже есть пересечение по времени. Два интервала `[a, b)` и `[c, d)` пересекаются, если `a < d` и `b > c`.
- Соседние интервалы разрешены: `09:00-10:00` и `10:00-11:00`.

## Структура проекта

```
app/
  Http/
    Controllers/BookingController.php   # тонкий контроллер, делегирует сервису
    Requests/StoreBookingRequest.php    # валидация POST-запроса
    Requests/ListBookingsRequest.php    # валидация query-параметров GET-запроса
  Models/Booking.php                    # Eloquent model with HasFactory + casts
  Services/BookingService.php           # проверка пересечения интервалов
bootstrap/app.php                       # подключает routes/api.php и JSON validation handler
database/
  factories/BookingFactory.php          # используется тестами и демо-данными
  migrations/*_create_bookings_table.php
routes/api.php                          # GET/POST /api/bookings
tests/Feature/BookingApiTest.php        # тесты бизнес-логики
```
