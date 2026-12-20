<?php

use App\Http\Controllers\Api\V1\AiTutorController;
use App\Http\Controllers\Api\V1\AnalyticsController;
use App\Http\Controllers\Api\V1\AppProfileController;
use App\Http\Controllers\Api\V1\AssignmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\ChatController;
use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\ChildController;
use App\Http\Controllers\Api\V1\ChildCourseController;
use App\Http\Controllers\Api\V1\ConsentController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\DialectController;
use App\Http\Controllers\Api\V1\EngagementController;
use App\Http\Controllers\Api\V1\ExpertBookingController;
use App\Http\Controllers\Api\V1\FeatureController;
use App\Http\Controllers\Api\V1\FocusController;
use App\Http\Controllers\Api\V1\HifzController;
use App\Http\Controllers\Api\V1\InstitutionController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\KidsController;
use App\Http\Controllers\Api\V1\KidsHandoverController;
use App\Http\Controllers\Api\V1\LearningController;
use App\Http\Controllers\Api\V1\LessonPlayerController;
use App\Http\Controllers\Api\V1\LiveSessionController;
use App\Http\Controllers\Api\V1\MissionController;
use App\Http\Controllers\Api\V1\OfflinePackController;
use App\Http\Controllers\Api\V1\PasswordResetController;
use App\Http\Controllers\Api\V1\PhraseController;
use App\Http\Controllers\Api\V1\ProgressController;
use App\Http\Controllers\Api\V1\QuizController;
use App\Http\Controllers\Api\V1\QuranController;
use App\Http\Controllers\Api\V1\QuranLearningController;
use App\Http\Controllers\Api\V1\QuranStudyController;
use App\Http\Controllers\Api\V1\RatingController;
use App\Http\Controllers\Api\V1\ReaderController;
use App\Http\Controllers\Api\V1\ReligiousContentController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\StructureController;
use App\Http\Controllers\Api\V1\TranscriptController;
use App\Http\Controllers\Api\V1\VerseOfTheDayController;
use App\Http\Controllers\Api\V1\VoiceController;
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
        // F-105 lesson player: chapters, captions, transcript, playlist and resume.
        Route::get('enrollments/{enrollment}/lessons/{lesson}/player', [LessonPlayerController::class, 'show'])->name('lessons.player');
        Route::put('enrollments/{enrollment}/lessons/{lesson}/position', [LessonPlayerController::class, 'savePosition'])->middleware('throttle:120,1')->name('lessons.position');

        // Quizzes, points and leaderboard
        Route::get('lessons/{lesson}/quiz', [QuizController::class, 'show'])->name('quizzes.show');
        Route::post('lessons/{lesson}/quiz/attempts', [QuizController::class, 'attempt'])->middleware('throttle:30,1')->name('quizzes.attempt');
        // LMS (F-070 assignments, F-073 exams and transcript)
        Route::post('lessons/{lesson}/quiz/start', [QuizController::class, 'start'])->middleware('throttle:10,1')->name('quizzes.start');
        Route::get('enrollments/{enrollment}/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
        Route::post('assignments/{assignment}/submission', [AssignmentController::class, 'submit'])->middleware('throttle:20,1')->name('assignments.submit');
        Route::get('me/transcript', TranscriptController::class)->name('transcript');
        // Engagement (F-080 badges, F-082 family challenge, F-083 class competitions, F-086 word match)
        Route::get('me/badges', [EngagementController::class, 'badges'])->name('badges.index');
        // Arabic structure (F-033 alphabet, F-034 placement, F-035 CEFR)
        Route::get('alphabet', [StructureController::class, 'alphabet'])->name('alphabet');
        Route::get('placement', [StructureController::class, 'placement'])->name('placement.show');
        Route::post('placement', [StructureController::class, 'submitPlacement'])->middleware('throttle:10,1')->name('placement.submit');
        // F-040 spaced repetition
        Route::get('me/focus', FocusController::class)->name('focus.index');      // F-064
        Route::get('me/institutions', InstitutionController::class)->name('institutions.index');  // F-072
        // F-111 ratings, F-114 missions, F-115 analytics (F-071 parent, F-112 institution structure)
        Route::get('me/ratings/pending', [RatingController::class, 'pending'])->name('ratings.pending');
        Route::post('ratings', [RatingController::class, 'store'])->middleware('throttle:20,1')->name('ratings.store');
        Route::get('me/teaching/ratings', [RatingController::class, 'mine'])->name('ratings.mine');
        Route::get('me/missions', MissionController::class)->name('missions.index');
        Route::get('me/analytics', [AnalyticsController::class, 'me'])->name('analytics.me');
        Route::get('children/{child}/analytics', [AnalyticsController::class, 'child'])->name('analytics.child');
        Route::get('cohorts/{cohort}/analytics', [AnalyticsController::class, 'cohort'])->name('analytics.cohort');
        Route::get('institutions/{institution}/analytics', [AnalyticsController::class, 'institution'])->name('analytics.institution');
        Route::get('me/reviews', [ReviewController::class, 'index'])->name('reviews.index');
        Route::post('reviews/{item}', [ReviewController::class, 'grade'])->middleware('throttle:120,1')->name('reviews.grade');
        Route::get('me/competitions', [EngagementController::class, 'competitions'])->name('competitions.index');
        Route::get('family/challenge', [EngagementController::class, 'familyChallenge'])->name('family-challenge.show');
        Route::put('family/challenge', [EngagementController::class, 'setFamilyChallenge'])->middleware('throttle:20,1')->name('family-challenge.update');
        Route::get('lessons/{lesson}/game', [EngagementController::class, 'game'])->name('games.show');
        Route::post('lessons/{lesson}/game', [EngagementController::class, 'playGame'])->middleware('throttle:30,1')->name('games.play');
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
            // Quran app study (F-001 to F-012): empty until a board-approved, licensed source is imported.
            Route::get('quran/sources', [QuranStudyController::class, 'sources'])->name('quran.sources');
            Route::get('quran/editions', [QuranStudyController::class, 'editions'])->name('quran.editions');
            Route::get('quran/riwayat', [QuranStudyController::class, 'riwayat'])->name('quran.riwayat');
            Route::get('quran/verses', [QuranStudyController::class, 'verses'])->name('quran.verses');
            Route::get('quran/tafsir', [QuranStudyController::class, 'tafsir'])->name('quran.tafsir');
            Route::get('quran/recitation', [QuranStudyController::class, 'recitation'])->name('quran.recitation');
            Route::get('quran/pages/{page}', [QuranStudyController::class, 'page'])->whereNumber('page')->name('quran.page');
            Route::get('quran/kids-explanations', [QuranStudyController::class, 'kidsExplanations'])->name('quran.kids-explanations');
            Route::get('quran/tajweed', [QuranStudyController::class, 'tajweed'])->name('quran.tajweed');
            Route::get('me/quran/bookmarks', [QuranStudyController::class, 'bookmarks'])->name('quran.bookmarks.index');
            Route::put('quran/bookmarks', [QuranStudyController::class, 'saveBookmark'])->middleware('throttle:60,1')->name('quran.bookmarks.save');
            Route::delete('quran/bookmarks/{surah}/{ayah}', [QuranStudyController::class, 'deleteBookmark'])->whereNumber(['surah', 'ayah'])->name('quran.bookmarks.delete');
            // F-013, F-014, F-015 and F-023, each behind its own flag as well.
            Route::get('quran/qaida', [QuranLearningController::class, 'qaida'])->middleware('feature:qaida')->name('quran.qaida');
            Route::get('quran/makharij', [QuranLearningController::class, 'makharij'])->middleware('feature:qaida')->name('quran.makharij');
            Route::get('quran/adhkar', [QuranLearningController::class, 'adhkar'])->middleware('feature:duas_adhkar')->name('quran.adhkar');
            // F-019, F-021 memorisation: the learner's own, or a child profile's run by the guardian.
            Route::middleware('feature:hifz_tools')->group(function (): void {
                Route::get('me/hifz', [HifzController::class, 'show'])->name('hifz.show');
                Route::put('me/hifz/surahs/{surah}', [HifzController::class, 'setSurah'])->whereNumber('surah')->middleware('throttle:60,1')->name('hifz.surah');
                Route::get('me/hifz/test', [HifzController::class, 'test'])->name('hifz.test');
                Route::post('me/hifz/attempts', [HifzController::class, 'record'])->middleware('throttle:120,1')->name('hifz.record');
                Route::get('children/{child}/hifz', [HifzController::class, 'showChild'])->name('children.hifz.show');
                Route::put('children/{child}/hifz/surahs/{surah}', [HifzController::class, 'setChildSurah'])->whereNumber('surah')->middleware('throttle:60,1')->name('children.hifz.surah');
                Route::get('children/{child}/hifz/test', [HifzController::class, 'testChild'])->name('children.hifz.test');
                Route::post('children/{child}/hifz/attempts', [HifzController::class, 'recordChild'])->middleware('throttle:120,1')->name('children.hifz.record');
            });
        });
        Route::get('children/{child}/progress', [ReaderController::class, 'progress'])->name('children.progress');
        Route::get('me/progress', [ProgressController::class, 'show'])->name('progress.show');
        // Expert booking (F-110): free requests that the expert confirms; adults only.
        Route::middleware(['feature:expert_booking', 'adult'])->group(function (): void {
            Route::get('experts', [ExpertBookingController::class, 'experts'])->name('experts.index');
            Route::get('experts/{expert}/slots', [ExpertBookingController::class, 'slots'])->name('experts.slots');
            Route::post('expert-slots/{slot}/book', [ExpertBookingController::class, 'book'])->middleware('throttle:10,1')->name('expert-slots.book');
            Route::get('me/expert-bookings', [ExpertBookingController::class, 'mine'])->name('expert-bookings.index');
            Route::post('expert-bookings/{booking}/cancel', [ExpertBookingController::class, 'cancel'])->name('expert-bookings.cancel');
            Route::post('expert-bookings/{booking}/join', [ExpertBookingController::class, 'join'])->name('expert-bookings.join');
        });
        // Kids mode (F-117, F-010): child accounts only (checked in the service).
        Route::middleware('feature:kids_mode')->group(function (): void {
            Route::get('kids/home', [KidsController::class, 'home'])->name('kids.home');
            Route::get('kids/reader', [KidsController::class, 'ayah'])->name('kids.reader');
            Route::put('kids/reader', [KidsController::class, 'savePosition'])->middleware('throttle:120,1')->name('kids.reader.save');
            Route::get('kids/qaida', [KidsController::class, 'qaida'])->name('kids.qaida');
            Route::put('kids/qaida', [KidsController::class, 'qaidaMove'])->middleware('throttle:240,1')->name('kids.qaida.save');
            Route::post('kids/qaida/answer', [KidsController::class, 'qaidaAnswer'])->middleware('throttle:240,1')->name('kids.qaida.answer');
            Route::post('kids/qaida/sync', [KidsController::class, 'qaidaSync'])->middleware('throttle:60,1')->name('kids.qaida.sync');
            // Kids hand-over: the parent's device switches to the child and back (parent's password).
            Route::middleware('feature:kids_handover')->group(function (): void {
                Route::post('children/{child}/kids-session', [KidsHandoverController::class, 'start'])->middleware('throttle:10,1')->name('children.kids-session');
                Route::post('kids/exit', [KidsHandoverController::class, 'exit'])->middleware('throttle:5,1')->name('kids.exit');
                // A parent adds a course for their child (paid with POST orders and child_id).
                Route::get('children/{child}/courses', [ChildCourseController::class, 'index'])->name('children.courses');
            });
        });
        // Offline packs (F-096): course packs for the phone and the sync of progress made offline.
        Route::middleware('feature:offline_packs')->group(function (): void {
            Route::get('offline/packs', [OfflinePackController::class, 'index'])->name('offline.packs.index');
            Route::get('offline/packs/{enrollment}', [OfflinePackController::class, 'show'])->middleware('throttle:30,1')->name('offline.packs.show');
            Route::post('offline/sync', [OfflinePackController::class, 'sync'])->middleware('throttle:30,1')->name('offline.sync');
        });
        Route::get('verse-of-the-day', VerseOfTheDayController::class)->middleware('feature:verse_of_the_day')->name('verse-of-the-day');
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
            Route::get('content', [ReligiousContentController::class, 'index'])->name('content.index');
            Route::get('content/{item}', [ReligiousContentController::class, 'show'])->whereNumber('item')->name('content.show');
            Route::post('content/{item}/report', [ReligiousContentController::class, 'report'])->whereNumber('item')->middleware('throttle:10,1')->name('content.report');
        });
        Route::middleware(['feature:scholar_questions', 'adult'])->group(function (): void {
            Route::get('scholar-questions', [ReligiousContentController::class, 'questions'])->name('scholar-questions.index');
            Route::post('scholar-questions', [ReligiousContentController::class, 'ask'])->middleware('throttle:5,1')->name('scholar-questions.ask');
        });

        // AI tutor (F-060, F-037) with moderation (F-093). Child accounts are always refused (`adult`, a hard rule).
        Route::middleware(['feature:ai_tutor', 'adult'])->prefix('ai')->name('ai.')->group(function (): void {
            Route::get('options', [AiTutorController::class, 'options'])->name('options');
            Route::get('conversations', [AiTutorController::class, 'index'])->name('conversations.index');
            Route::post('conversations', [AiTutorController::class, 'store'])->middleware('throttle:20,1')->name('conversations.store');
            Route::get('conversations/{conversation}', [AiTutorController::class, 'show'])->name('conversations.show');
            Route::post('conversations/{conversation}/messages', [AiTutorController::class, 'send'])->middleware('throttle:ai')->name('conversations.send');
            Route::post('conversations/{conversation}/voice', [AiTutorController::class, 'voice'])->middleware('throttle:ai')->name('conversations.voice');
            Route::delete('conversations/{conversation}', [AiTutorController::class, 'destroy'])->name('conversations.destroy');
            Route::post('messages/{message}/report', [AiTutorController::class, 'report'])->middleware('throttle:10,1')->name('messages.report');
        });

        // Speech and voice (F-016, F-017, F-022, F-036, F-065, F-116). F-091 rules are in App\Services\Speech\VoicePolicy.
        Route::get('voice/status', [VoiceController::class, 'status'])->name('voice.status');
        Route::post('voice/consent', [VoiceController::class, 'consent'])->middleware('throttle:20,1')->name('voice.consent');
        Route::middleware('feature:voice_scoring')->group(function (): void {
            Route::get('voice/ayat', [VoiceController::class, 'ayat'])->name('voice.ayat');
            Route::get('voice/phrases', [VoiceController::class, 'phrases'])->name('voice.phrases');
            Route::get('voice/recordings', [VoiceController::class, 'index'])->name('voice.recordings.index');
            Route::post('voice/recordings', [VoiceController::class, 'store'])->middleware('throttle:30,1')->name('voice.recordings.store');
            Route::get('voice/recordings/{recording}', [VoiceController::class, 'show'])->name('voice.recordings.show');
            Route::post('voice/recordings/{recording}/check', [VoiceController::class, 'check'])->middleware('throttle:30,1')->name('voice.recordings.check');
            Route::post('voice/recordings/{recording}/submit', [VoiceController::class, 'submit'])->middleware('throttle:20,1')->name('voice.recordings.submit');
            Route::delete('voice/recordings/{recording}', [VoiceController::class, 'destroy'])->name('voice.recordings.destroy');
        });
        Route::middleware('feature:voice_commands')->group(function (): void {
            Route::post('voice/search', [VoiceController::class, 'search'])->middleware('throttle:20,1')->name('voice.search');
            Route::post('voice/command', [VoiceController::class, 'command'])->middleware('throttle:30,1')->name('voice.command');
            Route::post('voice/transcribe', [VoiceController::class, 'transcribe'])->middleware('throttle:20,1')->name('voice.transcribe');
        });

        // Invoices
        Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{invoice:number}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
    });
});
