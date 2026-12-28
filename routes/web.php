<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\BookingManagementController;
use App\Http\Controllers\Admin\CancellationManagementController;
use App\Http\Controllers\Admin\FieldSlotController;
use App\Http\Controllers\Admin\HistoryController;
use App\Http\Controllers\Admin\PaymentManagementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CancellationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Manager\ManagerController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Public Customer Routes (Guest access per Use Case Diagram)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/cara-booking', [HomeController::class, 'howToBook'])->name('how-to-book');
Route::get('/tentang-kami', [HomeController::class, 'about'])->name('about');

Route::get('/booking', [BookingController::class, 'index'])->name('booking.index');
Route::get('/booking/form', [BookingController::class, 'form'])->name('booking.form');
Route::post('/booking', [BookingController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('booking.store');

Route::get('/status-booking', [BookingController::class, 'status'])->name('booking.status');
Route::get('/booking/{kodeBooking}', [BookingController::class, 'show'])->name('booking.show');
Route::get('/booking/{kodeBooking}/bukti', [BookingController::class, 'receipt'])->name('booking.receipt');

// Customer Cancellation Request Routes
Route::get('/booking/{kodeBooking}/batal', [CancellationController::class, 'create'])->name('cancellation.create');
Route::post('/booking/{kodeBooking}/batal', [CancellationController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('cancellation.store');

// Payment Module Routes ([PAY])
Route::get('/payment/{kodeBooking}', [PaymentController::class, 'select'])->name('payment.select');
Route::post('/payment/{kodeBooking}/initiate', [PaymentController::class, 'initiate'])
    ->middleware('throttle:30,1')
    ->name('payment.initiate');
Route::get('/payment/{kodeBooking}/instruction/{pembayaran}', [PaymentController::class, 'instruction'])->name('payment.instruction');
Route::post('/payment/{kodeBooking}/upload-proof/{pembayaran}', [PaymentController::class, 'uploadProof'])
    ->middleware('throttle:20,1')
    ->name('payment.upload-proof');
Route::get('/payment/{kodeBooking}/status/{pembayaran}', [PaymentController::class, 'checkStatus'])->name('payment.check-status');
Route::post('/payment/{kodeBooking}/sandbox-callback/{pembayaran}', [PaymentController::class, 'simulateSandboxCallback'])
    ->name('payment.sandbox-callback');

// Payment Gateway Webhook Endpoints (CSRF-excluded, verified by signature/token)
Route::post('/payment/webhook', [WebhookController::class, 'handle'])
    ->middleware('throttle:120,1')
    ->name('payment.webhook');
Route::post('/api/payment/webhook', [WebhookController::class, 'handle'])
    ->middleware('throttle:120,1')
    ->name('api.payment.webhook');

// Internal Portal Authentication (Petugas/Admin & Manager)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:20,1')
    ->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Petugas / Admin Operational Routes
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'active.user', 'role:petugas'])
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/lapangan-jadwal', [FieldSlotController::class, 'index'])->name('fields.index');
        Route::post('/lapangan', [FieldSlotController::class, 'storeField'])->name('fields.store');
        Route::put('/lapangan/{lapangan}', [FieldSlotController::class, 'updateField'])->name('fields.update');
        Route::post('/lapangan/{lapangan}/generate-slots', [FieldSlotController::class, 'generateSlots'])->name('fields.generate-slots');
        Route::post('/slots/{slot}/toggle', [FieldSlotController::class, 'toggleSlot'])->name('slots.toggle');

        Route::get('/booking', [BookingManagementController::class, 'index'])->name('bookings.index');
        Route::get('/booking/{booking}', [BookingManagementController::class, 'show'])->name('bookings.show');
        Route::put('/booking/{booking}', [BookingManagementController::class, 'update'])->name('bookings.update');
        Route::post('/booking/{booking}/cancel', [BookingManagementController::class, 'cancelByAdmin'])->name('bookings.cancel');

        Route::get('/pembayaran', [PaymentManagementController::class, 'index'])->name('payments.index');
        Route::post('/pembayaran/{pembayaran}/confirm', [PaymentManagementController::class, 'confirm'])->name('payments.confirm');
        Route::post('/pembayaran/{pembayaran}/reject', [PaymentManagementController::class, 'reject'])->name('payments.reject');

        Route::get('/pembatalan', [CancellationManagementController::class, 'index'])->name('cancellations.index');
        Route::post('/pembatalan/{refundRequest}/approve', [CancellationManagementController::class, 'approve'])->name('cancellations.approve');
        Route::post('/pembatalan/{refundRequest}/reject', [CancellationManagementController::class, 'reject'])->name('cancellations.reject');

        Route::get('/riwayat', [HistoryController::class, 'index'])->name('history.index');
        Route::post('/riwayat/run-scheduler', [HistoryController::class, 'runScheduler'])->name('scheduler.run');
        Route::post('/riwayat/policies', [HistoryController::class, 'updatePolicies'])->name('policies.update');
    });

// Manager Read-Only & Reporting / Reconciliation Routes
Route::prefix('manager')
    ->name('manager.')
    ->middleware(['auth', 'active.user', 'role:manager'])
    ->group(function () {
        Route::get('/', [ManagerController::class, 'overview'])->name('dashboard');
        Route::get('/laporan', [ManagerController::class, 'reports'])->name('reports');
        Route::get('/laporan/export', [ManagerController::class, 'exportCsv'])->name('reports.export');
        Route::get('/riwayat', [ManagerController::class, 'history'])->name('history');
    });
