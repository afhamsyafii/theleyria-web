<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicCommunityController;
use App\Http\Controllers\PublicHomepageController;
use App\Http\Controllers\PublicJournalController;
use App\Http\Controllers\PublicLegalController;
use App\Http\Controllers\PublicOfferingController;
use App\Http\Controllers\PublicPortfolioController;
use App\Http\Controllers\PublicWeddingStoryController;
use Illuminate\Support\Facades\Route;

Route::get('/', PublicHomepageController::class);

foreach (['experience'] as $page) {
    Route::view('/'.$page, 'frontend.pages.'.$page)->name($page);
}
foreach (['privacy' => '/privacy-policy', 'terms' => '/terms-and-conditions', 'cookies' => '/cookie-policy'] as $key => $path) {
    Route::get($path, [PublicLegalController::class, 'show'])->name($key);
}
Route::get('/about', [PublicCommunityController::class, 'about'])->name('about');
Route::get('/faq', [PublicCommunityController::class, 'faq'])->name('faq');
Route::get('/journal', [PublicJournalController::class, 'index'])->name('journal');
Route::get('/journal/{slug}', [PublicJournalController::class, 'show'])->name('journal.show');
Route::get('/stories', [PublicWeddingStoryController::class, 'index'])->name('stories');
Route::get('/stories/{slug}', [PublicWeddingStoryController::class, 'show'])->name('stories.show');
Route::get('/portfolio', [PublicPortfolioController::class, 'index'])->name('portfolio');
Route::get('/portfolio/{slug}', [PublicPortfolioController::class, 'show'])->name('portfolio.show');
Route::get('/photographs/{media}/{variant}', [PublicPortfolioController::class, 'image'])->name('portfolio.image');
Route::get('/sitemap.xml', [PublicPortfolioController::class, 'sitemap'])->name('sitemap');
Route::get('/services', [PublicOfferingController::class, 'services'])->name('services');
Route::get('/services/{slug}', [PublicOfferingController::class, 'service'])->name('services.show');
Route::get('/packages', [PublicOfferingController::class, 'packages'])->name('packages');
Route::get('/packages/{slug}', [PublicOfferingController::class, 'package'])->name('packages.show');
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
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
