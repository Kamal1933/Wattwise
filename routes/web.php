<?php

use App\Http\Controllers\Web\AnalysisController;
use App\Http\Controllers\Web\AppliancesController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CategoryAdminController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\HistoryController;
use App\Http\Controllers\Web\LandingController;
use App\Http\Controllers\Web\PasswordResetController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\RecommendationsController;
use App\Http\Controllers\Web\ReportsController;
use App\Http\Controllers\Web\RuleController;
use App\Http\Controllers\Web\SettingsController;
use App\Http\Controllers\Web\TariffAdminController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');

    // Lupa kata sandi: the reset email links to password.reset (name used by Laravel's notification)
    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'store'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard: summary and KPIs only
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Analisis & Rekomendasi
    Route::get('/analysis', [AnalysisController::class, 'index'])->name('analysis.index');
    Route::post('/households/{household}/reanalyze', [AnalysisController::class, 'reanalyze'])->name('households.reanalyze');
    Route::patch('/recommendations/{recommendation}/status', [RecommendationsController::class, 'updateStatus'])->name('recommendations.status');

    // Data Peralatan Elektronik
    Route::get('/appliances', [AppliancesController::class, 'index'])->name('appliances.index');
    Route::get('/appliances/{appliance}', [AppliancesController::class, 'show'])->name('appliances.show');
    Route::post('/households/{household}/appliances', [AppliancesController::class, 'store'])->name('households.appliances.store');
    Route::put('/appliances/{appliance}', [AppliancesController::class, 'update'])->name('appliances.update');
    Route::delete('/appliances/{appliance}', [AppliancesController::class, 'destroy'])->name('appliances.destroy');

    // Laporan Konsumsi Energi, including the detail of each past period
    Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
    Route::get('/history/{period}', [HistoryController::class, 'show'])->name('history.show');
    Route::post('/households/{household}/meter-readings', [ReportsController::class, 'storeMeterReading'])->name('households.meter.store');
    Route::put('/meter-readings/{reading}', [ReportsController::class, 'updateMeterReading'])->name('meter-readings.update');
    Route::delete('/meter-readings/{reading}', [ReportsController::class, 'destroyMeterReading'])->name('meter-readings.destroy');

    // Menus that were merged: keep old links working
    Route::redirect('/recommendations', '/analysis');
    Route::redirect('/history', '/reports');

    // Profil Pengguna
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
    Route::delete('/profile/photo', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');

    // Pengaturan (rumah tangga)
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/households', [SettingsController::class, 'storeHousehold'])->name('dashboard.households.store');
    Route::put('/households/{household}', [SettingsController::class, 'updateHousehold'])->name('settings.households.update');
    Route::delete('/households/{household}', [SettingsController::class, 'destroyHousehold'])->name('settings.households.destroy');

    // Administrator
    // Administrator: knowledge base, PLN tariffs and appliance categories
    Route::middleware('can:admin')->group(function () {
        Route::get('/dashboard/aturan', [RuleController::class, 'index'])->name('dashboard.rules');
        Route::get('/dashboard/aturan/tambah', [RuleController::class, 'create'])->name('dashboard.rules.create');
        Route::post('/dashboard/aturan', [RuleController::class, 'store'])->name('dashboard.rules.store');
        Route::get('/dashboard/aturan/{rule}/ubah', [RuleController::class, 'edit'])->name('dashboard.rules.edit');
        Route::put('/dashboard/aturan/{rule}', [RuleController::class, 'update'])->name('dashboard.rules.update');
        Route::patch('/dashboard/aturan/{rule}/status', [RuleController::class, 'toggle'])->name('dashboard.rules.toggle');
        Route::delete('/dashboard/aturan/{rule}', [RuleController::class, 'destroy'])->name('dashboard.rules.destroy');

        Route::get('/admin/tarif', [TariffAdminController::class, 'index'])->name('admin.tariffs.index');
        Route::post('/admin/tarif', [TariffAdminController::class, 'store'])->name('admin.tariffs.store');
        Route::put('/admin/tarif/{tariff}', [TariffAdminController::class, 'update'])->name('admin.tariffs.update');
        Route::delete('/admin/tarif/{tariff}', [TariffAdminController::class, 'destroy'])->name('admin.tariffs.destroy');

        Route::get('/admin/kategori', [CategoryAdminController::class, 'index'])->name('admin.categories.index');
        Route::post('/admin/kategori', [CategoryAdminController::class, 'store'])->name('admin.categories.store');
        Route::put('/admin/kategori/{category}', [CategoryAdminController::class, 'update'])->name('admin.categories.update');
        Route::delete('/admin/kategori/{category}', [CategoryAdminController::class, 'destroy'])->name('admin.categories.destroy');
    });
});
