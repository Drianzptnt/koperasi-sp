<?php

use Illuminate\Support\Facades\Route;

// Auth
use App\Http\Controllers\Api\AuthController;

// Profile
use App\Http\Controllers\ProfileController;

// Dashboard
use App\Http\Controllers\DashboardController;

// CRUD Data
use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\SimpananController;
use App\Http\Controllers\PinjamanController;
use App\Http\Controllers\AngsuranController;

// Laporan
use App\Http\Controllers\LaporanController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ============ AUTH PUBLIC ROUTES ============
Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

// ============ PROTECTED ROUTES (SANCTUM) ============
Route::middleware(['auth:sanctum'])->group(function () {

    // USER DATA
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // ===================================
    // DASHBOARD SUPERVISOR
    // ===================================
    Route::get('/supervisor/stats', [DashboardController::class, 'getStats']);
    Route::get('/supervisor/loan-chart', [DashboardController::class, 'getLoanChart']); // FIX: ubah dari /dashboard/loan-chart

    // ===================================
    // DASHBOARD PENANGGUNG JAWAB (TAMBAH INI)
    // ===================================
    Route::get('/pj/stats', [DashboardController::class, 'pjStats']);
    Route::get('/pj/loan-chart', [DashboardController::class, 'pjLoanChart']);

    // ===================================
    // DASHBOARD ANGGOTA
    // ===================================
    Route::get('/anggota/financial-summary', [AnggotaController::class, 'getFinancialSummary']);

    // PROFILE
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile/update', [ProfileController::class, 'updateProfile']);
    Route::put('/profile/password', [ProfileController::class, 'updatePassword']);
    Route::post('/profile/avatar', [ProfileController::class, 'uploadAvatar']);
    Route::post('/profile/banner', [ProfileController::class, 'uploadBanner']);

    // ANGGOTA CRUD
    Route::get('/anggota', [AnggotaController::class, 'index']);
    Route::get('/anggota/{id}', [AnggotaController::class, 'show']);
    Route::post('/anggota', [AnggotaController::class, 'store']);
    Route::put('/anggota/{id}', [AnggotaController::class, 'update']);
    Route::put('/anggota/{id}/toggle-status', [AnggotaController::class, 'toggleStatus']);
    Route::post('/anggota/{id}/force-logout', [AnggotaController::class, 'forceLogout']);

    // TRANSAKSI SIMPANAN / PINJAMAN / ANGSURAN - CREATE
    Route::post('/simpanan', [SimpananController::class, 'store']);
    Route::post('/pinjaman', [PinjamanController::class, 'store']);
    Route::post('/angsuran', [AngsuranController::class, 'store']);

    // DATA BY USER
    Route::get('/simpanan/user/{userId}', [SimpananController::class, 'getByUser']);
    Route::get('/pinjaman/user/{userId}', [PinjamanController::class, 'getByUser']);
    Route::get('/angsuran/user/{userId}', [AngsuranController::class, 'getByUser']);

    // TRANSAKSI
    Route::get('/transaksi/recent', [TransaksiController::class, 'getRecentTransactions']);

    // LAPORAN
    Route::get('/laporan/summary', [LaporanController::class, 'summary']);
    Route::get('/laporan/anggota', [LaporanController::class, 'anggota']);
});
