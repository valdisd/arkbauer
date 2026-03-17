<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListReservationsRequest;
use App\Http\Requests\StoreReservationRequest;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;

class ReservationController extends Controller
{
    public function __construct(
        private readonly ReservationService $reservationService
    ) {}

    public function index(ListReservationsRequest $request): JsonResponse
    {
        /** @var array{roomId?: int, status?: string} $filters */
        $filters = $request->validated();

        return response()->json([
            'data' => $this->reservationService->list($filters),
        ]);
    }

    public function show(Reservation $reservation): JsonResponse
    {
        return response()->json([
            'data' => $this->reservationService->show($reservation),
        ]);
    }

    public function store(StoreReservationRequest $request): JsonResponse
    {
        /** @var array{roomId:int, guestName:string, checkIn:string, checkOut:string} $payload */
        $payload = $request->validated();

        $result = $this->reservationService->create($payload);

        $status = $result['created'] ? 201 : 200;

        return response()->json([
            'data' => $result['data'],
            'pricing' => $result['pricing'],
        ], $status);
    }

    public function cancel(Reservation $reservation): JsonResponse
    {
        return response()->json([
            'data' => $this->reservationService->cancel($reservation),
            'message' => 'Reservation cancellation processed successfully.',
        ]);
    }
}
