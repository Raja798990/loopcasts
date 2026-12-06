<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\NewsletterController as AdminNewsletterController;
use App\Http\Controllers\Admin\SubscriptionController as AdminSubscriptionController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\FakeCheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\MembersController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SupportContextController;
use App\Http\Controllers\SupportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CourseController::class, 'home'])->name('home');

Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('/courses.html', fn () => redirect()->route('courses.index', status: 301));
Route::get('/courses/{slug}.html', [CourseController::class, 'legacy'])->where('slug', '[a-z0-9-]+');
Route::get('/courses/{course:slug}', [CourseController::class, 'show'])->name('courses.show');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/pricing', [OrderController::class, 'pricing'])->name('pricing');

// Ordering: log in first, so the order, the invoice and the access belong to one account.
Route::middleware('auth')->group(function () {
    Route::get('/order/{product:code}', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/order/{product:code}', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/pay', [OrderController::class, 'pay'])->name('orders.pay');
    Route::get('/orders/{order}/return', [OrderController::class, 'return'])->name('orders.return');
});

// Support: contact form (anyone) and the read-only customer facts for the n8n support flow (token only).
Route::get('/support', [SupportController::class, 'create'])->name('support.create');
Route::post('/support', [SupportController::class, 'store'])->middleware('throttle:5,1')->name('support.store');
Route::get('/n8n/support-context', SupportContextController::class)->middleware(['n8n.token', 'throttle:120,1'])->name('n8n.support-context');

// Newsletter: sign up with double opt-in; signed links for confirm and unsubscribe (a changed link gets 403).
Route::get('/newsletter', [NewsletterController::class, 'create'])->name('newsletter.create');
Route::post('/newsletter', [NewsletterController::class, 'store'])->middleware('throttle:5,1')->name('newsletter.store');
Route::get('/newsletter/confirm/{subscriber}', [NewsletterController::class, 'confirm'])->middleware('signed')->name('newsletter.confirm');
Route::get('/newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'showUnsubscribe'])->middleware('signed')->name('newsletter.unsubscribe');
Route::post('/newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'unsubscribe'])->middleware('signed')->name('newsletter.unsubscribe.confirm');
Route::post('/n8n/newsletter/unsubscribe', [NewsletterController::class, 'unsubscribeByReply'])->middleware(['n8n.token', 'throttle:120,1'])->name('n8n.newsletter.unsubscribe');

// Mollie calls this (no login, no CSRF token); it only triggers a status check at Mollie.
Route::post('/webhooks/mollie', [OrderController::class, 'webhook'])->middleware('throttle:60,1')->name('webhooks.mollie');

if (config('payments.gateway') === 'fake' && ! app()->environment('production')) {
    Route::get('/fake-checkout/{payment}', [FakeCheckoutController::class, 'show'])->name('fake-checkout.show');
    Route::post('/fake-checkout/{payment}', [FakeCheckoutController::class, 'update'])->name('fake-checkout.update');
}

// Members area: logged in, and access to the course (subscription or bought on its own).
Route::middleware('auth')->group(function () {
    Route::get('/members', [MembersController::class, 'index'])->name('members.index');
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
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
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
    Route::get('/newsletter', [AdminNewsletterController::class, 'index'])->name('newsletter.index');
    Route::get('/newsletter/export', [AdminNewsletterController::class, 'export'])->name('newsletter.export');
    Route::get('/subscriptions', [AdminSubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::post('/subscriptions/{subscription}/approve', [AdminSubscriptionController::class, 'approve'])->name('subscriptions.approve');
    Route::post('/subscriptions/{subscription}/keep', [AdminSubscriptionController::class, 'keep'])->name('subscriptions.keep');
});
