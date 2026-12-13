<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourierController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryIncidentController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PublicTrackerController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\TrackingLogController;
use Illuminate\Support\Facades\Route;

// Halaman Publik: Live Waybill Tracker & Kalkulator Ongkir
Route::get('/', [PublicTrackerController::class, 'index'])->name('tracker.index');
Route::post('/api/estimate-rate', [PublicTrackerController::class, 'estimateRate'])->name('tracker.estimate');
Route::post('/api/compare-rates', [PublicTrackerController::class, 'compareRates'])->name('tracker.compare');

// Autentikasi
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Area Terautentikasi (Admin & User)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Pengiriman (User dapat melihat & membuat miliknya; Admin kelola semua)
    Route::resource('shipments', ShipmentController::class);
    Route::get('/shipments/{shipment}/invoice', [ShipmentController::class, 'invoice'])->name('shipments.invoice');
    Route::get('/shipments/{shipment}/print', [ShipmentController::class, 'printWaybill'])->name('shipments.print');

    // Paket Barang
    Route::resource('packages', PackageController::class)->except(['show']);

    // Khusus Admin
    Route::middleware('role:admin')->group(function () {
        Route::post('/shipments/{shipment}/status', [ShipmentController::class, 'updateStatus'])->name('shipments.update-status');
        Route::post('/shipments/{shipment}/auto-transit', [ShipmentController::class, 'advanceAutoTransit'])->name('shipments.auto-transit');
        Route::resource('couriers', CourierController::class)->except(['show']);
        Route::resource('tracking-logs', TrackingLogController::class)->except(['show']);
        Route::resource('incidents', DeliveryIncidentController::class)->except(['show']);

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/print', [ReportController::class, 'print'])->name('reports.print');
    });
});
