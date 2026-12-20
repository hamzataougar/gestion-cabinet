<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Vérification publique des ordonnances et certificats (QR code imprimé sur le PDF).
Route::get('/v/{code}', \App\Http\Controllers\VerifyController::class)->middleware('throttle:30,1')->name('verify');

// Ordonnance envoyée au patient (lien WhatsApp) : URL signée, expire au bout de 7 jours.
Route::get('/o/{code}', \App\Http\Controllers\PrescriptionShareController::class)->middleware(['signed:relative', 'throttle:30,1'])->name('rx.share');
