<?php

use App\Http\Controllers\Admin\BusinessController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Middleware\PrivateAdminResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware([PrivateAdminResponse::class, 'auth', 'can:access-admin'])->group(function () {
    Route::middleware('can:manage-media')->prefix('media')->name('media.')->group(function () {
        Route::get('/', [MediaController::class, 'index'])->name('index');
        Route::post('/', [MediaController::class, 'upload'])->middleware('throttle:20,1')->name('upload');
        Route::get('/selection', [MediaController::class, 'selection'])->name('selection');
        Route::delete('/', [MediaController::class, 'destroy'])->middleware('can:delete-media')->name('destroy');
        Route::get('/{media}', [MediaController::class, 'show'])->name('show');
        Route::patch('/{media}', [MediaController::class, 'update'])->name('update');
        Route::get('/{media}/image/{variant}', [MediaController::class, 'image'])->name('image');
    });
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
