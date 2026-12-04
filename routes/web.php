<?php

use Illuminate\Support\Facades\Route;
use Presentation\Http\Controllers\AdminRbacController;
use Presentation\Http\Controllers\AuthController;
use Presentation\Http\Controllers\CustomerController;
use Presentation\Http\Controllers\DashboardController;
use Presentation\Http\Controllers\FinancialController;
use Presentation\Http\Controllers\ReservationController;
use Presentation\Http\Controllers\TicketingManifestCargoController;
use Presentation\Http\Controllers\TripController;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth.custom')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Trips, Fleet, Fare Classes & Seat Maps
    Route::get('/trips', [TripController::class, 'index'])->name('trips.index');
    Route::get('/trips/create', [TripController::class, 'create'])->name('trips.create');
    Route::post('/trips', [TripController::class, 'store'])->name('trips.store');
    Route::get('/trips/{id}', [TripController::class, 'show'])->name('trips.show');
    Route::post('/trips/{id}/status', [TripController::class, 'updateStatus'])->name('trips.status');

    // Customers & Passengers
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/customers/lookup-phone', [CustomerController::class, 'lookupByPhone'])->name('customers.lookup');
    Route::get('/customers/{id}', [CustomerController::class, 'show'])->name('customers.show');

    // Unified Reservations & Waiting List
    Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::get('/reservations/create', [ReservationController::class, 'create'])->name('reservations.create');
    Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store');
    Route::post('/reservations/waitlist', [ReservationController::class, 'addToWaitlist'])->name('reservations.waitlist');
    Route::post('/reservations/release-expired', [ReservationController::class, 'releaseExpired'])->name('reservations.releaseExpired');
    Route::get('/reservations/{id}', [ReservationController::class, 'show'])->name('reservations.show');
    Route::post('/reservations/{id}/status', [ReservationController::class, 'updateStatus'])->name('reservations.status');
    Route::post('/reservations/{id}/issue-tickets', [ReservationController::class, 'issueTickets'])->name('reservations.issueTickets');

    // Tickets, Border Manifests & Cargo
    Route::get('/tickets', [TicketingManifestCargoController::class, 'ticketsIndex'])->name('tickets.index');
    Route::get('/tickets/{id}', [TicketingManifestCargoController::class, 'showTicket'])->name('tickets.show');
    Route::post('/tickets/{id}/reissue', [TicketingManifestCargoController::class, 'reissueTicket'])->name('tickets.reissue');

    Route::get('/manifests', [TicketingManifestCargoController::class, 'manifestsIndex'])->name('manifests.index');
    Route::post('/manifests', [TicketingManifestCargoController::class, 'generateManifest'])->name('manifests.store');
    Route::get('/manifests/{id}', [TicketingManifestCargoController::class, 'showManifest'])->name('manifests.show');

    Route::get('/cargo', [TicketingManifestCargoController::class, 'cargoIndex'])->name('cargo.index');
    Route::post('/cargo', [TicketingManifestCargoController::class, 'storeCargo'])->name('cargo.store');
    Route::post('/cargo/{id}/status', [TicketingManifestCargoController::class, 'updateCargoStatus'])->name('cargo.status');

    // Financials: Invoices, Payments, Refunds, Settlements
    Route::get('/financials/invoices', [FinancialController::class, 'invoices'])->name('financials.invoices');
    Route::get('/financials/payments', [FinancialController::class, 'payments'])->name('financials.payments');
    Route::post('/financials/payments', [FinancialController::class, 'storePayment'])->name('financials.payments.store');
    Route::post('/financials/payments/{id}/verify', [FinancialController::class, 'verifyPayment'])->name('financials.payments.verify');
    Route::get('/financials/refunds', [FinancialController::class, 'refunds'])->name('financials.refunds');
    Route::post('/financials/refunds', [FinancialController::class, 'storeRefund'])->name('financials.refunds.store');
    Route::get('/financials/settlements', [FinancialController::class, 'settlements'])->name('financials.settlements');
    Route::post('/financials/settlements', [FinancialController::class, 'generateSettlement'])->name('financials.settlements.store');
    Route::post('/financials/settlements/{id}/approve', [FinancialController::class, 'approveSettlement'])->name('financials.settlements.approve');

    // Admin, RBAC & Audit Logs
    Route::get('/admin', [AdminRbacController::class, 'index'])->name('admin.index');
    Route::post('/admin/users', [AdminRbacController::class, 'storeUser'])->name('admin.users.store');
    Route::get('/admin/audit', [AdminRbacController::class, 'auditLogs'])->name('admin.audit');
});
