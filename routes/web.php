<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Public;
use Illuminate\Support\Facades\Route;

Route::get('/', Public\HomeController::class)->name('home');
Route::get('program', [Public\ProgramController::class, 'index'])->name('programs.index');
Route::get('program/{program:slug}', [Public\ProgramController::class, 'show'])->name('programs.show');
Route::get('artikel', [Public\PostController::class, 'index'])->name('posts.index');
Route::get('artikel/{post:slug}', [Public\PostController::class, 'show'])->name('posts.show');
Route::get('tentang', [Public\PageController::class, 'about'])->name('about');
Route::get('halaman/{page:slug}', [Public\PageController::class, 'show'])->name('pages.show');
Route::get('faq', [Public\FaqController::class, 'index'])->name('faq');
Route::get('mitra', [Public\PartnerController::class, 'index'])->name('partners.index');
Route::get('galeri', [Public\GalleryController::class, 'index'])->name('gallery');
Route::get('sitemap.xml', [Public\SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [Public\SitemapController::class, 'robots'])->name('robots');

Route::get('daftar', [Public\ApplicationController::class, 'create'])->name('applications.create');
Route::post('daftar', [Public\ApplicationController::class, 'store'])->middleware('throttle:applications')->name('applications.store');
Route::get('daftar/terkirim', [Public\ApplicationController::class, 'submitted'])->name('applications.submitted');
Route::get('cek-status', [Public\ApplicationStatusController::class, 'show'])->name('applications.status');
Route::post('cek-status', [Public\ApplicationStatusController::class, 'check'])->middleware('throttle:status-check')->name('applications.status.check');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
    });

    Route::middleware('auth')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

        // Articles: every staff role. PostPolicy limits interns to their own unpublished articles.
        Route::resource('posts', Admin\PostController::class)->except('show');

        // Other public content: admins and editors.
        Route::middleware('can:manage-content')->group(function () {
            Route::resource('faqs', Admin\FaqController::class)->except('show');
            Route::resource('gallery', Admin\GalleryItemController::class)->except('show');
            Route::resource('partners', Admin\PartnerController::class)->except('show');
            Route::get('appearance', [Admin\AppearanceController::class, 'edit'])->name('appearance.edit');
            Route::put('appearance', [Admin\AppearanceController::class, 'update'])->name('appearance.update');
            Route::get('pages', [Admin\PageController::class, 'index'])->name('pages.index');
            Route::get('pages/create', [Admin\CustomPageController::class, 'create'])->name('pages.create');
            Route::post('pages', [Admin\CustomPageController::class, 'store'])->name('pages.store');
            Route::get('pages/custom/{page:id}/edit', [Admin\CustomPageController::class, 'edit'])->name('pages.custom.edit');
            Route::put('pages/custom/{page:id}', [Admin\CustomPageController::class, 'update'])->name('pages.custom.update');
            Route::delete('pages/custom/{page:id}', [Admin\CustomPageController::class, 'destroy'])->name('pages.custom.destroy');
            Route::get('pages/{key}/edit', [Admin\PageController::class, 'edit'])->name('pages.edit');
            Route::put('pages/{key}', [Admin\PageController::class, 'update'])->name('pages.update');
        });

        // Recruitment and site settings: admins only.
        Route::middleware('can:manage-recruitment')->group(function () {
            Route::get('applications', [Admin\ApplicationController::class, 'index'])->name('applications.index');
            Route::get('applications/export', Admin\ApplicationExportController::class)->name('applications.export');
            Route::get('applications/{application}', [Admin\ApplicationController::class, 'show'])->name('applications.show');
            Route::put('applications/{application}/status', [Admin\ApplicationController::class, 'updateStatus'])->name('applications.status.update');
            Route::get('applications/{application}/documents/{document}', Admin\ApplicationDocumentController::class)
                ->scopeBindings()
                ->name('applications.documents.show');

            Route::resource('programs', Admin\ProgramController::class)->except('show');
            Route::resource('users', Admin\UserController::class)->except('show');
            Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
        });
    });
});
