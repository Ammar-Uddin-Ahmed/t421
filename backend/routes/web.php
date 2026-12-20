<?php

use App\Http\Controllers\Api\V1\VoiceController as VoiceApi;
use App\Http\Controllers\Dev\DashboardCardsPreviewController;
use App\Http\Controllers\Dev\DemoMediaController;
use App\Http\Controllers\Dev\PhrasePreviewController;
use App\Http\Controllers\Dev\UiKitController;
use App\Http\Controllers\Web\AccountController;
use App\Http\Controllers\Web\AiTutorController;
use App\Http\Controllers\Web\AnalyticsController;
use App\Http\Controllers\Web\AssignmentController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CatalogController;
use App\Http\Controllers\Web\CertificateController;
use App\Http\Controllers\Web\CheckoutController;
use App\Http\Controllers\Web\ChildCourseController;
use App\Http\Controllers\Web\CreditsController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\EngagementController;
use App\Http\Controllers\Web\ExpertController;
use App\Http\Controllers\Web\InstitutionController;
use App\Http\Controllers\Web\KidsController;
use App\Http\Controllers\Web\KidsHandoverController;
use App\Http\Controllers\Web\LeaderboardController;
use App\Http\Controllers\Web\LearnController;
use App\Http\Controllers\Web\LessonPositionController;
use App\Http\Controllers\Web\MissionController;
use App\Http\Controllers\Web\ParentPortalController;
use App\Http\Controllers\Web\ParityController;
use App\Http\Controllers\Web\PasswordResetController;
use App\Http\Controllers\Web\PaymentWebhookController;
use App\Http\Controllers\Web\QuizController;
use App\Http\Controllers\Web\QuranStudyController;
use App\Http\Controllers\Web\RatingController;
use App\Http\Controllers\Web\ReligiousContentController;
use App\Http\Controllers\Web\ReviewController;
use App\Http\Controllers\Web\SandboxPaymentController;
use App\Http\Controllers\Web\ScholarSignUpController;
use App\Http\Controllers\Web\StructureController;
use App\Http\Controllers\Web\StudyController;
use App\Http\Controllers\Web\TeachController;
use App\Http\Controllers\Web\TranscriptController;
use App\Http\Controllers\Web\VerifyEmailController;
use App\Http\Controllers\Web\VoiceController;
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
// F-097: course search, as on the app's Courses screen (F-104: this site's courses only).
Route::get('/courses', [ParityController::class, 'courses'])->middleware('throttle:60,1')->name('courses.index');
Route::get('/courses/{course:slug}', [CatalogController::class, 'course'])->name('courses.show');
Route::get('/credits', CreditsController::class)->name('credits');
// F-074: anyone with the number can check a certificate; the name is shown in full only to its owner.
Route::get('/certificates/{certificate:number}', [CertificateController::class, 'show'])->middleware('throttle:30,1')->name('certificates.show');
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
    // F-094: appointed scholars make their login here; an administrator then registers and verifies them.
    Route::get('/register/scholar', [ScholarSignUpController::class, 'show'])->name('register.scholar');
    Route::post('/register/scholar', [ScholarSignUpController::class, 'store'])->middleware('throttle:10,1');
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

// F-091: a learner's recording, decrypted, through a short-lived signed link (web, apps and the tutor panel).
Route::get('/voice/recordings/{recording}/audio', [VoiceController::class, 'audio'])->middleware(['signed:relative', 'throttle:60,1'])->name('voice.audio');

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
        // Kids hand-over: this browser switches to the child (needs consent; kids_mode and kids_handover).
        Route::post('/children/{child}/kids', [KidsHandoverController::class, 'start'])->middleware(['feature:kids_mode', 'feature:kids_handover', 'throttle:10,1'])->name('children.kids');
        // A parent adds a course for their child and pays at the usual checkout; the seat goes to the child.
        Route::middleware(['feature:kids_mode', 'feature:kids_handover'])->group(function (): void {
            Route::get('/children/{child}/courses', [ChildCourseController::class, 'index'])->name('children.courses');
            Route::post('/children/{child}/courses', [ChildCourseController::class, 'store'])->middleware('throttle:20,1')->name('children.courses.store');
        });
        Route::middleware('feature:quran_reader')->group(function (): void {
            Route::get('/children/{child}/reader', [ParentPortalController::class, 'reader'])->name('children.reader');
            Route::post('/children/{child}/reader', [ParentPortalController::class, 'saveReading'])->middleware('throttle:60,1')->name('children.reader.save');
            // F-021: the parent sees and runs a child profile's memorisation tracker.
            Route::middleware('feature:hifz_tools')->group(function (): void {
                Route::get('/children/{child}/hifz', [QuranStudyController::class, 'childHifz'])->name('children.hifz');
                Route::post('/children/{child}/hifz', [QuranStudyController::class, 'setChildHifz'])->middleware('throttle:60,1')->name('children.hifz.save');
                Route::post('/children/{child}/hifz/attempts', [QuranStudyController::class, 'recordChildHifz'])->middleware('throttle:120,1')->name('children.hifz.record');
            });
        });
        Route::put('/challenge', [EngagementController::class, 'setFamilyChallenge'])->middleware('throttle:20,1')->name('challenge.update');
        Route::post('/missions', [MissionController::class, 'storeForFamily'])->middleware('throttle:20,1')->name('missions.store');   // F-114
    });

    Route::post('/enroll/{cohort}', [CheckoutController::class, 'start'])->name('checkout.start');
    Route::get('/checkout/{order:number}', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/{order:number}/pay', [CheckoutController::class, 'pay'])->name('checkout.pay');

    Route::get('/learn/{enrollment}', [LearnController::class, 'show'])->name('learn.show');
    Route::get('/learn/{enrollment}/lessons/{lesson}', [LearnController::class, 'lesson'])->name('learn.lesson');
    Route::post('/learn/{enrollment}/lessons/{lesson}/complete', [LearnController::class, 'complete'])->name('learn.complete');
    // F-105 lesson player: remembers where the learner stopped in the video.
    Route::post('/learn/{enrollment}/lessons/{lesson}/position', LessonPositionController::class)->middleware('throttle:120,1')->name('learn.position');
    Route::post('/learn/{enrollment}/lessons/{lesson}/phrases/{phrase}/complete', [LearnController::class, 'completePhrase'])->middleware('throttle:120,1')->name('learn.phrase.complete');
    Route::get('/learn/{enrollment}/lessons/{lesson}/quiz', [QuizController::class, 'show'])->name('learn.quiz');
    Route::post('/learn/{enrollment}/lessons/{lesson}/quiz', [QuizController::class, 'attempt'])->middleware('throttle:30,1')->name('learn.quiz.attempt');
    // LMS (F-070 assignments, F-073 exams and transcript)
    Route::post('/learn/{enrollment}/lessons/{lesson}/exam/start', [QuizController::class, 'start'])->middleware('throttle:10,1')->name('learn.exam.start');
    Route::get('/learn/{enrollment}/assignments/{assignment}', [AssignmentController::class, 'show'])->name('learn.assignment');
    Route::post('/learn/{enrollment}/assignments/{assignment}', [AssignmentController::class, 'submit'])->middleware('throttle:20,1')->name('learn.assignment.submit');
    Route::get('/transcript', TranscriptController::class)->name('transcript');
    // Engagement (F-080 badges, F-086 word match)
    Route::get('/badges', [EngagementController::class, 'badges'])->name('badges');
    // Arabic structure (F-033 alphabet, F-034 placement, F-035 CEFR)
    Route::get('/alphabet', [StructureController::class, 'alphabet'])->name('alphabet');
    Route::get('/placement', [StructureController::class, 'placement'])->name('placement');
    Route::post('/placement', [StructureController::class, 'submitPlacement'])->middleware('throttle:10,1')->name('placement.submit');
    // F-040 spaced repetition
    // F-072 institution portal, F-075 OneRoster export
    Route::get('/institution/{institution?}', [InstitutionController::class, 'show'])->name('institution');
    Route::get('/institution/{institution}/oneroster', [InstitutionController::class, 'oneRoster'])->middleware('throttle:10,1')->name('institution.oneroster');
    // F-112 end-of-year progression of an institution's learners
    Route::get('/institution/{institution}/years/{year}', [AnalyticsController::class, 'year'])->name('institution.year');
    Route::post('/institution/{institution}/years/{year}', [AnalyticsController::class, 'decide'])->middleware('throttle:20,1')->name('institution.year.decide');
    // F-115 my progress, F-111 ratings, F-114 missions
    Route::get('/progress', [AnalyticsController::class, 'me'])->name('progress');
    Route::get('/ratings', [RatingController::class, 'index'])->name('ratings');
    Route::post('/ratings', [RatingController::class, 'store'])->middleware('throttle:20,1')->name('ratings.store');
    Route::get('/missions', [MissionController::class, 'index'])->name('missions');
    // F-064 focus areas, F-041 audio-first listening
    Route::get('/focus', [StudyController::class, 'focus'])->name('focus');
    Route::get('/learn/{enrollment}/lessons/{lesson}/listen', [StudyController::class, 'listen'])->name('learn.listen');
    Route::get('/review', [ReviewController::class, 'show'])->name('review');
    Route::post('/review/{item}', [ReviewController::class, 'grade'])->middleware('throttle:120,1')->name('review.grade');
    Route::get('/learn/{enrollment}/lessons/{lesson}/game', [EngagementController::class, 'game'])->name('learn.game');
    Route::post('/learn/{enrollment}/lessons/{lesson}/game', [EngagementController::class, 'playGame'])->middleware('throttle:30,1')->name('learn.game.play');
    Route::get('/leaderboard', LeaderboardController::class)->name('leaderboard');
    // Quran website reader and study tools (F-001 to F-023): behind quran_reader, never on the Lisan Pro site.
    Route::middleware('feature:quran_reader')->prefix('quran')->name('quran.')->group(function (): void {
        Route::get('/', [QuranStudyController::class, 'index'])->name('index');
        Route::get('/surah/{surah}', [QuranStudyController::class, 'read'])->whereNumber('surah')->name('read');
        Route::get('/surah/{surah}/tafsir/{ayah}', [QuranStudyController::class, 'tafsir'])->whereNumber(['surah', 'ayah'])->name('tafsir');
        Route::get('/page/{page}', [QuranStudyController::class, 'page'])->whereNumber('page')->name('page');
        Route::get('/bookmarks', [QuranStudyController::class, 'bookmarks'])->name('bookmarks');
        Route::post('/bookmarks', [QuranStudyController::class, 'saveBookmark'])->middleware('throttle:60,1')->name('bookmarks.save');
        Route::delete('/bookmarks/{surah}/{ayah}', [QuranStudyController::class, 'deleteBookmark'])->whereNumber(['surah', 'ayah'])->name('bookmarks.delete');
        Route::get('/tajweed', [QuranStudyController::class, 'tajweed'])->name('tajweed');
        Route::get('/sources', [QuranStudyController::class, 'sources'])->name('sources');
        Route::middleware('feature:hifz_tools')->group(function (): void {
            Route::get('/hifz', [QuranStudyController::class, 'hifz'])->name('hifz');
            Route::post('/hifz', [QuranStudyController::class, 'setHifz'])->middleware('throttle:60,1')->name('hifz.save');
            Route::get('/hifz/test', [QuranStudyController::class, 'hifzTest'])->name('hifz.test');
            Route::post('/hifz/attempts', [QuranStudyController::class, 'recordHifz'])->middleware('throttle:120,1')->name('hifz.record');
        });
        Route::middleware('feature:qaida')->group(function (): void {
            Route::get('/qaida', [QuranStudyController::class, 'qaida'])->name('qaida');
            Route::get('/makharij', [QuranStudyController::class, 'makharij'])->name('makharij');
        });
        Route::get('/duas', [QuranStudyController::class, 'duas'])->middleware('feature:duas_adhkar')->name('duas');
    });
    // Kids mode (F-117, F-010): child accounts only (checked in the service).
    Route::middleware('feature:kids_mode')->group(function (): void {
        Route::get('/kids', [KidsController::class, 'home'])->name('kids.home');
        Route::get('/kids/read', [KidsController::class, 'read'])->name('kids.read');
        Route::post('/kids/read', [KidsController::class, 'move'])->middleware('throttle:120,1')->name('kids.read.move');
        Route::get('/kids/qaida', [KidsController::class, 'qaida'])->name('kids.qaida');
        Route::post('/kids/qaida', [KidsController::class, 'qaidaMove'])->middleware('throttle:240,1')->name('kids.qaida.move');
        Route::post('/kids/qaida/answer', [KidsController::class, 'qaidaAnswer'])->middleware('throttle:240,1')->name('kids.qaida.answer');
        Route::post('/kids/qaida/sync', [KidsController::class, 'qaidaSync'])->middleware('throttle:60,1')->name('kids.qaida.sync');
        // Kids hand-over: back to the parent with the parent's password.
        Route::middleware('feature:kids_handover')->group(function (): void {
            Route::get('/kids/grown-ups', [KidsHandoverController::class, 'showExit'])->name('kids.grown-ups');
            Route::post('/kids/grown-ups', [KidsHandoverController::class, 'exit'])->middleware('throttle:5,1')->name('kids.grown-ups.exit');
            // Switch child, for the parent after the password (child-only routing's grown-ups gate).
            Route::get('/kids/switch', [KidsHandoverController::class, 'switchChild'])->name('kids.switch');
        });
    });
    // F-110 expert booking: free requests the expert confirms; adults only.
    Route::middleware(['feature:expert_booking', 'adult'])->group(function (): void {
        Route::get('/experts', [ExpertController::class, 'index'])->name('experts.index');
        Route::get('/experts/{expert}', [ExpertController::class, 'show'])->name('experts.show');
        Route::post('/experts/{expert}/book', [ExpertController::class, 'book'])->middleware('throttle:10,1')->name('expert-slots.book');
        Route::post('/expert-bookings/{booking}/cancel', [ExpertController::class, 'cancel'])->name('expert-bookings.cancel');
        Route::get('/expert-bookings/{booking}/join', [ExpertController::class, 'join'])->name('expert-bookings.join');
    });
    Route::get('/live/{liveSession}/join', [LearnController::class, 'join'])->middleware('feature:live_sessions')->name('live.join');
    // F-097: the app's Live tab on the web (gate on, never for a child account).
    Route::get('/live', [ParityController::class, 'live'])->middleware('feature:live_sessions')->name('live.index');
    Route::post('/learn/{enrollment}/message-tutor', [LearnController::class, 'messageTutor'])->middleware('child:chat_for_minors')->name('learn.message-tutor');

    Route::get('/teach', [TeachController::class, 'index'])->name('teach.index');
    Route::get('/teach/cohorts/{cohort}', [TeachController::class, 'cohort'])->name('teach.cohort');
    Route::post('/teach/cohorts/{cohort}/missions', [MissionController::class, 'storeForCohort'])->middleware('throttle:20,1')->name('teach.missions.store');

    Route::get('/chat/{conversation?}', ChatRoom::class)->middleware('child:chat_for_minors')->name('chat');

    // Religious content and questions for a scholar (board tooling). Off until the board exists and approves.
    Route::middleware('feature:religious_content')->group(function (): void {
        Route::get('/content', [ReligiousContentController::class, 'index'])->name('content.index');
        Route::get('/content/{item}', [ReligiousContentController::class, 'show'])->whereNumber('item')->name('content.show');
        Route::post('/content/{item}/report', [ReligiousContentController::class, 'report'])->whereNumber('item')->middleware('throttle:10,1')->name('content.report');
    });
    Route::middleware(['feature:scholar_questions', 'adult'])->group(function (): void {
        Route::get('/ask-a-scholar', [ReligiousContentController::class, 'questions'])->name('scholar-questions.index');
        Route::post('/ask-a-scholar', [ReligiousContentController::class, 'ask'])->middleware('throttle:5,1')->name('scholar-questions.ask');
    });
    // AI tutor (F-060, F-037) with moderation (F-093). Child accounts are always refused (`adult`, a hard rule).
    Route::middleware(['feature:ai_tutor', 'adult'])->prefix('ai-tutor')->name('ai-tutor.')->group(function (): void {
        Route::get('/', [AiTutorController::class, 'index'])->name('index');
        Route::post('/', [AiTutorController::class, 'store'])->middleware('throttle:20,1')->name('store');
        Route::get('/{conversation}', [AiTutorController::class, 'show'])->name('show');
        Route::post('/{conversation}/messages', [AiTutorController::class, 'send'])->middleware('throttle:ai')->name('send');
        Route::delete('/{conversation}', [AiTutorController::class, 'destroy'])->name('destroy');
        Route::post('/messages/{message}/report', [AiTutorController::class, 'report'])->middleware('throttle:10,1')->name('report');
    });

    // Speech and voice (F-016, F-017, F-020, F-022, F-036, F-065, F-116); the JSON actions are the API's, on the session.
    Route::post('/voice/consent', [VoiceController::class, 'consent'])->middleware('throttle:20,1')->name('voice.consent');
    Route::middleware('feature:voice_scoring')->group(function (): void {
        Route::get('/recite', [VoiceController::class, 'recite'])->name('voice.recite');
        Route::get('/pronounce', [VoiceController::class, 'pronounce'])->name('voice.pronounce');
        Route::delete('/voice/recordings/{recording}', [VoiceController::class, 'destroy'])->name('voice.destroy');
        Route::get('/voice/ayat', [VoiceApi::class, 'ayat'])->name('web.voice.ayat');
        Route::post('/voice/recordings', [VoiceApi::class, 'store'])->middleware('throttle:30,1')->name('web.voice.store');
        Route::post('/voice/recordings/{recording}/check', [VoiceApi::class, 'check'])->middleware('throttle:30,1')->name('web.voice.check');
        Route::post('/voice/recordings/{recording}/submit', [VoiceApi::class, 'submit'])->middleware('throttle:20,1')->name('web.voice.submit');
    });
    Route::middleware('feature:voice_commands')->group(function (): void {
        Route::post('/voice/search', [VoiceApi::class, 'search'])->middleware('throttle:20,1')->name('web.voice.search');
        Route::post('/voice/command', [VoiceApi::class, 'command'])->middleware('throttle:30,1')->name('web.voice.command');
    });

    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::post('/account/sign-out-everywhere', [AccountController::class, 'signOutEverywhere'])->middleware('throttle:5,1')->name('account.sign-out-everywhere');
    Route::get('/invoices/{invoice:number}', [AccountController::class, 'invoice'])->name('invoices.download');
});
