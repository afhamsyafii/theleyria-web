<?php

use App\Http\Controllers\Admin\BusinessController;
use App\Http\Middleware\PrivateAdminResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware([PrivateAdminResponse::class, 'auth', 'can:access-admin'])->group(function () {
    Route::get('/', [BusinessController::class, 'dashboard'])->name('dashboard');
    Route::middleware('can:manage-business')->group(function () {
        Route::get('/enquiries', [BusinessController::class, 'enquiries'])->name('enquiries');
        Route::get('/enquiries/export', [BusinessController::class, 'export'])->middleware('throttle:10,1')->name('enquiries.export');
        Route::get('/enquiries/{enquiry}', [BusinessController::class, 'enquiry'])->name('enquiries.show');
        Route::patch('/enquiries/{enquiry}', [BusinessController::class, 'updateEnquiry'])->name('enquiries.update');
        Route::get('/calendar', [BusinessController::class, 'calendar'])->name('calendar');
        Route::get('/calendar/create', [BusinessController::class, 'bookingForm'])->name('calendar.create');
        Route::post('/calendar', [BusinessController::class, 'saveBooking'])->name('calendar.store');
        Route::get('/calendar/{entry}/edit', [BusinessController::class, 'bookingForm'])->name('calendar.edit');
        Route::put('/calendar/{entry}', [BusinessController::class, 'saveBooking'])->name('calendar.update');
        Route::patch('/capacity', [BusinessController::class, 'capacity'])->name('capacity');
    });
});
