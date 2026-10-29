<?php

use App\Http\Controllers\BrandingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentRetryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WebPageImportController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\RememberCurrentWorkspace;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('workspaces', WorkspaceController::class);

    Route::scopeBindings()->middleware(RememberCurrentWorkspace::class)->prefix('workspaces/{workspace}')->name('workspaces.')->group(function () {
        Route::resource('documents', DocumentController::class)->only(['index', 'store', 'show', 'destroy']);
        Route::post('documents/web-pages', [WebPageImportController::class, 'store'])->name('documents.web-pages.store');
        Route::post('documents/{document}/retry', [DocumentRetryController::class, 'store'])->name('documents.retry');
    });

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');

    Route::get('settings/branding', [BrandingController::class, 'edit'])->name('branding.edit');
    Route::post('settings/branding', [BrandingController::class, 'update'])->name('branding.update');
    Route::delete('settings/branding/preview', [BrandingController::class, 'destroy'])->name('branding.preview.destroy');
});
