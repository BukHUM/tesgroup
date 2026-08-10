<?php

use App\Support\CorporateSite;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function () {
    CorporateSite::assertRoutingSafe();

    $registrar = Route::name('corporate.');

    $domain = CorporateSite::publicDomain();
    if ($domain) {
        $registrar = $registrar->domain($domain);
    }

    $prefix = CorporateSite::publicPrefix();
    if ($prefix !== '') {
        $registrar = $registrar->prefix($prefix);
    }

    $registrar->group(function () {
        Route::get('/', [\App\Http\Controllers\Corporate\HomeController::class, 'index'])
            ->name('home');

        Route::get('/operations', [\App\Http\Controllers\Corporate\OperationsController::class, 'index'])
            ->name('operations');

        Route::get('/news', [\App\Http\Controllers\Corporate\NewsController::class, 'index'])
            ->name('news.index');

        Route::get('/news/{slug}', [\App\Http\Controllers\Corporate\NewsController::class, 'show'])
            ->name('news.show')
            ->where('slug', '[a-z0-9\-]+');

        Route::post('/contact', [\App\Http\Controllers\Corporate\ContactController::class, 'store'])
            ->middleware('throttle:corporate-contact')
            ->name('contact.store');

        Route::get('/search', [\App\Http\Controllers\Corporate\HomeController::class, 'search'])
            ->name('search');

        Route::get('/sitemap.xml', [\App\Http\Controllers\Corporate\HomeController::class, 'sitemap'])
            ->name('sitemap');
    });
});
