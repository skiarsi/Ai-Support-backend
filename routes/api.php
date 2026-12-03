<?php

use App\Http\Controllers\Api\AssistantController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\TicketgrpController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware(['signed'])
        ->name('verification.verify');

    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])
        ->middleware(['throttle:6,1'])
        ->name('verification.send');


    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/refresh', [AuthController::class, 'refresh']);

    Route::middleware(['auth:api', 'verified'])->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::middleware(['auth:api'])->prefix('ticketgrp')->group(function(){
    Route::get('/all', [TicketgrpController::class, 'all']);
    Route::get('/{slug}', [TicketgrpController::class, 'show']);

    Route::post('/group', [TicketgrpController::class, 'group']);
    Route::post('/reorder', [TicketgrpController::class, 'reorder']);
});


Route::post('/aitest', [AssistantController::class, 'ask']);
