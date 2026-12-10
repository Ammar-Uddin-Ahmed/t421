<?php

use App\Http\Controllers\Api\V1\AppProfileController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\ChatController;
use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\ChildController;
use App\Http\Controllers\Api\V1\ConsentController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\DialectController;
use App\Http\Controllers\Api\V1\FeatureController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\LearningController;
use App\Http\Controllers\Api\V1\LessonPlayerController;
use App\Http\Controllers\Api\V1\LiveSessionController;
use App\Http\Controllers\Api\V1\PasswordResetController;
use App\Http\Controllers\Api\V1\PhraseController;
use App\Http\Controllers\Api\V1\ProgressController;
use App\Http\Controllers\Api\V1\QuizController;
use App\Http\Controllers\Api\V1\QuranController;
use App\Http\Controllers\Api\V1\ReaderController;
use App\Http\Controllers\Api\V1\ReligiousContentController;
use App\Http\Controllers\Api\V1\ScholarshipController;
use App\Http\Controllers\Api\V1\TeacherRatingController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Auth
    Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('auth.register');
    Route::get('app-profile', AppProfileController::class)->name('app-profile');
    Route::get('features', FeatureController::class)->middleware('throttle:60,1')->name('features');
    Route::post('auth/register-parent', [AuthController::class, 'registerParent'])->middleware(['feature:parent_registration', 'throttle:10,1'])->name('auth.register-parent');
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('auth.login');
    Route::post('auth/forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:5,1')->name('auth.password.forgot');
    Route::post('auth/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('auth.password.reset');

    // Public catalog
    Route::get('tracks', [CatalogController::class, 'tracks'])->name('tracks.index');
    Route::get('courses', [CatalogController::class, 'courses'])->name('courses.index');
    Route::get('courses/{course:slug}', [CatalogController::class, 'course'])->name('courses.show');
    Route::get('dialects', [DialectController::class, 'index'])->name('dialects.index');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        // F-100: signed-in devices
        Route::get('me/devices', [DeviceController::class, 'index'])->name('devices.index');
        Route::delete('me/devices/{device}', [DeviceController::class, 'destroy'])->whereNumber('device')->name('devices.destroy');
        Route::post('auth/logout-everywhere', [DeviceController::class, 'destroyAll'])->name('auth.logout-everywhere');
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::patch('me', [AuthController::class, 'update'])->name('me.update');
        Route::patch('me/settings', [AuthController::class, 'settings'])->name('me.settings');

        // Guardian-child profiles (parents only; authorised by ChildProfilePolicy)
        // Creating a child profile is part of parent sign-up and follows the same gate (G-2).
        Route::post('children', [ChildController::class, 'store'])->middleware('feature:parent_registration')->name('children.store');
        Route::apiResource('children', ChildController::class)->parameters(['children' => 'child'])->except('store');

        Route::get('children/{child}/consent', [ConsentController::class, 'show'])->name('children.consent.show');
        Route::post('children/{child}/consent', [ConsentController::class, 'store'])->name('children.consent.store');
        Route::delete('children/{child}/consent', [ConsentController::class, 'destroy'])->name('children.consent.destroy');
        Route::post('auth/email/resend', [AuthController::class, 'resendVerification'])->middleware('throttle:3,1')->name('auth.email.resend');

        // Orders & payments (Alinma Pay hosted checkout)
        Route::get('orders', [CheckoutController::class, 'index'])->name('orders.index');
        Route::post('orders', [CheckoutController::class, 'store'])->name('orders.store');
        Route::get('orders/{order:number}', [CheckoutController::class, 'show'])->name('orders.show');
        Route::post('orders/{order:number}/checkout', [CheckoutController::class, 'checkout'])->name('orders.checkout');
        Route::get('payments/{payment}', [CheckoutController::class, 'payment'])->name('payments.show');

        // Learning
        Route::get('enrollments', [LearningController::class, 'index'])->name('enrollments.index');
        Route::get('enrollments/{enrollment}', [LearningController::class, 'show'])->name('enrollments.show');
        Route::get('enrollments/{enrollment}/path', [LearningController::class, 'path'])->name('enrollments.path');
        Route::post('enrollments/{enrollment}/lessons/{lesson}/complete', [LearningController::class, 'completeLesson'])->name('lessons.complete');
        // Teacher ratings (F-062): adults only, stars only
        Route::post('tutors/{tutor}/rating', [TeacherRatingController::class, 'store'])->middleware('throttle:20,1')->name('tutors.rate');
        // Lesson player (F-105)
        Route::get('enrollments/{enrollment}/lessons/{lesson}/player', [LessonPlayerController::class, 'show'])->name('lessons.player');
        Route::put('enrollments/{enrollment}/lessons/{lesson}/position', [LessonPlayerController::class, 'position'])->middleware('throttle:60,1')->name('lessons.position');

        // Quizzes, points and leaderboard
        Route::get('lessons/{lesson}/quiz', [QuizController::class, 'show'])->name('quizzes.show');
        Route::post('lessons/{lesson}/quiz/attempts', [QuizController::class, 'attempt'])->middleware('throttle:30,1')->name('quizzes.attempt');
        // Speaking phrases (published, reviewed content only)
        Route::get('lessons/{lesson}/phrases', [PhraseController::class, 'index'])->name('phrases.index');
        Route::get('phrases/{phrase}/variants/{dialect:code}', [PhraseController::class, 'variant'])->withoutScopedBindings()->name('phrases.variant');
        Route::post('phrases/{phrase}/complete', [PhraseController::class, 'complete'])->name('phrases.complete');
        // Quran text (Tanzil Project, read-only)
        Route::middleware('feature:quran_reader')->group(function () {
            Route::get('quran/surahs', [QuranController::class, 'surahs'])->name('quran.surahs');
            Route::get('quran/ayat', [QuranController::class, 'ayat'])->name('quran.ayat');
            Route::get('children/{child}/reader/position', [ReaderController::class, 'position'])->name('children.reader.position');
            Route::put('children/{child}/reader/position', [ReaderController::class, 'savePosition'])->name('children.reader.save');
        });
        Route::get('children/{child}/progress', [ReaderController::class, 'progress'])->name('children.progress');
        Route::get('me/progress', [ProgressController::class, 'show'])->name('progress.show');
        Route::get('leaderboard', [ProgressController::class, 'leaderboard'])->name('leaderboard.index');

        // Live sessions
        // Live sessions: off until a provider is chosen and its DPA reviewed (G-1); children refused in the controller.
        Route::middleware('feature:live_sessions')->group(function (): void {
            Route::get('live-sessions', [LiveSessionController::class, 'index'])->name('live-sessions.index');
            Route::post('live-sessions/{liveSession}/join', [LiveSessionController::class, 'join'])->name('live-sessions.join');
        });

        // Chat: closed to child accounts until moderation is staffed and the owner opens chat_for_minors (F-101).
        Route::middleware('child:chat_for_minors')->group(function (): void {
            Route::get('conversations', [ChatController::class, 'index'])->name('conversations.index');
            Route::post('conversations/direct', [ChatController::class, 'direct'])->name('conversations.direct');
            Route::get('conversations/{conversation}/messages', [ChatController::class, 'messages'])->name('conversations.messages');
            Route::post('conversations/{conversation}/messages', [ChatController::class, 'send'])->middleware('throttle:60,1')->name('conversations.send');
            Route::post('conversations/{conversation}/read', [ChatController::class, 'read'])->name('conversations.read');
            Route::post('messages/{message}/report', [ChatController::class, 'report'])->middleware('throttle:20,1')->name('messages.report');
            Route::get('me/blocks', [ChatController::class, 'blocks'])->name('blocks.index');
            Route::post('users/{user}/block', [ChatController::class, 'block'])->middleware('throttle:20,1')->name('users.block');
            Route::delete('users/{user}/block', [ChatController::class, 'unblock'])->name('users.unblock');
        });

        // Religious content and questions for a scholar (board tooling). Off until the board exists and approves.
        Route::middleware('feature:religious_content')->group(function (): void {
            Route::get('content/{item}', [ReligiousContentController::class, 'show'])->name('content.show');
            Route::post('content/{item}/report', [ReligiousContentController::class, 'report'])->middleware('throttle:10,1')->name('content.report');
        });
        Route::middleware(['feature:scholar_questions', 'adult'])->group(function (): void {
            Route::get('scholar-questions', [ReligiousContentController::class, 'questions'])->name('scholar-questions.index');
            Route::post('scholar-questions', [ReligiousContentController::class, 'ask'])->middleware('throttle:5,1')->name('scholar-questions.ask');
        });

        // F-098 scholarships: adults only, off until the owner approves the criteria.
        Route::middleware(['feature:scholarships', 'adult'])->group(function (): void {
            Route::get('scholarships', [ScholarshipController::class, 'index'])->name('scholarships.index');
            Route::post('courses/{course:slug}/scholarships', [ScholarshipController::class, 'store'])->middleware('throttle:5,1')->name('scholarships.store');
            Route::post('scholarships/{scholarship}/withdraw', [ScholarshipController::class, 'withdraw'])->name('scholarships.withdraw');
        });

        // Invoices
        Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{invoice:number}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
    });
});
