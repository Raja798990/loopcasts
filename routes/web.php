<?php

use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\MembersController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CourseController::class, 'home'])->name('home');

Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('/courses.html', fn () => redirect()->route('courses.index', status: 301));
Route::get('/courses/{slug}.html', [CourseController::class, 'legacy'])->where('slug', '[a-z0-9-]+');
Route::get('/courses/{course:slug}', [CourseController::class, 'show'])->name('courses.show');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

// Members area: logged in, and access to the course (subscription or bought on its own).
Route::middleware('auth')->group(function () {
    Route::get('/members', [MembersController::class, 'index'])->name('members.index');
    Route::get('/courses/{course:slug}/videos/{video}', [MembersController::class, 'watch'])
        ->middleware('has.access')
        ->scopeBindings()
        ->name('members.watch');
});

// Staff only.
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::redirect('/', '/admin/courses');
    Route::get('/courses', [AdminCourseController::class, 'index'])->name('courses.index');
    Route::get('/courses/{course}/edit', [AdminCourseController::class, 'edit'])->name('courses.edit');
    Route::put('/courses/{course}', [AdminCourseController::class, 'update'])->name('courses.update');
});
