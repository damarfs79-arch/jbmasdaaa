<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GameController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/stok', [HomeController::class, 'catalog'])->name('stocks.index');
Route::get('/game/{game:slug}', [HomeController::class, 'game'])->name('games.show');
Route::get('/akun/{account:slug}', [HomeController::class, 'show'])->name('accounts.show');
Route::get('/sitemap.xml', [HomeController::class, 'sitemap'])->name('sitemap');

Route::prefix('admin')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('admin.login.post');
    });

    Route::middleware('auth')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('admin.dashboard');
        Route::post('/logout', [AuthController::class, 'logout'])->name('admin.logout');

        Route::post('/accounts', [AccountController::class, 'store'])->name('admin.accounts.store');
        Route::put('/accounts/{account}', [AccountController::class, 'update'])->name('admin.accounts.update');
        Route::delete('/accounts/{account}', [AccountController::class, 'destroy'])->name('admin.accounts.destroy');

        Route::get('/games', [GameController::class, 'index'])->name('admin.games.index');
        Route::post('/games', [GameController::class, 'store'])->name('admin.games.store');
        Route::put('/games/{game}', [GameController::class, 'update'])->name('admin.games.update');
        Route::delete('/games/{game}/logo', [GameController::class, 'destroyLogo'])->name('admin.games.logo.destroy');
        Route::delete('/games/{game}', [GameController::class, 'destroy'])->name('admin.games.destroy');

        Route::get('/banners', [BannerController::class, 'index'])->name('admin.banners.index');
        Route::post('/banners', [BannerController::class, 'store'])->name('admin.banners.store');
        Route::put('/banners/{banner}', [BannerController::class, 'update'])->name('admin.banners.update');
        Route::delete('/banners/{banner}', [BannerController::class, 'destroy'])->name('admin.banners.destroy');

        Route::get('/transactions', [TransactionController::class, 'index'])->name('admin.transactions');
        Route::put('/transactions/{transaction}', [TransactionController::class, 'update'])->name('admin.transactions.update');
        Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->name('admin.transactions.destroy');

        Route::middleware('super_admin')->group(function () {
            Route::get('/profit-report', [DashboardController::class, 'profitReport'])->name('admin.profit-report');
            Route::get('/settings', [DashboardController::class, 'settings'])->name('admin.settings');
            Route::put('/settings', [DashboardController::class, 'updateSettings'])->name('admin.settings.update');

            Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users.index');
            Route::post('/users', [AdminUserController::class, 'store'])->name('admin.users.store');
            Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('admin.users.update');
            Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('admin.users.destroy');
        });
    });
});
