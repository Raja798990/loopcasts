<?php

use App\Http\Controllers\CourseController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CourseController::class, 'home'])->name('home');

Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('/courses.html', fn () => redirect()->route('courses.index', status: 301));
Route::get('/courses/{slug}.html', [CourseController::class, 'legacy'])->where('slug', '[a-z0-9-]+');
Route::get('/courses/{course:slug}', [CourseController::class, 'show'])->name('courses.show');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
