<?php

use App\Http\Controllers\Web\ApprovalController;
use App\Http\Controllers\Web\AttendanceController;
use App\Http\Controllers\Web\CheckInController;
use App\Http\Controllers\Web\GoogleAuthController;
use App\Http\Controllers\Web\LinkParticipantUserController;
use App\Http\Controllers\Web\MyAttendanceController;
use App\Http\Controllers\Web\ParticipantController;
use App\Http\Controllers\Web\PaymentController;
use App\Http\Controllers\Web\TrainingSessionController;
use App\Http\Middleware\EnsureGoogleConfigured;
use App\Http\Middleware\RedirectToCurrentCheckIn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [CheckInController::class, 'welcome'])->middleware(RedirectToCurrentCheckIn::class)->name('welcome');
Route::view('/adatkezeles', 'adatkezeles')->name('privacy');
Route::view('/reszveteli-feltetelek', 'reszveteli-feltetelek')->name('terms');
Route::get('/edzesre-jottem', [CheckInController::class, 'index'])->name('check-in.index');
Route::post('/edzesre-jottem', [CheckInController::class, 'store'])->name('check-in.store');
Route::post('/edzesre-jottem/visszavonas', [CheckInController::class, 'withdraw'])->name('check-in.withdraw');

Route::get('/approval-pending', function (Request $request) {
    return $request->user()->isApproved()
        ? redirect()->route('welcome')
        : view('auth.pending');
})->middleware(['auth', 'verified'])->name('approval.pending');

Route::middleware(['auth', 'verified', 'approved'])->group(function () {
    Route::get('/sajat-edzeseim', [MyAttendanceController::class, 'index'])->middleware(RedirectToCurrentCheckIn::class)->name('my-attendances.index');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::post('/participants/{participant}/payments', [PaymentController::class, 'store'])->name('participants.payments.store');
        Route::post('/participants/{participant}/payments/{payment}/cancel', [PaymentController::class, 'cancel'])->scopeBindings()->name('participants.payments.cancel');
        Route::post('/training-sessions/{trainingSession}/attendances/{attendance}/settle', [PaymentController::class, 'settle'])->scopeBindings()->name('training-sessions.attendances.settle');
        Route::resource('training-sessions.attendances', AttendanceController::class)
            ->parameters(['training-sessions' => 'trainingSession'])->scoped()->only(['store', 'destroy']);
        Route::post('/training-sessions/{trainingSession}/attendances/{attendance}/restore', [AttendanceController::class, 'restore'])
            ->scopeBindings()->name('training-sessions.attendances.restore');
        Route::post('/training-sessions/{trainingSession}/attendances/{attendance}/withdraw', [AttendanceController::class, 'withdraw'])
            ->scopeBindings()->name('training-sessions.attendances.withdraw');
        Route::resource('training-sessions', TrainingSessionController::class)
            ->parameters(['training-sessions' => 'trainingSession'])
            ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);
        Route::post('/training-sessions/{trainingSession}/complete', [TrainingSessionController::class, 'complete'])->name('training-sessions.complete');
        Route::post('/training-sessions/{trainingSession}/cancel', [TrainingSessionController::class, 'cancel'])->name('training-sessions.cancel');

        Route::resource('participants', ParticipantController::class)->except('update');
        Route::patch('/participants/{participant}', [ParticipantController::class, 'update'])->name('participants.update');
        Route::get('/participants/{participant}/link-user', [LinkParticipantUserController::class, 'create'])->name('participants.link-user.create');
        Route::post('/participants/{participant}/link-user', [LinkParticipantUserController::class, 'store'])->name('participants.link-user.store');
        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::patch('/approvals/{user}', [ApprovalController::class, 'update'])->name('approvals.update');
    });
});

Route::middleware([EnsureGoogleConfigured::class, 'throttle:20,1'])->group(function () {
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->middleware('guest')->name('google.redirect');
    Route::post('/auth/google/register', [GoogleAuthController::class, 'register'])->middleware('guest')->name('google.register');
    Route::post('/auth/google/link', [GoogleAuthController::class, 'link'])->middleware(['auth', 'verified'])->name('google.link');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
});
