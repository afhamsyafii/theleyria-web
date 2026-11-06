<?php

use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('frontend.home');
});

foreach (['about', 'portfolio', 'stories', 'services', 'packages', 'experience', 'faq', 'contact'] as $page) {
    Route::view('/'.$page, 'frontend.pages.'.$page)->name($page);
}
Route::get('/services/{service}', function (string $service) {
    abort_unless(array_key_exists($service, config('public-site.services')), 404);

    return view('frontend.pages.service', ['service' => config('public-site.services')[$service]]);
})->name('services.show');
Route::post('/contact', [EnquiryController::class, 'store'])
    ->middleware('throttle:5,1')->name('contact.store');

Route::get('/dashboard', function () {
    if (auth()->user()->isStaff()) {
        return to_route('admin.dashboard');
    }

    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

require __DIR__.'/admin.php';
