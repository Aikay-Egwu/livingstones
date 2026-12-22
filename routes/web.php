<?php

use App\Http\Controllers\Admin\ApplicationController;
use App\Http\Controllers\Admin\AssessmentController as AdminAssessmentController;
use App\Http\Controllers\Admin\ChildController as AdminChildController;
use App\Http\Controllers\Admin\ClassRoomController as AdminClassRoomController;
use App\Http\Controllers\Admin\ClassTransitionController as AdminClassTransitionController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\GrowthController as AdminGrowthController;
use App\Http\Controllers\Admin\HabitController as AdminHabitController;
use App\Http\Controllers\Admin\HabitTrackerController as AdminHabitTrackerController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\ModerationController as AdminModerationController;
use App\Http\Controllers\Admin\NewsletterController as AdminNewsletterController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Admin\TeachingCategoryController;
use App\Http\Controllers\Admin\TeachingController as AdminTeachingController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Marketing\EventController;
use App\Http\Controllers\Marketing\MemberApplicationController;
use App\Http\Controllers\Marketing\NewsletterController;
use App\Http\Controllers\Marketing\TeachingController;
use App\Http\Controllers\NewsletterTrackingController;
use App\Http\Controllers\Portal\AssessmentController as PortalAssessmentController;
use App\Http\Controllers\Portal\ChildController;
use App\Http\Controllers\Portal\DashboardController;
use App\Http\Controllers\Portal\GrowthController;
use App\Http\Controllers\Portal\PaymentController;
use App\Http\Controllers\Portal\SubscriptionController;
use App\Http\Controllers\Portal\TeachingController as PortalTeachingController;
use App\Http\Controllers\Portal\TrackerController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\Student\AssessmentController as StudentAssessmentController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\LoginController as StudentLoginController;
use App\Http\Controllers\Student\TeachingController as StudentTeachingController;
use App\Http\Controllers\Student\TrackerController as StudentTrackerController;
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

// Multi-step membership enrolment wizard: parent details, children, confirmation.
Route::get('/apply', [MemberApplicationController::class, 'create'])->name('apply');
Route::post('/apply', [MemberApplicationController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('apply.store');

// Steps 2 and 3 continue under the parent account created in step 1.
Route::middleware('auth')->group(function () {
    Route::get('/apply/children', [MemberApplicationController::class, 'children'])->name('apply.children');
    Route::post('/apply/children', [MemberApplicationController::class, 'storeChild'])
        ->middleware('throttle:30,1')
        ->name('apply.children.store');
    Route::get('/apply/complete', [MemberApplicationController::class, 'complete'])->name('apply.complete');
});

// Newsletter subscription and double opt-in workflow.
Route::post('/newsletter', [NewsletterController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('newsletter.store');
Route::get('/newsletter/confirm/{token}', [NewsletterController::class, 'confirm'])->name('newsletter.confirm');

// Unsubscribe is reachable by link (GET) and by RFC 8058 one-click (POST).
Route::get('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe');
Route::post('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribeOneClick'])->name('newsletter.unsubscribe.one-click');

// Public archive of newsletters that have already been sent.
Route::get('/newsletter/archive', [NewsletterController::class, 'archive'])->name('newsletter.archive');
Route::get('/newsletter/archive/{campaign:slug}', [NewsletterController::class, 'show'])->name('newsletter.show');

// Per-recipient open/click tracking embedded in delivered campaigns.
Route::get('/newsletter/track/open/{token}', [NewsletterTrackingController::class, 'open'])->name('newsletter.track.open');
Route::get('/newsletter/track/click/{token}', [NewsletterTrackingController::class, 'click'])->name('newsletter.track.click');

// Stripe webhook: public, signature-verified, and exempt from CSRF.
Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

/*
|--------------------------------------------------------------------------
| Student (child) area
|--------------------------------------------------------------------------
*/

// Students sign in with credentials their parent created.
Route::prefix('student')->name('student.')->group(function () {
    Route::middleware('guest:child')->group(function () {
        Route::get('/login', [StudentLoginController::class, 'create'])->name('login');
        Route::post('/login', [StudentLoginController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('login.store');
    });

    Route::middleware('auth:child')->group(function () {
        Route::post('/logout', [StudentLoginController::class, 'destroy'])->name('logout');

        // Class teachings, plus reading one and keeping personal notes.
        Route::get('/', StudentDashboardController::class)->name('dashboard');
        Route::get('/teachings/{teaching:slug}', [StudentTeachingController::class, 'show'])->name('teachings.show');
        Route::put('/teachings/{teaching}/notes', [StudentTeachingController::class, 'saveNote'])->name('teachings.notes');

        // Assignments attached to teachings.
        Route::get('/assessments/{assessment}', [StudentAssessmentController::class, 'show'])->name('assessments.show');
        Route::post('/assessments/{assessment}', [StudentAssessmentController::class, 'submit'])->name('assessments.submit');

        // Daily habit tasks.
        Route::get('/tracker', [StudentTrackerController::class, 'index'])->name('tracker.index');
        Route::post('/tracker/marks', [StudentTrackerController::class, 'toggle'])->name('tracker.toggle');
    });
});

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
        // Per-student page: class teachings, their assignments, and habits.
        Route::get('/children/{child}', [ChildController::class, 'show'])->name('children.show');
        Route::put('/children/{child}/login', [ChildController::class, 'updateLogin'])->name('children.login');
        Route::match(['put', 'patch'], '/children/{child}', [ChildController::class, 'update'])->name('children.update');
        Route::delete('/children/{child}', [ChildController::class, 'destroy'])->name('children.destroy');

        // Read-only growth overview for the member.
        Route::get('/growth', [GrowthController::class, 'index'])->name('growth.index');

        // Student accountability habit tracker with monthly photo uploads.
        Route::get('/tracker', [TrackerController::class, 'index'])->name('tracker.index');
        Route::post('/tracker/{child}/marks', [TrackerController::class, 'toggle'])->name('tracker.toggle');
        Route::post('/tracker/{child}/submissions', [TrackerController::class, 'storeSubmission'])->name('tracker.submissions.store');
        Route::get('/tracker-submissions/{submission}/download', [TrackerController::class, 'download'])
            ->middleware('signed')
            ->name('tracker.submissions.download');

        // Member-only full lesson content: notes, video, and downloads.
        Route::get('/teachings', [PortalTeachingController::class, 'index'])->name('teachings.index');
        Route::get('/teachings/{teaching:slug}', [PortalTeachingController::class, 'show'])->name('teachings.show');
        Route::get('/teachings/{teaching}/resources/{index}', [PortalTeachingController::class, 'download'])
            ->middleware('signed')
            ->name('teachings.download');

        // Assessments children can complete, with private answer downloads.
        Route::get('/assessments', [PortalAssessmentController::class, 'index'])->name('assessments.index');
        Route::get('/assessments/{assessment}/children/{child}', [PortalAssessmentController::class, 'show'])->name('assessments.show');
        Route::post('/assessments/{assessment}/children/{child}', [PortalAssessmentController::class, 'submit'])->name('assessments.submit');
        Route::get('/assessment-answers/{answer}/download', [PortalAssessmentController::class, 'download'])
            ->middleware('signed')
            ->name('assessments.download');

        // Membership subscriptions via Stripe Checkout.
        Route::get('/membership', [SubscriptionController::class, 'index'])->name('membership.index');
        Route::post('/membership/checkout', [SubscriptionController::class, 'checkout'])->name('membership.checkout');
        Route::get('/membership/success', [SubscriptionController::class, 'success'])->name('membership.success');

        // Child payments (one-time and recurring) plus saved cards via Stripe.
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments/checkout', [PaymentController::class, 'checkout'])->name('payments.checkout');
        Route::get('/payments/success', [PaymentController::class, 'success'])->name('payments.success');
        Route::post('/payments/cards', [PaymentController::class, 'addCard'])->name('payments.cards.store');
        Route::patch('/payments/cards/{paymentMethod}/default', [PaymentController::class, 'setDefault'])->name('payments.cards.default');
        Route::delete('/payments/cards/{paymentMethod}', [PaymentController::class, 'destroy'])->name('payments.cards.destroy');
    });

    // Administration console for staff and administrators.
    Route::middleware('can:manage-content')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        // Membership applications review workflow.
        Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
        Route::patch('/applications/{application}', [ApplicationController::class, 'update'])->name('applications.update');

        // Member directory and per-member child management.
        Route::get('/members', [MemberController::class, 'index'])->name('members.index');
        Route::get('/members/{member}', [MemberController::class, 'show'])->name('members.show');
        Route::post('/members/{member}/children', [AdminChildController::class, 'store'])->name('members.children.store');
        Route::patch('/members/{member}/children/{child}', [AdminChildController::class, 'update'])->name('members.children.update');
        Route::delete('/members/{member}/children/{child}', [AdminChildController::class, 'destroy'])->name('members.children.destroy');

        // Growth accountability tracker.
        Route::get('/growth', [AdminGrowthController::class, 'index'])->name('growth.index');
        Route::post('/growth', [AdminGrowthController::class, 'store'])->name('growth.store');

        // Read-only student habit tracker with monthly submission history.
        Route::get('/habit-tracker', [AdminHabitTrackerController::class, 'index'])->name('habit-tracker.index');
        Route::get('/habit-tracker/submissions/{submission}/download', [AdminHabitTrackerController::class, 'download'])
            ->middleware('signed')
            ->name('habit-tracker.download');

        // Habit (daily task) definitions and their class assignments.
        Route::get('/habits', [AdminHabitController::class, 'index'])->name('habits.index');
        Route::post('/habits', [AdminHabitController::class, 'store'])->name('habits.store');
        Route::patch('/habits/{habit}', [AdminHabitController::class, 'update'])->name('habits.update');
        Route::delete('/habits/{habit}', [AdminHabitController::class, 'destroy'])->name('habits.destroy');

        // Class management with age ranges, teachers, and schedules.
        Route::get('/classes', [AdminClassRoomController::class, 'index'])->name('classes.index');
        Route::post('/classes', [AdminClassRoomController::class, 'store'])->name('classes.store');
        Route::patch('/classes/{classRoom}', [AdminClassRoomController::class, 'update'])->name('classes.update');
        Route::delete('/classes/{classRoom}', [AdminClassRoomController::class, 'destroy'])->name('classes.destroy');

        // Class transition review queue and manual reassignment.
        Route::get('/transitions', [AdminClassTransitionController::class, 'index'])->name('transitions.index');
        Route::post('/transitions/{proposal}/approve', [AdminClassTransitionController::class, 'approve'])->name('transitions.approve');
        Route::post('/transitions/{proposal}/reject', [AdminClassTransitionController::class, 'reject'])->name('transitions.reject');
        Route::post('/members/{member}/children/{child}/class', [AdminClassTransitionController::class, 'reassign'])->name('members.children.reassign');

        // Weekly teachings management.
        Route::get('/teachings', [AdminTeachingController::class, 'index'])->name('teachings.index');
        Route::post('/teachings', [AdminTeachingController::class, 'store'])->name('teachings.store');
        Route::patch('/teachings/{teaching}', [AdminTeachingController::class, 'update'])->name('teachings.update');
        Route::post('/teachings/{teaching}/publish', [AdminTeachingController::class, 'publish'])->name('teachings.publish');
        Route::post('/teachings/{teaching}/unpublish', [AdminTeachingController::class, 'unpublish'])->name('teachings.unpublish');
        Route::delete('/teachings/{teaching}', [AdminTeachingController::class, 'destroy'])->name('teachings.destroy');

        // Teaching categories used to group the archive.
        Route::post('/teaching-categories', [TeachingCategoryController::class, 'store'])->name('teaching-categories.store');
        Route::patch('/teaching-categories/{category}', [TeachingCategoryController::class, 'update'])->name('teaching-categories.update');
        Route::delete('/teaching-categories/{category}', [TeachingCategoryController::class, 'destroy'])->name('teaching-categories.destroy');

        // Assessments and their question builder, attached to teachings.
        Route::get('/assessments', [AdminAssessmentController::class, 'index'])->name('assessments.index');
        Route::post('/assessments', [AdminAssessmentController::class, 'store'])->name('assessments.store');
        Route::patch('/assessments/{assessment}', [AdminAssessmentController::class, 'update'])->name('assessments.update');
        Route::delete('/assessments/{assessment}', [AdminAssessmentController::class, 'destroy'])->name('assessments.destroy');
        Route::post('/assessments/{assessment}/questions', [AdminAssessmentController::class, 'storeQuestion'])->name('assessments.questions.store');
        Route::patch('/assessments/{assessment}/questions/{question}', [AdminAssessmentController::class, 'updateQuestion'])->name('assessments.questions.update');
        Route::delete('/assessments/{assessment}/questions/{question}', [AdminAssessmentController::class, 'destroyQuestion'])->name('assessments.questions.destroy');
        Route::post('/assessments/{assessment}/questions/reorder', [AdminAssessmentController::class, 'reorderQuestions'])->name('assessments.questions.reorder');

        // Past events and gallery management.
        Route::get('/events', [AdminEventController::class, 'index'])->name('events.index');
        Route::post('/events', [AdminEventController::class, 'store'])->name('events.store');
        Route::patch('/events/{event}', [AdminEventController::class, 'update'])->name('events.update');
        Route::delete('/events/{event}', [AdminEventController::class, 'destroy'])->name('events.destroy');

        // Newsletter dashboard: subscribers, segments, and campaigns.
        Route::get('/newsletter', [AdminNewsletterController::class, 'index'])->name('newsletter.index');

        // Subscriber management, import/export, and GDPR handling.
        Route::post('/newsletter/subscribers', [AdminNewsletterController::class, 'storeSubscriber'])->name('newsletter.subscribers.store');
        Route::patch('/newsletter/subscribers/{subscriber}', [AdminNewsletterController::class, 'updateSubscriber'])->name('newsletter.subscribers.update');
        Route::delete('/newsletter/subscribers/{subscriber}', [AdminNewsletterController::class, 'destroySubscriber'])->name('newsletter.subscribers.destroy');
        Route::get('/newsletter/subscribers/export', [AdminNewsletterController::class, 'exportSubscribers'])->name('newsletter.subscribers.export');
        Route::post('/newsletter/subscribers/import', [AdminNewsletterController::class, 'importSubscribers'])->name('newsletter.subscribers.import');
        Route::get('/newsletter/subscribers/{subscriber}/export', [AdminNewsletterController::class, 'exportSubscriberData'])->name('newsletter.subscribers.export-data');
        Route::delete('/newsletter/subscribers/{subscriber}/erase', [AdminNewsletterController::class, 'eraseSubscriber'])->name('newsletter.subscribers.erase');

        // Segments used to target campaigns.
        Route::post('/newsletter/segments', [AdminNewsletterController::class, 'storeSegment'])->name('newsletter.segments.store');
        Route::patch('/newsletter/segments/{segment}', [AdminNewsletterController::class, 'updateSegment'])->name('newsletter.segments.update');
        Route::delete('/newsletter/segments/{segment}', [AdminNewsletterController::class, 'destroySegment'])->name('newsletter.segments.destroy');

        // Campaign builder with preview, test send, scheduling, and dispatch.
        Route::post('/newsletter/campaigns', [AdminNewsletterController::class, 'store'])->name('newsletter.store');
        Route::patch('/newsletter/campaigns/{campaign}', [AdminNewsletterController::class, 'update'])->name('newsletter.update');
        Route::delete('/newsletter/campaigns/{campaign}', [AdminNewsletterController::class, 'destroy'])->name('newsletter.destroy');
        Route::get('/newsletter/campaigns/{campaign}/preview', [AdminNewsletterController::class, 'preview'])->name('newsletter.preview');
        Route::post('/newsletter/campaigns/{campaign}/test', [AdminNewsletterController::class, 'testSend'])->name('newsletter.test');
        Route::post('/newsletter/campaigns/{campaign}/schedule', [AdminNewsletterController::class, 'schedule'])->name('newsletter.schedule');
        Route::post('/newsletter/campaigns/{campaign}/send', [AdminNewsletterController::class, 'send'])->name('newsletter.send');
    });

    // Administrator-only staff and administrator provisioning.
    Route::middleware('can:manage-admins')->prefix('admin/users')->name('admin.users.')->group(function () {
        Route::get('/', [UserManagementController::class, 'index'])->name('index');
        Route::post('/', [UserManagementController::class, 'store'])->name('store');
        Route::patch('/{user}', [UserManagementController::class, 'update'])->name('update');
        Route::delete('/{user}', [UserManagementController::class, 'destroy'])->name('destroy');
    });

    // Administrator-only account moderation (suspend, close, reinstate).
    Route::middleware('can:manage-accounts')->prefix('admin/members')->name('admin.members.')->group(function () {
        Route::post('/{member}/suspend', [AdminModerationController::class, 'suspend'])->name('suspend');
        Route::post('/{member}/close', [AdminModerationController::class, 'close'])->name('close');
        Route::post('/{member}/reinstate', [AdminModerationController::class, 'reinstate'])->name('reinstate');
    });

    // Administrator-only payment reporting and CSV export.
    Route::middleware('can:manage-payments')->prefix('admin/payments')->name('admin.payments.')->group(function () {
        Route::get('/', [AdminPaymentController::class, 'index'])->name('index');
        Route::get('/export', [AdminPaymentController::class, 'export'])->name('export');
        Route::patch('/fee', [AdminPaymentController::class, 'updateFee'])->name('fee');
    });

    // Administrator-only student records, assignments, habits, and monthly payments.
    Route::middleware('can:manage-payments')->prefix('admin/students')->name('admin.students.')->group(function () {
        Route::get('/', [AdminStudentController::class, 'index'])->name('index');
        Route::get('/{child}', [AdminStudentController::class, 'show'])->name('show');
        Route::patch('/{child}/payment', [AdminStudentController::class, 'updatePayment'])->name('payment.update');
    });
});

require __DIR__.'/settings.php';
