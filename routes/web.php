<?php

use App\Http\Controllers\SiteBuilderController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteBuilderController::class, 'index'])->name('home');
Route::post('/sites', [SiteBuilderController::class, 'store'])->name('sites.store');
Route::get('/sites/{site}/clarify', [SiteBuilderController::class, 'clarify'])->name('sites.clarify');
Route::post('/sites/{site}/clarify', [SiteBuilderController::class, 'resolveClarifications'])->name('sites.clarify.resolve');
Route::get('/sites/{site}/edit', [SiteBuilderController::class, 'edit'])->name('sites.edit');
Route::put('/sites/{site}/sections/{section}', [SiteBuilderController::class, 'updateSection'])->name('sections.update');
Route::post('/sites/{site}/regenerate', [SiteBuilderController::class, 'regenerateSection'])->name('sites.regenerate');
Route::post('/sites/{site}/publish', [SiteBuilderController::class, 'publish'])->name('sites.publish');
Route::get('/p/{slug}', [SiteBuilderController::class, 'publicShow'])->name('sites.public');