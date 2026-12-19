<?php

use App\Http\Controllers\Admin\ApplicationController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\GrowthController as AdminGrowthController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\NewsletterController as AdminNewsletterController;
use App\Http\Controllers\Admin\TeachingController as AdminTeachingController;
use App\Http\Controllers\Marketing\EventController;
use App\Http\Controllers\Marketing\MemberApplicationController;
use App\Http\Controllers\Marketing\NewsletterController;
use App\Http\Controllers\Marketing\TeachingController;
use App\Http\Controllers\Portal\ChildController;
use App\Http\Controllers\Portal\DashboardController;
use App\Http\Controllers\Portal\GrowthController;
use App\Http\Controllers\Portal\SubscriptionController;
use App\Http\Controllers\StripeWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public marketing site
|--------------------------------------------------------------------------
*/

// Static pages rendered directly through Inertia.
Route::inertia('/', 'marketing/home')->name('home');
Route::inertia('/about', 'marketing/about')->name('about');
Route::inertia('/services', 'marketing/services')->name('services');
Route::inertia('/contact', 'marketing/contact')->name('contact');
Route::inertia('/privacy', 'marketing/privacy')->name('privacy');

// Weekly teachings archive with search and category filtering.
Route::get('/teachings', [TeachingController::class, 'index'])->name('teachings.index');
Route::get('/teachings/{teaching:slug}', [TeachingController::class, 'show'])->name('teachings.show');

// Past events gallery with date filtering.
Route::get('/events', [EventController::class, 'index'])->name('events.index');

// Membership application form.
Route::get('/apply', [MemberApplicationController::class, 'create'])->name('apply');
Route::post('/apply', [MemberApplicationController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('apply.store');

// Newsletter subscription and double opt-in workflow.
Route::post('/newsletter', [NewsletterController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('newsletter.store');
Route::get('/newsletter/confirm/{token}', [NewsletterController::class, 'confirm'])->name('newsletter.confirm');
Route::get('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe');

// Stripe webhook: public, signature-verified, and exempt from CSRF.
Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

/*
|--------------------------------------------------------------------------
| Authenticated application
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function () {
    // The starter dashboard route now shows the member portal overview.
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Member portal for signed-in parent accounts.
    Route::prefix('portal')->name('portal.')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        // Multi-child registration and profile management.
        Route::get('/children', [ChildController::class, 'index'])->name('children.index');
        Route::post('/children', [ChildController::class, 'store'])->name('children.store');
        Route::match(['put', 'patch'], '/children/{child}', [ChildController::class, 'update'])->name('children.update');
        Route::delete('/children/{child}', [ChildController::class, 'destroy'])->name('children.destroy');

        // Read-only growth overview for the member.
        Route::get('/growth', [GrowthController::class, 'index'])->name('growth.index');

        // Membership subscriptions via Stripe Checkout.
        Route::get('/membership', [SubscriptionController::class, 'index'])->name('membership.index');
        Route::post('/membership/checkout', [SubscriptionController::class, 'checkout'])->name('membership.checkout');
        Route::get('/membership/success', [SubscriptionController::class, 'success'])->name('membership.success');
    });

    // Administration console for staff and administrators.
    Route::middleware('can:manage-content')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        // Membership applications review workflow.
        Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
        Route::patch('/applications/{application}', [ApplicationController::class, 'update'])->name('applications.update');

        // Member directory.
        Route::get('/members', [MemberController::class, 'index'])->name('members.index');

        // Growth accountability tracker.
        Route::get('/growth', [AdminGrowthController::class, 'index'])->name('growth.index');
        Route::post('/growth', [AdminGrowthController::class, 'store'])->name('growth.store');

        // Weekly teachings management.
        Route::get('/teachings', [AdminTeachingController::class, 'index'])->name('teachings.index');
        Route::post('/teachings', [AdminTeachingController::class, 'store'])->name('teachings.store');
        Route::patch('/teachings/{teaching}', [AdminTeachingController::class, 'update'])->name('teachings.update');
        Route::delete('/teachings/{teaching}', [AdminTeachingController::class, 'destroy'])->name('teachings.destroy');

        // Past events and gallery management.
        Route::get('/events', [AdminEventController::class, 'index'])->name('events.index');
        Route::post('/events', [AdminEventController::class, 'store'])->name('events.store');
        Route::patch('/events/{event}', [AdminEventController::class, 'update'])->name('events.update');
        Route::delete('/events/{event}', [AdminEventController::class, 'destroy'])->name('events.destroy');

        // Newsletter subscribers and campaigns.
        Route::get('/newsletter', [AdminNewsletterController::class, 'index'])->name('newsletter.index');
        Route::post('/newsletter/campaigns', [AdminNewsletterController::class, 'store'])->name('newsletter.store');
        Route::post('/newsletter/campaigns/{campaign}/send', [AdminNewsletterController::class, 'send'])->name('newsletter.send');
    });
});

require __DIR__.'/settings.php';
