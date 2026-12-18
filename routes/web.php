<?php

use App\Http\Controllers\GroupController;
use App\Http\Controllers\JoinController;
use App\Http\Controllers\Organizer;
use App\Http\Controllers\Participant;
use App\Http\Controllers\PrivacyController;
use Illuminate\Support\Facades\Route;

// "adminToken" e "token" viram Group e Participant em AppServiceProvider; token desconhecido é 404.
Route::pattern('adminToken', '[A-Za-z0-9_-]{43}');
Route::pattern('token', '[A-Za-z0-9_-]{43}');
Route::pattern('exclusion', '[0-9]{1,18}');
Route::pattern('wish', '[0-9]{1,18}');

Route::inertia('/', 'Home')->name('home');
Route::inertia('/meus-grupos', 'MyGroups')->name('my-groups');

Route::get('/privacidade', PrivacyController::class)->name('privacy');

Route::post('/grupos', [GroupController::class, 'store'])->middleware('throttle:create-group')->name('groups.store');

Route::get('/entrar/{code?}', [JoinController::class, 'show'])->middleware('throttle:lookup')->name('join.show');
Route::post('/entrar', [JoinController::class, 'store'])->middleware('throttle:join')->name('join.store');

Route::prefix('/o/{adminToken}')->name('organizer.')->middleware(['throttle:links', 'inertia.encrypt'])->group(function (): void {
    Route::get('/', [Organizer\GroupController::class, 'show'])->name('show');
    Route::patch('/', [Organizer\GroupController::class, 'update'])->name('update');
    Route::delete('/', [Organizer\GroupController::class, 'destroy'])->name('destroy');
    Route::put('/senha', [Organizer\PasswordController::class, 'update'])->name('password.update');
    Route::put('/trava', [Organizer\LockController::class, 'update'])->name('lock.update');
    Route::delete('/participantes/{participant}', [Organizer\ParticipantController::class, 'destroy'])->name('participants.destroy');
    Route::post('/exclusoes', [Organizer\ExclusionController::class, 'store'])->name('exclusions.store');
    Route::delete('/exclusoes/{exclusion}', [Organizer\ExclusionController::class, 'destroy'])->name('exclusions.destroy');
    Route::post('/sorteio', [Organizer\DrawController::class, 'store'])->name('draw.store');
    Route::delete('/sorteio', [Organizer\DrawController::class, 'destroy'])->name('draw.destroy');
});

Route::prefix('/p/{token}')->name('participant.')->middleware(['throttle:links', 'inertia.encrypt'])->group(function (): void {
    Route::get('/', [Participant\PageController::class, 'show'])->name('show');
    Route::delete('/', [Participant\PersonalDataController::class, 'destroy'])->name('destroy');
    Route::get('/meus-dados', [Participant\PersonalDataController::class, 'show'])->name('data.show');
    Route::put('/nome', [Participant\PersonalDataController::class, 'update'])->name('name.update');
    Route::post('/desejos', [Participant\WishController::class, 'store'])->name('wishes.store');
    Route::patch('/desejos/{wish}', [Participant\WishController::class, 'update'])->name('wishes.update');
    Route::delete('/desejos/{wish}', [Participant\WishController::class, 'destroy'])->name('wishes.destroy');
    Route::put('/entrega', [Participant\DeliveryController::class, 'update'])->name('delivery.update');
    Route::post('/mensagens', [Participant\MessageController::class, 'store'])->middleware('throttle:messages')->name('messages.store');
    Route::put('/presente', [Participant\GiftController::class, 'update'])->name('gift.update');
    Route::put('/recebido', [Participant\ReceivedGiftController::class, 'update'])->name('gift.received');
});
