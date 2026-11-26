<?php

use App\Http\DemoWorkspace;
use App\Http\DeskController;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:90,1', DemoWorkspace::class])->group(function (): void {
    Route::get('/', [DeskController::class, 'index'])->name('desk')->block(10, 5);
    Route::post('/demo-role', [DeskController::class, 'role'])->block(10, 5);
    Route::post('/tickets', [DeskController::class, 'store'])->block(10, 5);
    Route::patch('/tickets/{ticket}', [DeskController::class, 'transition'])->block(10, 5);
});
