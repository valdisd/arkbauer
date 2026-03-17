<?php

declare(strict_types=1);

use App\Models\Reservation;
use App\Models\Room;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

test('it creates a reservation and returns pricing breakdown', function () {
    $room = Room::query()->create([
        'number' => '301',
        'type' => 'suite',
        'price_per_night' => 100,
        'is_available' => true,
    ]);

    $response = postJson('/api/reservations', [
        'roomId' => $room->id,
        'guestName' => 'Alice Smith',
        'checkIn' => '2026-04-01',
        'checkOut' => '2026-04-09',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.roomId', $room->id)
        ->assertJsonPath('data.guestName', 'Alice Smith')
        ->assertJsonPath('data.status', 'active')
        ->assertJsonPath('pricing.nights', 8)
        ->assertJsonPath('pricing.base', 800)
        ->assertJsonPath('pricing.discount', 80)
        ->assertJsonPath('pricing.surcharge', 120)
        ->assertJsonPath('pricing.totalCost', 840);

    assertDatabaseHas('reservations', [
        'room_id' => $room->id,
        'guest_name' => 'Alice Smith',
        'status' => 'active',
        'total_cost' => 840.00,
    ]);
});

test('creating the same reservation twice is idempotent', function () {
    $room = Room::query()->create([
        'number' => '305',
        'type' => 'suite',
        'price_per_night' => 150,
        'is_available' => true,
    ]);

    $payload = [
        'roomId' => $room->id,
        'guestName' => 'Idempotent Guest',
        'checkIn' => '2026-10-10',
        'checkOut' => '2026-10-15',
    ];

    $first = postJson('/api/reservations', $payload)
        ->assertCreated()
        ->json('data.id');

    $secondResponse = postJson('/api/reservations', $payload)
        ->assertOk()
        ->assertJsonPath('data.id', $first);

    $second = $secondResponse->json('data.id');

    expect($second)->toBe($first);

    expect(Reservation::query()->count())->toBe(1);
});

test('it cancels an active reservation', function () {
    $room = Room::query()->create([
        'number' => '302',
        'type' => 'double',
        'price_per_night' => 120,
        'is_available' => true,
    ]);

    $reservation = Reservation::query()->create([
        'room_id' => $room->id,
        'guest_name' => 'Bob Jones',
        'check_in' => '2026-05-01',
        'check_out' => '2026-05-03',
        'status' => 'active',
        'total_cost' => 240.00,
    ]);

    $response = patchJson("/api/reservations/{$reservation->id}/cancel");

    $response->assertOk()
        ->assertJsonPath('data.id', $reservation->id)
        ->assertJsonPath('data.status', 'cancelled');

    assertDatabaseHas('reservations', [
        'id' => $reservation->id,
        'status' => 'cancelled',
    ]);
});

test('it lists reservations filtered by room and status', function () {
    $roomA = Room::query()->create([
        'number' => '401',
        'type' => 'single',
        'price_per_night' => 90,
        'is_available' => true,
    ]);

    $roomB = Room::query()->create([
        'number' => '402',
        'type' => 'double',
        'price_per_night' => 110,
        'is_available' => true,
    ]);

    Reservation::query()->create([
        'room_id' => $roomA->id,
        'guest_name' => 'Filter Match',
        'check_in' => '2026-06-01',
        'check_out' => '2026-06-02',
        'status' => 'active',
        'total_cost' => 90.00,
    ]);

    Reservation::query()->create([
        'room_id' => $roomA->id,
        'guest_name' => 'Wrong Status',
        'check_in' => '2026-06-03',
        'check_out' => '2026-06-04',
        'status' => 'cancelled',
        'total_cost' => 90.00,
    ]);

    Reservation::query()->create([
        'room_id' => $roomB->id,
        'guest_name' => 'Wrong Room',
        'check_in' => '2026-06-05',
        'check_out' => '2026-06-06',
        'status' => 'active',
        'total_cost' => 110.00,
    ]);

    $response = getJson("/api/reservations?roomId={$roomA->id}&status=active");

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.guestName', 'Filter Match')
        ->assertJsonPath('data.0.roomId', $roomA->id)
        ->assertJsonPath('data.0.status', 'active');
});

test('it rejects a reservation when dates overlap with an active booking', function () {
    $room = Room::query()->create([
        'number' => '501',
        'type' => 'single',
        'price_per_night' => 80,
        'is_available' => true,
    ]);

    Reservation::query()->create([
        'room_id' => $room->id,
        'guest_name' => 'Existing Guest',
        'check_in' => '2026-07-10',
        'check_out' => '2026-07-15',
        'status' => 'active',
        'total_cost' => 400.00,
    ]);

    $response = postJson('/api/reservations', [
        'roomId' => $room->id,
        'guestName' => 'New Guest',
        'checkIn' => '2026-07-12',
        'checkOut' => '2026-07-14',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['roomId']);
});

test('it rejects reservation creation when room is unavailable', function () {
    $room = Room::query()->create([
        'number' => '601',
        'type' => 'double',
        'price_per_night' => 150,
        'is_available' => false,
    ]);

    $response = postJson('/api/reservations', [
        'roomId' => $room->id,
        'guestName' => 'Unavailable Room Guest',
        'checkIn' => '2026-08-01',
        'checkOut' => '2026-08-03',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['roomId']);
});

test('it validates date format and chronological order on create reservation', function () {
    $room = Room::query()->create([
        'number' => '602',
        'type' => 'single',
        'price_per_night' => 70,
        'is_available' => true,
    ]);

    $response = postJson('/api/reservations', [
        'roomId' => $room->id,
        'guestName' => 'Invalid Dates Guest',
        'checkIn' => '08/01/2026',
        'checkOut' => '2026-07-31',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['checkIn', 'checkOut']);
});

test('it treats cancelling an already cancelled reservation as idempotent', function () {
    $room = Room::query()->create([
        'number' => '603',
        'type' => 'single',
        'price_per_night' => 95,
        'is_available' => true,
    ]);

    $reservation = Reservation::query()->create([
        'room_id' => $room->id,
        'guest_name' => 'Already Cancelled Guest',
        'check_in' => '2026-09-01',
        'check_out' => '2026-09-02',
        'status' => 'cancelled',
        'total_cost' => 95.00,
    ]);

    $response = patchJson("/api/reservations/{$reservation->id}/cancel");

    $response->assertOk()
        ->assertJsonPath('data.id', $reservation->id)
        ->assertJsonPath('data.status', 'cancelled');
});

test('it returns not found for non existent reservation id', function () {
    getJson('/api/reservations/999999')
        ->assertNotFound()
        ->assertJsonPath('message', 'Resource not found.');

    patchJson('/api/reservations/999999/cancel')
        ->assertNotFound()
        ->assertJsonPath('message', 'Resource not found.');
});

test('it returns json validation errors for non json requests too', function () {
    $response = post('/api/reservations', []);

    $response->assertUnprocessable()
        ->assertHeader('content-type', 'application/json')
        ->assertJsonValidationErrors(['roomId', 'guestName', 'checkIn', 'checkOut']);
});

