<?php

use App\Http\Controllers\PropertyImageController;
use App\Http\Controllers\PublicSite\ContentPageController;
use App\Http\Controllers\PublicSite\HomeController;
use App\Http\Controllers\PublicSite\PropertyCatalogController;
use App\Http\Controllers\PublicSite\PropertyShowController;
use App\Http\Controllers\PublicSite\RobotsController;
use App\Http\Controllers\PublicSite\SitemapController;
use App\Http\Controllers\PublicSite\StoreContactInquiryController;
use App\Http\Controllers\PublicSite\StorePropertyInquiryController;
use App\Models\PropertyImage;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('tentang', [ContentPageController::class, 'about'])->name('about');
Route::get('kontak', [ContentPageController::class, 'contact'])->name('contact');
Route::get('faq', [ContentPageController::class, 'faq'])->name('faq');
Route::get('kebijakan-privasi', [ContentPageController::class, 'privacy'])->name('privacy');
Route::get('sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('robots.txt', RobotsController::class)->name('robots');
Route::get('properti', PropertyCatalogController::class)->name('properties.index');
Route::get('properti/{slug}', PropertyShowController::class)
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('properties.show');

Route::middleware('throttle:inquiries')->group(function () {
    Route::post('properti/{slug}/pertanyaan', StorePropertyInquiryController::class)
        ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
        ->name('properties.inquiries.store');
    Route::post('kontak', StoreContactInquiryController::class)->name('contact.inquiries.store');
});

Route::get('media/property-images/{image}/{variant?}', PropertyImageController::class)
    ->whereNumber('image')
    ->whereIn('variant', PropertyImage::VARIANTS)
    ->name('property-images.show');
