<?php

declare(strict_types=1);

use App\Http\Controllers\Api\ReservationController;
use Illuminate\Support\Facades\Route;

Route::prefix('reservations')->group(function (): void {
    Route::get('/', [ReservationController::class, 'index'])->name('reservations.index');
    Route::post('/', [ReservationController::class, 'store'])->name('reservations.store');
    Route::get('/{reservation}', [ReservationController::class, 'show'])->name('reservations.show');
    Route::patch('/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
});
