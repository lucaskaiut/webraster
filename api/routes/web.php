<?php

use App\Http\Controllers\AppDownloadController;
use Illuminate\Support\Facades\Route;

// Domínio dedicado aos links do app (ex.: app.nuvemax.srv.br).
if (filled(config('app_links.domain'))) {
    Route::domain((string) config('app_links.domain'))->group(function (): void {
        Route::get('/', AppDownloadController::class)->name('app-links.root');
        Route::get('/{platform}', AppDownloadController::class)
            ->whereIn('platform', ['android', 'ios'])
            ->name('app-links.domain-platform');
    });
}

Route::get('/app/{platform?}', AppDownloadController::class)
    ->whereIn('platform', ['android', 'ios'])
    ->name('app-links.download');

Route::get('/', function () {
    return view('welcome');
});
