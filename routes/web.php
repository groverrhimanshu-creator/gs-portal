<?php

use App\Http\Controllers\Admin\CoordinatorController;
use App\Http\Controllers\Admin\FeedbackController;
use App\Http\Controllers\Admin\HomeController as AdminHome;
use App\Http\Controllers\Admin\HomeworkController as AdminHomework;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PeopleImportController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\ScheduleImportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\ForcePasswordController;
use App\Http\Controllers\ClassFeedbackController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EtransferReceiptController;
use App\Http\Controllers\HomeworkFileController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student\BillingController;
use App\Http\Controllers\Student\ClassController as StudentClass;
use App\Http\Controllers\Student\EtransferController;
use App\Http\Controllers\Student\HomeworkController as StudentHomework;
use App\Http\Controllers\Student\RecordingController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\Teacher\ClassController as TeacherClass;
use App\Http\Controllers\Teacher\HomeworkController as TeacherHomework;
use App\Http\Controllers\Teacher\PerformanceController;
use App\Http\Middleware\EnsureHead;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

// Stripe calls this directly (no login, no CSRF token). See README-WEEK3.md.
Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // First sign-in with a temporary password
    Route::get('/set-password', [ForcePasswordController::class, 'show'])->name('password.force');
    Route::post('/set-password', [ForcePasswordController::class, 'update'])->name('password.force.update');

    // e-Transfer receipts (checked per person inside the controller)
    Route::get('/etransfer/{etransfer}/receipt', EtransferReceiptController::class)->name('etransfer.receipt');

    // Homework files (checked per person inside the controller)
    Route::get('/homework/{homework}/file/{kind}', HomeworkFileController::class)->name('homework.file');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    // Names, emails and accounts are managed by the coordinator, so people cannot edit or delete themselves.
    // Password changes stay available (route password.update in auth.php).

    // ---- Coordinator ----
    Route::middleware(EnsureRole::class . ':admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', AdminHome::class)->name('dashboard');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset');
        Route::post('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');

        // Head coordinator only: money, bulk imports, coordinator accounts
        Route::middleware(EnsureHead::class)->group(function () {
            Route::post('/users/{user}/payment', [UserController::class, 'payment'])->name('users.payment');

            Route::get('/people/import', [PeopleImportController::class, 'form'])->name('people.import');
            Route::get('/people/import/template', [PeopleImportController::class, 'template'])->name('people.import.template');
            Route::post('/people/import', [PeopleImportController::class, 'preview'])->name('people.import.preview');
            Route::post('/people/import/confirm', [PeopleImportController::class, 'confirm'])->name('people.import.confirm');

            Route::post('/etransfers/{etransfer}/approve', [PaymentController::class, 'approve'])->name('etransfers.approve');
            Route::post('/etransfers/{etransfer}/reject', [PaymentController::class, 'reject'])->name('etransfers.reject');

            Route::get('/coordinators', [CoordinatorController::class, 'index'])->name('coordinators.index');
            Route::post('/coordinators', [CoordinatorController::class, 'store'])->name('coordinators.store');
            Route::post('/coordinators/{user}/reset', [CoordinatorController::class, 'reset'])->name('coordinators.reset');
            Route::post('/coordinators/{user}/toggle', [CoordinatorController::class, 'toggle'])->name('coordinators.toggle');
        });

        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/homework', [AdminHomework::class, 'index'])->name('homework.index');
        Route::get('/feedback', [FeedbackController::class, 'index'])->name('feedback.index');

        // Schedule (static paths first so they are not read as {class})
        Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule.index');
        Route::get('/schedule/new', [ScheduleController::class, 'create'])->name('schedule.create');
        Route::post('/schedule', [ScheduleController::class, 'store'])->name('schedule.store');
        Route::get('/schedule/import', [ScheduleImportController::class, 'form'])->name('schedule.import');
        Route::get('/schedule/import/template', [ScheduleImportController::class, 'template'])->name('schedule.import.template');
        Route::post('/schedule/import', [ScheduleImportController::class, 'parse'])->name('schedule.import.parse');
        Route::get('/schedule/import/preview', [ScheduleImportController::class, 'preview'])->name('schedule.import.preview');
        Route::post('/schedule/import/confirm', [ScheduleImportController::class, 'confirm'])->name('schedule.import.confirm');
        Route::get('/schedule/{class}/edit', [ScheduleController::class, 'edit'])->name('schedule.edit');
        Route::put('/schedule/{class}', [ScheduleController::class, 'update'])->name('schedule.update');
        Route::post('/schedule/{class}/cancel', [ScheduleController::class, 'cancel'])->name('schedule.cancel');
        Route::post('/schedule/{class}/complete', [ScheduleController::class, 'complete'])->name('schedule.complete');
        Route::post('/schedule/{class}/recording', [ScheduleController::class, 'recording'])->name('schedule.recording');
    });

    // ---- Teacher ----
    Route::middleware(EnsureRole::class . ':teacher')->prefix('teacher')->name('teacher.')->group(function () {
        Route::get('/', [TeacherClass::class, 'index'])->name('dashboard');
        Route::post('/classes/{class}/join', [TeacherClass::class, 'join'])->name('classes.join');
        Route::post('/classes/{class}/complete', [TeacherClass::class, 'complete'])->name('classes.complete');
        Route::post('/classes/{class}/recording', [TeacherClass::class, 'recording'])->name('classes.recording');
        Route::post('/classes/{class}/feedback', [ClassFeedbackController::class, 'store'])->name('feedback.store');

        Route::get('/performance', PerformanceController::class)->name('performance');
        Route::get('/homework', [TeacherHomework::class, 'index'])->name('homework.index');
        Route::get('/homework/new', [TeacherHomework::class, 'create'])->name('homework.create');
        Route::post('/homework', [TeacherHomework::class, 'store'])->name('homework.store');
        Route::get('/homework/{homework}', [TeacherHomework::class, 'show'])->name('homework.show');
        Route::post('/homework/{homework}/review', [TeacherHomework::class, 'review'])->name('homework.review');
    });

    // ---- Student ----
    Route::middleware(EnsureRole::class . ':student')->prefix('student')->name('student.')->group(function () {
        Route::get('/', [StudentClass::class, 'index'])->name('dashboard');
        Route::post('/classes/{class}/join', [StudentClass::class, 'join'])->name('classes.join');
        Route::post('/classes/{class}/feedback', [ClassFeedbackController::class, 'store'])->name('feedback.store');

        Route::get('/homework', [StudentHomework::class, 'index'])->name('homework.index');
        Route::post('/homework/school', [StudentHomework::class, 'school'])->name('homework.school');
        Route::post('/homework/{homework}/submit', [StudentHomework::class, 'submit'])->name('homework.submit');
        Route::get('/recordings', [RecordingController::class, 'index'])->name('recordings');

        Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
        Route::post('/billing/checkout', [BillingController::class, 'checkout'])->name('billing.checkout');
        Route::post('/billing/etransfer', [EtransferController::class, 'store'])->name('billing.etransfer');
        Route::get('/billing/success', [BillingController::class, 'success'])->name('billing.success');
    });
});

require __DIR__ . '/auth.php';
