<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Reservation;
use App\Models\Room;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    /**
     * @param  array{roomId?: int, status?: string}  $filters
     * @return list<array<string, int|float|string|array<string, int|float|string|bool>|null>>
     */
    public function list(array $filters = []): array
    {
        $query = Reservation::query()->with('room');

        if (isset($filters['roomId'])) {
            $query->where('room_id', $filters['roomId']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        /** @var Collection<int, Reservation> $reservations */
        $reservations = $query->orderByDesc('id')->get();

        return $reservations
            ->map(fn (Reservation $reservation): array => $this->transformReservation($reservation))
            ->all();
    }

    /**
     * @return array<string, int|float|string|array<string, int|float|string|bool>|null>
     */
    public function show(Reservation $reservation): array
    {
        return $this->loadAndTransform($reservation);
    }

    /**
     * @param  array{roomId:int, guestName:string, checkIn:string, checkOut:string}  $payload
     * @return array{
     *     data: array<string, int|float|string|array<string, int|float|string|bool>|null>,
     *     pricing: array{pricePerNight: float, nights: int, base: float, discount: float, surcharge: float, totalCost: float},
     *     created: bool
     * }
     */
    public function create(array $payload): array
    {
        $room = Room::query()->findOrFail($payload['roomId']);
        $guestName = trim($payload['guestName']);

        if (! $room->is_available) {
            throw ValidationException::withMessages([
                'roomId' => ['This room is currently unavailable.'],
            ]);
        }

        $checkIn = CarbonImmutable::parse($payload['checkIn']);
        $checkOut = CarbonImmutable::parse($payload['checkOut']);

        // Idempotency: if an identical active reservation already exists, reuse it.
        $existing = Reservation::query()
            ->where('room_id', $room->id)
            ->where('status', 'active')
            ->where('guest_name', $guestName)
            ->whereDate('check_in', $checkIn->toDateString())
            ->whereDate('check_out', $checkOut->toDateString())
            ->first();

        $pricing = $this->calculatePricing($room, $checkIn, $checkOut);

        if ($existing instanceof Reservation) {
            return [
                'data' => $this->loadAndTransform($existing),
                'pricing' => $pricing,
                'created' => false,
            ];
        }

        $hasOverlap = Reservation::query()
            ->where('room_id', $room->id)
            ->where('status', 'active')
            ->whereDate('check_in', '<', $checkOut->toDateString())
            ->whereDate('check_out', '>', $checkIn->toDateString())
            ->exists();

        if ($hasOverlap) {
            throw ValidationException::withMessages([
                'roomId' => ['The room is already booked for the selected dates.'],
            ]);
        }

        $reservation = Reservation::query()->create([
            'room_id' => $room->id,
            'guest_name' => $guestName,
            'check_in' => $checkIn->toDateString(),
            'check_out' => $checkOut->toDateString(),
            'status' => 'active',
            'total_cost' => $pricing['totalCost'],
        ]);

        return [
            'data' => $this->loadAndTransform($reservation),
            'pricing' => $pricing,
            'created' => true,
        ];
    }

    /**
     * @return array{pricePerNight: float, nights: int, base: float, discount: float, surcharge: float, totalCost: float}
     */
    private function calculatePricing(Room $room, CarbonImmutable $checkIn, CarbonImmutable $checkOut): array
    {
        $nights = $checkIn->diffInDays($checkOut);
        $pricePerNight = (float) $room->price_per_night;
        $base = $pricePerNight * $nights;
        $discount = $nights >= 7 ? $base * 0.10 : 0.0;
        $surcharge = $room->type === 'suite' ? $base * 0.15 : 0.0;
        $totalCost = $base - $discount + $surcharge;

        return [
            'pricePerNight' => round($pricePerNight, 2),
            'nights' => $nights,
            'base' => round($base, 2),
            'discount' => round($discount, 2),
            'surcharge' => round($surcharge, 2),
            'totalCost' => round($totalCost, 2),
        ];
    }

    /**
     * @return array<string, int|float|string|array<string, int|float|string|bool>|null>
     */
    public function cancel(Reservation $reservation): array
    {
        if ($reservation->status === 'active') {
            $reservation->status = 'cancelled';
            $reservation->save();
        }

        return $this->loadAndTransform($reservation);
    }

    /**
     * @return array<string, int|float|string|array<string, int|float|string|bool>|null>
     */
    private function loadAndTransform(Reservation $reservation): array
    {
        $reservation->load('room');

        return $this->transformReservation($reservation);
    }

    /**
     * @return array<string, int|float|string|array<string, int|float|string|bool>|null>
     */
    private function transformReservation(Reservation $reservation): array
    {
        return [
            'id' => $reservation->id,
            'roomId' => $reservation->room_id,
            'guestName' => $reservation->guest_name,
            'checkIn' => $reservation->check_in->toDateString(),
            'checkOut' => $reservation->check_out->toDateString(),
            'status' => $reservation->status,
            'totalCost' => (float) $reservation->total_cost,
            'room' => $reservation->room instanceof Room ? [
                'id' => $reservation->room->id,
                'number' => $reservation->room->number,
                'type' => $reservation->room->type,
                'pricePerNight' => (float) $reservation->room->price_per_night,
                'isAvailable' => (bool) $reservation->room->is_available,
            ] : null,
        ];
    }
}
