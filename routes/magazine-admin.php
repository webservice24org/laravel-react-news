<?php

use App\Http\Controllers\Admin\MagazineArticleController;
use App\Http\Controllers\Admin\MagazineAuditController;
use App\Http\Controllers\Admin\MagazineEditionController;
use App\Http\Controllers\Admin\MagazineLifecycleController;
use App\Http\Controllers\Admin\MagazineWorkspaceController;
use Illuminate\Support\Facades\Route;

Route::prefix('magazine-editions')->name('magazine-editions.')->group(function () {
    Route::get('/', [MagazineEditionController::class, 'index'])->name('index');
    Route::get('generation-preview', [MagazineEditionController::class, 'preview'])->name('preview');
    Route::post('generate', [MagazineEditionController::class, 'generate'])->name('generate');
    Route::post('/', [MagazineEditionController::class, 'store'])->name('store');
    Route::get('{edition}', [MagazineEditionController::class, 'show'])->where('edition', '[1-9][0-9]{0,17}')->name('show');
    Route::post('{edition}/cover', [MagazineEditionController::class, 'update'])->where('edition', '[1-9][0-9]{0,17}')->name('cover');
    Route::patch('{edition}', [MagazineEditionController::class, 'update'])->where('edition', '[1-9][0-9]{0,17}')->name('update');
});

Route::prefix('magazine-editions')->name('magazine-editions.history.')->group(function () {
    Route::get('{edition}/history', [MagazineAuditController::class, 'index'])->where('edition', '[1-9][0-9]{0,17}')->name('index');
    Route::get('{edition}/history/{event}', [MagazineAuditController::class, 'show'])->where(['edition' => '[1-9][0-9]{0,17}', 'event' => '[1-9][0-9]{0,17}'])->name('show');
});

Route::get('magazine-workspace', [MagazineWorkspaceController::class, 'index'])->name('magazine-workspace.index');

Route::prefix('magazine-editions/{edition}/articles')->where(['edition' => '[1-9][0-9]{0,17}'])->name('magazine-editions.articles.')->group(function () {
    Route::get('/', [MagazineArticleController::class, 'index'])->name('index');
    Route::get('candidates', [MagazineArticleController::class, 'candidates'])->name('candidates');
    Route::post('automatic/preview', [MagazineArticleController::class, 'preview'])->name('preview');
    Route::post('automatic/commit', [MagazineArticleController::class, 'commit'])->name('commit');
    Route::post('assign', [MagazineArticleController::class, 'assign'])->name('assign');
    Route::delete('assignments', [MagazineArticleController::class, 'remove'])->name('remove');
    Route::patch('editorial', [MagazineArticleController::class, 'editorial'])->name('editorial');
});

Route::prefix('magazine-editions/{edition}/lifecycle')->name('magazine-editions.lifecycle.')->where(['edition' => '[1-9][0-9]{0,17}'])->group(function () {
    Route::get('readiness', [MagazineLifecycleController::class, 'readiness'])->name('readiness');
    Route::post('publish', [MagazineLifecycleController::class, 'publish'])->name('publish');
    Route::post('archive', [MagazineLifecycleController::class, 'archive'])->name('archive');
    Route::post('restore', [MagazineLifecycleController::class, 'restore'])->name('restore');
});
