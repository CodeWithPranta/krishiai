<?php

use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/llms.txt', [SeoController::class, 'llmsTxt'])->name('seo.llms');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
