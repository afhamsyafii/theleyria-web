<?php

use App\Http\Controllers\Admin\BusinessController;
use App\Http\Controllers\Admin\FaqCategoryController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\JournalCategoryController;
use App\Http\Controllers\Admin\JournalController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\OfferingCategoryController;
use App\Http\Controllers\Admin\OfferingController;
use App\Http\Controllers\Admin\PackageAddonController;
use App\Http\Controllers\Admin\PortfolioCategoryController;
use App\Http\Controllers\Admin\PortfolioController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\WebsiteContentController;
use App\Http\Controllers\Admin\WebsiteSettingController;
use App\Http\Controllers\Admin\WeddingStoryCategoryController;
use App\Http\Controllers\Admin\WeddingStoryController;
use App\Http\Middleware\PrivateAdminResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware([PrivateAdminResponse::class, 'auth', 'can:access-admin'])->group(function () {
    Route::middleware('can:manage-site-content')->group(function () {
        $controller = WebsiteContentController::class;
        Route::get('/website-content', [$controller, 'index'])->name('website-content.index');
        Route::get('/website-content/{page}/edit', [$controller, 'edit'])->whereNumber('page')->name('website-content.edit');
        Route::post('/website-content/{page}', [$controller, 'store'])->whereNumber('page')->name('website-content.store');
        Route::get('/website-content/{page}/preview/{revision}', [$controller, 'preview'])->whereNumber(['page', 'revision'])->name('website-content.preview');
        Route::post('/website-content/{page}/publish', [$controller, 'publish'])->whereNumber('page')->middleware('can:publish-site-content')->name('website-content.publish');
        Route::post('/website-content/{page}/reset', [$controller, 'reset'])->whereNumber('page')->middleware('can:publish-site-content')->name('website-content.reset');
    });
    Route::middleware('can:manage-site-settings')->group(function () {
        Route::get('/website-settings', [WebsiteSettingController::class, 'index'])->name('website-settings.index');
        Route::put('/website-settings/{group}', [WebsiteSettingController::class, 'update'])->name('website-settings.update');
    });
    Route::middleware('can:manage-journal')->group(function () {
        $controller = JournalController::class;
        Route::get('/journal', [$controller, 'index'])->name('journal.index');
        Route::get('/journal/create', [$controller, 'create'])->name('journal.create');
        Route::post('/journal', [$controller, 'store'])->name('journal.store');
        Route::get('/journal/{article}/edit', [$controller, 'edit'])->whereNumber('article')->name('journal.edit');
        Route::put('/journal/{article}', [$controller, 'update'])->whereNumber('article')->name('journal.update');
        Route::delete('/journal/{article}', [$controller, 'destroy'])->whereNumber('article')->name('journal.destroy');
        Route::get('/journal/{article}/preview', [$controller, 'preview'])->whereNumber('article')->name('journal.preview');
        Route::middleware('can:publish-journal')->group(function () {
            $controller = JournalCategoryController::class;
            Route::get('/journal-categories', [$controller, 'index'])->name('journal.categories.index');
            Route::post('/journal-categories', [$controller, 'store'])->name('journal.categories.store');
            Route::put('/journal-categories/{category}', [$controller, 'update'])->name('journal.categories.update');
            Route::delete('/journal-categories/{category}', [$controller, 'destroy'])->name('journal.categories.destroy');
        });
    });
    Route::middleware('can:manage-community')->group(function () {
        foreach (['testimonials' => TestimonialController::class, 'faqs' => FaqController::class] as $prefix => $controller) {
            Route::get('/'.$prefix, [$controller, 'index'])->name($prefix.'.index');
            Route::get('/'.$prefix.'/create', [$controller, 'create'])->name($prefix.'.create');
            Route::post('/'.$prefix, [$controller, 'store'])->name($prefix.'.store');
            Route::post('/'.$prefix.'/order', [$controller, 'order'])->middleware('can:publish-community')->name($prefix.'.order');
            Route::get('/'.$prefix.'/{item}/edit', [$controller, 'edit'])->whereNumber('item')->name($prefix.'.edit');
            Route::put('/'.$prefix.'/{item}', [$controller, 'update'])->whereNumber('item')->name($prefix.'.update');
            Route::delete('/'.$prefix.'/{item}', [$controller, 'destroy'])->whereNumber('item')->name($prefix.'.destroy');
            Route::get('/'.$prefix.'/{item}/preview', [$controller, 'preview'])->whereNumber('item')->name($prefix.'.preview');
        }
        Route::middleware('can:publish-community')->group(function () {
            Route::get('/faq-categories', [FaqCategoryController::class, 'index'])->name('faq-categories.index');
            Route::post('/faq-categories', [FaqCategoryController::class, 'store'])->name('faq-categories.store');
            Route::put('/faq-categories/{category}', [FaqCategoryController::class, 'update'])->name('faq-categories.update');
            Route::delete('/faq-categories/{category}', [FaqCategoryController::class, 'destroy'])->name('faq-categories.destroy');
        });
    });
    Route::prefix('catalog/{kind}')->where(['kind' => 'service|package'])->middleware('can:manage-offerings')->group(function () {
        Route::get('/', [OfferingController::class, 'index'])->name('offerings.index');
        Route::get('/create', [OfferingController::class, 'create'])->name('offerings.create');
        Route::post('/', [OfferingController::class, 'store'])->name('offerings.store');
        Route::get('/{offering}/edit', [OfferingController::class, 'edit'])->whereNumber('offering')->name('offerings.edit');
        Route::put('/{offering}', [OfferingController::class, 'update'])->whereNumber('offering')->name('offerings.update');
        Route::delete('/{offering}', [OfferingController::class, 'destroy'])->whereNumber('offering')->name('offerings.destroy');
        Route::get('/{offering}/preview', [OfferingController::class, 'preview'])->whereNumber('offering')->name('offerings.preview');
        Route::middleware('can:publish-offerings')->group(function () {
            Route::get('/categories', [OfferingCategoryController::class, 'index'])->name('offering-categories.index');
            Route::post('/categories', [OfferingCategoryController::class, 'store'])->name('offering-categories.store');
            Route::put('/categories/{category}', [OfferingCategoryController::class, 'update'])->name('offering-categories.update');
            Route::delete('/categories/{category}', [OfferingCategoryController::class, 'destroy'])->name('offering-categories.destroy');
        });
    });
    Route::middleware('can:publish-offerings')->group(function () {
        Route::get('/add-ons', [PackageAddonController::class, 'index'])->name('addons.index');
        Route::post('/add-ons', [PackageAddonController::class, 'store'])->name('addons.store');
        Route::put('/add-ons/{addon}', [PackageAddonController::class, 'update'])->name('addons.update');
        Route::delete('/add-ons/{addon}', [PackageAddonController::class, 'destroy'])->name('addons.destroy');
    });
    Route::middleware('can:manage-stories')->group(function () {
        Route::get('/stories', [WeddingStoryController::class, 'index'])->name('stories.index');
        Route::get('/stories/create', [WeddingStoryController::class, 'create'])->name('stories.create');
        Route::post('/stories', [WeddingStoryController::class, 'store'])->name('stories.store');
        Route::get('/stories/{story}/edit', [WeddingStoryController::class, 'edit'])->name('stories.edit');
        Route::put('/stories/{story}', [WeddingStoryController::class, 'update'])->name('stories.update');
        Route::delete('/stories/{story}', [WeddingStoryController::class, 'destroy'])->name('stories.destroy');
        Route::get('/stories/{story}/preview', [WeddingStoryController::class, 'preview'])->name('stories.preview');
        Route::middleware('can:publish-stories')->group(function () {
            Route::get('/story-categories', [WeddingStoryCategoryController::class, 'index'])->name('stories.categories');
            Route::post('/story-categories', [WeddingStoryCategoryController::class, 'store'])->name('stories.categories.store');
            Route::put('/story-categories/{category}', [WeddingStoryCategoryController::class, 'update'])->name('stories.categories.update');
            Route::delete('/story-categories/{category}', [WeddingStoryCategoryController::class, 'destroy'])->name('stories.categories.destroy');
        });
    });
    Route::middleware('can:manage-portfolio')->group(function () {
        Route::get('/portfolio', [PortfolioController::class, 'index'])->name('portfolio.index');
        Route::get('/portfolio/create', [PortfolioController::class, 'create'])->name('portfolio.create');
        Route::post('/portfolio', [PortfolioController::class, 'store'])->name('portfolio.store');
        Route::get('/portfolio/{collection}/edit', [PortfolioController::class, 'edit'])->name('portfolio.edit');
        Route::put('/portfolio/{collection}', [PortfolioController::class, 'update'])->name('portfolio.update');
        Route::delete('/portfolio/{collection}', [PortfolioController::class, 'destroy'])->name('portfolio.destroy');
        Route::get('/portfolio/{collection}/preview', [PortfolioController::class, 'preview'])->name('portfolio.preview');
        Route::middleware('can:publish-portfolio')->group(function () {
            Route::get('/portfolio-categories', [PortfolioCategoryController::class, 'index'])->name('portfolio.categories');
            Route::post('/portfolio-categories', [PortfolioCategoryController::class, 'store'])->name('portfolio.categories.store');
            Route::put('/portfolio-categories/{category}', [PortfolioCategoryController::class, 'update'])->name('portfolio.categories.update');
            Route::delete('/portfolio-categories/{category}', [PortfolioCategoryController::class, 'destroy'])->name('portfolio.categories.destroy');
        });
    });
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
