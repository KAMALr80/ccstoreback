<?php

use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmailController;
use App\Http\Controllers\Admin\HomepageConfigController;
use App\Http\Controllers\Admin\NewsletterController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth', 'verified', 'admin'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('users', [UserController::class, 'store'])->name('users.store');
    Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::patch('users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])->name('users.updateStatus');

    Route::get('brands', [BrandController::class, 'index'])->name('brands.index');
    Route::get('brands/{brand}', [BrandController::class, 'show'])->name('brands.show');

    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::patch('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::get('categories/{category}', [CategoryController::class, 'show'])->name('categories.show');

    Route::get('products', [ProductController::class, 'index'])->name('products.index');
    Route::get('products/{product}', [ProductController::class, 'show'])->name('products.show');
    Route::patch('products/{product}/badge', [ProductController::class, 'updateBadge'])->name('products.badge');

    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/export', [OrderController::class, 'export'])->middleware('throttle:20,1')->name('orders.export');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->middleware('throttle:60,1')->name('orders.updateStatus');

    // Newsletter sign-ups from the storefront footer, and the customer email status page.
    Route::get('newsletter', [NewsletterController::class, 'index'])->name('newsletter.index');
    Route::get('newsletter/export', [NewsletterController::class, 'export'])->middleware('throttle:20,1')->name('newsletter.export');
    Route::delete('newsletter/{subscriber}', [NewsletterController::class, 'destroy'])->whereNumber('subscriber')->middleware('throttle:60,1')->name('newsletter.destroy');
    Route::get('emails', [EmailController::class, 'index'])->name('emails.index');
    Route::post('emails/retry', [EmailController::class, 'retry'])->middleware('throttle:20,1')->name('emails.retry');

    Route::get('homepage', [HomepageConfigController::class, 'index'])->name('homepage.index');
    Route::get('homepage/create', [HomepageConfigController::class, 'create'])->name('homepage.create');
    Route::post('homepage', [HomepageConfigController::class, 'store'])->name('homepage.store');
    Route::get('homepage/{config}/edit', [HomepageConfigController::class, 'edit'])->name('homepage.edit');
    Route::patch('homepage/{config}', [HomepageConfigController::class, 'update'])->name('homepage.update');
    Route::delete('homepage/{config}', [HomepageConfigController::class, 'destroy'])->name('homepage.destroy');
    Route::post('homepage/{config}/sections/reorder', [HomepageConfigController::class, 'reorderSections'])->name('homepage.sections.reorder');
    Route::post('homepage/{config}/sections', [HomepageConfigController::class, 'storeSection'])->name('homepage.sections.store');
    Route::patch('homepage/{config}/sections/{section}', [HomepageConfigController::class, 'updateSection'])->name('homepage.sections.update');
    Route::delete('homepage/{config}/sections/{section}', [HomepageConfigController::class, 'destroySection'])->name('homepage.sections.destroy');
    Route::post('homepage/{config}/sections/{section}/items', [HomepageConfigController::class, 'storeItem'])->name('homepage.sections.items.store');
    Route::post('homepage/{config}/sections/{section}/items/reorder', [HomepageConfigController::class, 'reorderItems'])->name('homepage.sections.items.reorder');
    Route::post('homepage/{config}/sections/{section}/items/bulk-brands', [HomepageConfigController::class, 'storeBrandLogos'])->name('homepage.sections.items.bulk-brands');
    Route::post('homepage/{config}/sections/{section}/items/{item}', [HomepageConfigController::class, 'updateItem'])->name('homepage.sections.items.update');
    Route::delete('homepage/{config}/sections/{section}/items/{item}', [HomepageConfigController::class, 'destroyItem'])->name('homepage.sections.items.destroy');
});
