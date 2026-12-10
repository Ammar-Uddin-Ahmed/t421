<?php

use App\Http\Controllers\Dev\DashboardCardsPreviewController;
use App\Http\Controllers\Dev\DemoMediaController;
use App\Http\Controllers\Dev\PhrasePreviewController;
use App\Http\Controllers\Dev\UiKitController;
use App\Http\Controllers\Web\AccountController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CatalogController;
use App\Http\Controllers\Web\CheckoutController;
use App\Http\Controllers\Web\CreditsController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\LeaderboardController;
use App\Http\Controllers\Web\LearnController;
use App\Http\Controllers\Web\LessonPlayerController;
use App\Http\Controllers\Web\ParentPortalController;
use App\Http\Controllers\Web\PasswordResetController;
use App\Http\Controllers\Web\PaymentWebhookController;
use App\Http\Controllers\Web\QuizController;
use App\Http\Controllers\Web\ReligiousContentController;
use App\Http\Controllers\Web\ScholarshipController;
use App\Http\Controllers\Web\SandboxPaymentController;
use App\Http\Controllers\Web\TeachController;
use App\Http\Controllers\Web\TeacherRatingController;
use App\Http\Controllers\Web\VerifyEmailController;
use App\Livewire\ChatRoom;
use Illuminate\Support\Facades\Route;

// Design v2 component showcase: local development only.
if (app()->environment('local')) {
    Route::get('/dev/ui-kit', UiKitController::class)->name('dev.ui-kit');
    Route::get('/dev/phrases', PhrasePreviewController::class)->name('dev.phrases');
    Route::get('/dev/dashboard-cards', DashboardCardsPreviewController::class)->name('dev.dashboard-cards');
}

// DEMO lesson videos (lisan:seed-lesson-demo), with Range support for seeking. Never in production.
if (! app()->environment('production')) {
    Route::get('/demo-media/{file}', DemoMediaController::class)->where('file', '[a-z0-9-]+\.mp4')->name('dev.demo-media');
}

// Public site & catalog
Route::get('/', [CatalogController::class, 'home'])->name('home');
Route::get('/tracks/{track:slug}', [CatalogController::class, 'track'])->name('tracks.show');
Route::get('/courses/{course:slug}', [CatalogController::class, 'course'])->name('courses.show');
Route::get('/credits', CreditsController::class)->name('credits');
Route::view('/accessibility', 'accessibility')->name('accessibility');
Route::view('/third-parties', 'third-parties', ['services' => config('third_parties.services')])->name('third-parties');
Route::get('/lang/{locale}', [AccountController::class, 'locale'])->whereIn('locale', ['en', 'ar', 'ur'])->name('locale');

// Auth
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    // Parent sign-up stays off until counsel chooses the verification method (G-2).
    Route::middleware('feature:parent_registration')->group(function (): void {
        Route::get('/register/parent', [AuthController::class, 'showRegisterParent'])->name('register.parent');
        Route::post('/register/parent', [AuthController::class, 'registerParent'])->middleware('throttle:10,1');
    });
    // Password reset (learners and parents). Same answer for every email; links are single use and expire.
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::get('/register/ask-a-parent', [AuthController::class, 'askAParent'])->name('register.ask-a-parent');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
});
Route::get('/email/verify/{id}/{hash}', VerifyEmailController::class)->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Payment provider callbacks (no session / CSRF)
Route::post('/webhooks/payments/{gateway}', PaymentWebhookController::class)
    ->whereIn('gateway', ['alinma', 'sandbox'])
    ->name('webhooks.payments');

// Simulated Alinma Pay hosted page (sandbox gateway only)
Route::get('/sandbox/pay/{payment}', [SandboxPaymentController::class, 'show'])->middleware('signed')->name('payments.sandbox.show');
Route::post('/sandbox/pay/{payment}', [SandboxPaymentController::class, 'process'])->middleware('signed')->name('payments.sandbox.process');

// Time-limited signed invoice link (used by the mobile app to open PDFs without a bearer header)
Route::get('/invoices/{invoice:number}/signed', [AccountController::class, 'signedInvoice'])->middleware('signed')->name('invoices.signed');

// Customer return from the hosted payment page (works for web and mobile deep links)
Route::get('/checkout/{order:number}/return', [CheckoutController::class, 'return'])->name('checkout.return');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::middleware('role:parent')->prefix('parent')->name('parent.')->group(function (): void {
        Route::get('/', [ParentPortalController::class, 'index'])->name('home');
        Route::post('/verification/resend', [ParentPortalController::class, 'resendVerification'])->middleware('throttle:3,1')->name('verification.resend');
        Route::post('/children', [ParentPortalController::class, 'store'])->middleware('feature:parent_registration')->name('children.store');
        Route::get('/children/{child}', [ParentPortalController::class, 'show'])->name('children.show');
        Route::delete('/children/{child}', [ParentPortalController::class, 'destroy'])->name('children.destroy');
        Route::post('/children/{child}/consent', [ParentPortalController::class, 'giveConsent'])->name('children.consent.give');
        Route::delete('/children/{child}/consent', [ParentPortalController::class, 'withdrawConsent'])->name('children.consent.withdraw');
    });

    Route::post('/enroll/{cohort}', [CheckoutController::class, 'start'])->name('checkout.start');
    Route::get('/checkout/{order:number}', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/{order:number}/pay', [CheckoutController::class, 'pay'])->name('checkout.pay');

    Route::get('/learn/{enrollment}', [LearnController::class, 'show'])->name('learn.show');
    Route::get('/learn/{enrollment}/lessons/{lesson}', [LearnController::class, 'lesson'])->name('learn.lesson');
    Route::post('/learn/{enrollment}/lessons/{lesson}/complete', [LearnController::class, 'complete'])->name('learn.complete');
    Route::post('/teachers/{tutor}/rating', [TeacherRatingController::class, 'store'])->middleware('throttle:20,1')->name('teachers.rate');
    Route::get('/learn/{enrollment}/lessons/{lesson}/captions/{locale}.vtt', [LessonPlayerController::class, 'caption'])->whereIn('locale', ['en', 'ar'])->name('learn.captions');
    Route::put('/learn/{enrollment}/lessons/{lesson}/position', [LessonPlayerController::class, 'position'])->middleware('throttle:60,1')->name('learn.position');
    Route::post('/learn/{enrollment}/lessons/{lesson}/phrases/{phrase}/complete', [LearnController::class, 'completePhrase'])->middleware('throttle:120,1')->name('learn.phrase.complete');
    Route::get('/learn/{enrollment}/lessons/{lesson}/quiz', [QuizController::class, 'show'])->name('learn.quiz');
    Route::post('/learn/{enrollment}/lessons/{lesson}/quiz', [QuizController::class, 'attempt'])->middleware('throttle:30,1')->name('learn.quiz.attempt');
    Route::get('/leaderboard', LeaderboardController::class)->name('leaderboard');
    Route::get('/live/{liveSession}/join', [LearnController::class, 'join'])->middleware('feature:live_sessions')->name('live.join');
    Route::post('/learn/{enrollment}/message-tutor', [LearnController::class, 'messageTutor'])->middleware('child:chat_for_minors')->name('learn.message-tutor');

    Route::get('/teach', [TeachController::class, 'index'])->name('teach.index');
    Route::get('/teach/cohorts/{cohort}', [TeachController::class, 'cohort'])->name('teach.cohort');

    Route::get('/chat/{conversation?}', ChatRoom::class)->middleware('child:chat_for_minors')->name('chat');

    // Religious content and questions for a scholar (board tooling). Off until the board exists and approves.
    Route::middleware('feature:religious_content')->group(function (): void {
        Route::get('/content/{item}', [ReligiousContentController::class, 'show'])->name('content.show');
        Route::post('/content/{item}/report', [ReligiousContentController::class, 'report'])->middleware('throttle:10,1')->name('content.report');
    });
    Route::middleware(['feature:scholar_questions', 'adult'])->group(function (): void {
        Route::get('/ask-a-scholar', [ReligiousContentController::class, 'questions'])->name('scholar-questions.index');
        Route::post('/ask-a-scholar', [ReligiousContentController::class, 'ask'])->middleware('throttle:5,1')->name('scholar-questions.ask');
    });

    // F-098 scholarships: adults only, off until the owner approves the criteria.
    Route::middleware(['feature:scholarships', 'adult'])->group(function (): void {
        Route::get('/courses/{course:slug}/scholarship', [ScholarshipController::class, 'show'])->name('scholarships.show');
        Route::post('/courses/{course:slug}/scholarship', [ScholarshipController::class, 'store'])->middleware('throttle:5,1')->name('scholarships.store');
        Route::post('/scholarships/{scholarship}/withdraw', [ScholarshipController::class, 'withdraw'])->name('scholarships.withdraw');
    });

    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::post('/account/sign-out-everywhere', [AccountController::class, 'signOutEverywhere'])->middleware('throttle:5,1')->name('account.sign-out-everywhere');
    Route::get('/invoices/{invoice:number}', [AccountController::class, 'invoice'])->name('invoices.download');
});
