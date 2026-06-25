<?php

use App\Http\Controllers\VerifyController;
use App\Http\Controllers\HoaxController;
use App\Http\Controllers\HistoryController;
use Illuminate\Support\Facades\Route;

// ── Halaman Landing Page (Beranda Utama) ──
Route::get('/', function () {
    return view('welcome');
})->name('home');

// ── Halaman Aplikasi Chat AI & API Analisis ──
Route::get('/verify', [VerifyController::class, 'index'])->name('verify.index');
Route::post('/analyze', [VerifyController::class, 'analyze'])->name('analyze');
// Alias opsional
Route::post('/verify/analyze', [VerifyController::class, 'analyze'])->name('verify.analyze');

// ── Halaman Database Hoaks ──
Route::get('/latest-hoax', [HoaxController::class, 'index'])->name('latest-hoax');

// ── Halaman Riwayat ──
Route::get('/my-history', [HistoryController::class, 'index'])->name('my-history');