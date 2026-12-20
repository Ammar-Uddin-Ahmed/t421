<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Filament\Tutor\Resources\VoiceSubmissions\Pages\ListVoiceSubmissions;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\LessonPhrase;
use App\Models\PhraseVariant;
use App\Models\User;
use App\Models\VoiceConsent;
use App\Models\VoiceRecording;
use App\Models\VoiceSubmission;
use App\Services\Speech\FakeSpeechToText;
use App\Services\Speech\SpeechToText;
use App\Services\Speech\SpeechToTextException;
use App\Services\Speech\WhisperSpeechToText;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/**
 * Speech and voice (F-016, F-017, F-018, F-022, F-036, F-065, F-116) and the F-091 voice data rules. The fake speech
 * driver is used throughout; no test calls the network. Ayat are SYNTHETIC placeholder sentences, never Quran text.
 */
class VoiceSpeechTest extends TestCase
{
    use CreatesCatalog;
    use RefreshDatabase;

    private const AYAH_ONE = 'كَتَبَ الوَلَدُ دَرْسًا جَدِيدًا';

    private const AYAH_TWO = 'فِي البَيْتِ الكَبِيرِ';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Http::preventStrayRequests();
        FakeSpeechToText::reset();
        config(['lisan.features.voice_scoring' => true, 'lisan.speech.driver' => 'fake']);
        foreach ([1 => self::AYAH_ONE, 2 => self::AYAH_TWO] as $ayah => $text) {
            DB::table('quran_ayat')->insert(['surah' => 1, 'ayah' => $ayah, 'text' => $text, 'source' => 'TEST', 'source_version' => '0', 'file_checksum' => str_repeat('0', 64), 'imported_at' => now()]);
        }
    }

    private function adult(): User
    {
        $user = User::factory()->student()->create();
        $user->studentProfile()->create(['age_band' => '18+']);

        return $user;
    }

    private function child(): User
    {
        $user = User::factory()->student()->create();
        $user->studentProfile()->create(['age_band' => '9-12']);

        return $user;
    }

    private function optIn(User $user): void
    {
        $this->actingAs($user)->postJson(route('api.v1.voice.consent'), ['opt_in' => true])->assertOk()->assertJsonPath('opted_in', true);
    }

    private function audio(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('take.webm', 'FAKE-WEBM-AUDIO-BYTES');
    }

    private function recite(User $user, array $extra = []): TestResponse
    {
        return $this->actingAs($user)->post(route('api.v1.voice.recordings.store'), [
            'audio' => $this->audio(), 'kind' => 'recitation', 'surah' => 1, 'ayah_from' => 1, 'ayah_to' => 1, ...$extra,
        ], ['Accept' => 'application/json']);
    }

    private function enroll(User $user, Cohort $cohort): void
    {
        Enrollment::create(['user_id' => $user->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id, 'status' => EnrollmentStatus::Active, 'enrolled_at' => now()]);
    }

    public function test_voice_routes_are_hidden_while_the_flags_are_off_and_flags_default_off(): void
    {
        config(['lisan.features.voice_scoring' => false]);
        $user = $this->adult();

        $this->actingAs($user)->getJson(route('api.v1.voice.recordings.index'))->assertNotFound();
        $this->actingAs($user)->postJson(route('api.v1.voice.search'))->assertNotFound();
        $this->actingAs($user)->get('/recite')->assertNotFound();
        $this->actingAs($user)->get('/pronounce')->assertNotFound();
        $this->assertTrue(config('lisan.flag_info.voice_scoring.safety_gate'));
        $this->assertTrue(config('lisan.flag_info.voice_scoring.child_facing'));
        $this->assertTrue(config('lisan.flag_info.voice_commands.safety_gate'));
    }

    public function test_voice_data_defaults_are_the_f091_decision(): void
    {
        $this->assertSame(90, (int) config('lisan.speech.retention_days'));
        $this->assertTrue(config('lisan.speech.encrypt_at_rest'));
        $this->assertFalse(config('lisan.speech.child_third_party_transcription'));
        $this->assertSame('local', config('lisan.speech.disk'));
        $this->assertSame('whisper-1', config('lisan.speech.model'));
        $this->assertMatchesRegularExpression('/^OPENAI_API_KEY=\s*$/m', (string) file_get_contents(base_path('.env.example')));
        $this->assertInstanceOf(FakeSpeechToText::class, app(SpeechToText::class));
    }

    public function test_an_adult_who_opted_in_gets_wrong_skipped_and_extra_words_and_an_accuracy_score(): void
    {
        $user = $this->adult();
        $this->optIn($user);
        FakeSpeechToText::$next = 'كتب البنت درسا جديدا اليوم';

        $response = $this->recite($user, ['check' => 1])->assertCreated();

        $response->assertJsonPath('data.check.measure', 'recitation_accuracy')
            ->assertJsonPath('data.check.accuracy', 75)
            ->assertJsonPath('data.check.counts.wrong', 1)
            ->assertJsonPath('data.check.counts.extra', 1)
            ->assertJsonPath('data.sent_to_speech_service', true)
            ->assertJsonPath('data.reciter', null)
            ->assertJsonPath('data.expected_text', self::AYAH_ONE);
        $this->assertSame(['correct', 'wrong', 'correct', 'correct', 'extra'], array_column($response->json('data.check.words'), 'status'));
        $this->assertSame(1, FakeSpeechToText::$calls);
    }

    public function test_a_recording_spanning_two_ayat_marks_skipped_words(): void
    {
        $user = $this->adult();
        $this->optIn($user);
        FakeSpeechToText::$next = 'كتب الولد درسا جديدا في الكبير';

        $this->recite($user, ['ayah_to' => 2, 'check' => 1])->assertCreated()
            ->assertJsonPath('data.reference', '1:1-2')
            ->assertJsonPath('data.check.counts.skipped', 1);
    }

    public function test_audio_is_encrypted_on_the_private_disk_and_the_transcript_is_encrypted_in_the_database(): void
    {
        $user = $this->adult();
        $this->optIn($user);
        FakeSpeechToText::$next = 'كتب الولد';
        $id = $this->recite($user, ['check' => 1])->assertCreated()->json('data.id');

        $recording = VoiceRecording::query()->findOrFail($id);
        $stored = Storage::disk('local')->get($recording->path);
        $this->assertStringStartsWith('voice/'.$user->id.'/', $recording->path);
        $this->assertStringNotContainsString('FAKE-WEBM-AUDIO-BYTES', $stored);
        $this->assertSame('FAKE-WEBM-AUDIO-BYTES', Crypt::decryptString($stored));
        $this->assertNotSame('كتب الولد', DB::table('voice_recordings')->where('id', $id)->value('transcript'));
        $this->assertSame('كتب الولد', $recording->transcript);
        $this->assertTrue($recording->expires_at->between(now()->addDays(89), now()->addDays(91)));

        $this->get($recording->audioUrl())->assertOk()->assertSee('FAKE-WEBM-AUDIO-BYTES', false)->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('voice.audio', $recording))->assertForbidden();
    }

    public function test_without_opt_in_nothing_is_sent_to_the_speech_service(): void
    {
        $user = $this->adult();

        $id = $this->recite($user, ['check' => 1])->assertCreated()->assertJsonPath('data.check', null)->json('data.id');
        $this->actingAs($user)->postJson(route('api.v1.voice.recordings.check', $id))->assertForbidden();
        $this->assertSame(0, FakeSpeechToText::$calls);

        $this->optIn($user);
        $this->actingAs($user)->postJson(route('api.v1.voice.consent'), ['opt_in' => false])->assertJsonPath('opted_in', false);
        $this->actingAs($user)->postJson(route('api.v1.voice.recordings.check', $id))->assertForbidden();
        $this->assertSame(0, FakeSpeechToText::$calls);
    }

    public function test_a_child_account_cannot_upload_or_opt_in_and_nothing_is_stored_or_sent(): void
    {
        $child = $this->child();
        config(['lisan.features.voice_commands' => true]);

        $this->recite($child, ['check' => 1])->assertForbidden();
        $this->actingAs($child)->postJson(route('api.v1.voice.consent'), ['opt_in' => true])->assertForbidden();
        $this->actingAs($child)->post(route('api.v1.voice.command'), ['audio' => $this->audio()], ['Accept' => 'application/json'])->assertForbidden();
        $this->actingAs($child)->getJson(route('api.v1.voice.status'))->assertOk()
            ->assertJsonPath('data.can_record', false)->assertJsonPath('data.can_check', false)->assertJsonPath('data.is_minor', true);

        $this->assertSame(0, VoiceRecording::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('voice'));
        $this->assertSame(0, FakeSpeechToText::$calls);
    }

    public function test_with_a_parents_consent_a_child_recording_goes_to_the_teacher_only_never_to_the_speech_service(): void
    {
        $child = $this->child();
        $parent = User::factory()->parent()->create();
        foreach ([VoiceConsent::SCOPE_RECORDING, VoiceConsent::SCOPE_TRANSCRIPTION] as $scope) {
            VoiceConsent::query()->create(['user_id' => $child->id, 'guardian_id' => $parent->id, 'scope' => $scope, 'given_at' => now()]);
        }
        $cohort = $this->createCohort('quran');
        $this->enroll($child, $cohort);

        $id = $this->recite($child, ['check' => 1])->assertCreated()->assertJsonPath('data.check', null)->json('data.id');
        $this->actingAs($child)->postJson(route('api.v1.voice.recordings.check', $id))->assertForbidden();
        $this->actingAs($child)->postJson(route('api.v1.voice.recordings.submit', $id))->assertCreated();

        $this->assertSame(0, FakeSpeechToText::$calls);
        $this->assertSame($cohort->tutor_id, VoiceSubmission::query()->value('tutor_id'));
    }

    public function test_learner_sends_to_their_cohort_tutor_who_scores_tajweed_and_comments_in_the_panel(): void
    {
        $user = $this->adult();
        $cohort = $this->createCohort('quran');
        $other = $this->createCohort('quran');
        $this->enroll($user, $cohort);
        $id = $this->recite($user)->assertCreated()->json('data.id');

        $this->actingAs($user)->postJson(route('api.v1.voice.recordings.submit', $id), ['note' => 'Please check my madd'])->assertCreated()
            ->assertJsonPath('data.submission.status', 'submitted');
        $submission = VoiceSubmission::query()->firstOrFail();
        $this->assertSame($cohort->tutor_id, $submission->tutor_id);

        Filament::setCurrentPanel('tutor');
        $this->app['auth']->forgetGuards();
        $this->actingAs($other->tutor);
        Livewire::test(ListVoiceSubmissions::class)->assertCanNotSeeTableRecords([$submission]);

        $this->actingAs($cohort->tutor);
        Livewire::test(ListVoiceSubmissions::class)
            ->assertCanSeeTableRecords([$submission])
            ->callAction(TestAction::make('review')->table($submission), ['teacher_score' => 80, 'feedback' => 'Lengthen the madd.'])
            ->assertHasNoActionErrors();

        $this->actingAs($user)->getJson(route('api.v1.voice.recordings.show', $id))->assertOk()
            ->assertJsonPath('data.submission.status', 'reviewed')
            ->assertJsonPath('data.submission.teacher_score', 80)
            ->assertJsonPath('data.submission.teacher_score_label', 'Tajweed (teacher)')
            ->assertJsonPath('data.submission.feedback', 'Lengthen the madd.');
    }

    public function test_sending_without_a_class_with_a_teacher_is_refused(): void
    {
        $user = $this->adult();
        $id = $this->recite($user)->json('data.id');

        $this->actingAs($user)->postJson(route('api.v1.voice.recordings.submit', $id))->assertUnprocessable()->assertJsonValidationErrors('cohort_id');
    }

    public function test_the_learner_deletes_a_recording_and_the_teachers_feedback_survives_without_audio(): void
    {
        $user = $this->adult();
        $cohort = $this->createCohort('quran');
        $this->enroll($user, $cohort);
        $id = $this->recite($user)->json('data.id');
        $this->actingAs($user)->postJson(route('api.v1.voice.recordings.submit', $id))->assertCreated();
        $path = VoiceRecording::query()->findOrFail($id)->path;

        $this->actingAs($this->adult())->deleteJson(route('api.v1.voice.recordings.destroy', $id))->assertNotFound();
        $this->actingAs($user)->deleteJson(route('api.v1.voice.recordings.destroy', $id))->assertOk();

        $this->assertFalse(Storage::disk('local')->exists($path));
        $this->assertNull(VoiceRecording::query()->find($id));
        $submission = VoiceSubmission::query()->firstOrFail();
        $this->assertNull($submission->voice_recording_id);
        $this->assertNotNull($submission->audio_purged_at);
    }

    public function test_the_daily_purge_deletes_only_recordings_past_retention(): void
    {
        $user = $this->adult();
        $old = $this->recite($user)->json('data.id');
        $new = $this->recite($user)->json('data.id');
        VoiceRecording::query()->whereKey($old)->update(['expires_at' => now()->subDay()]);
        $oldPath = VoiceRecording::query()->findOrFail($old)->path;

        $this->artisan('lisan:purge-voice-recordings', ['--dry-run' => true])->expectsOutput('Would delete 1 voice recordings.')->assertSuccessful();
        $this->artisan('lisan:purge-voice-recordings')->expectsOutput('Deleted 1 voice recordings.')->assertSuccessful();

        $this->assertNull(VoiceRecording::query()->find($old));
        $this->assertNotNull(VoiceRecording::query()->find($new));
        $this->assertFalse(Storage::disk('local')->exists($oldPath));
    }

    public function test_a_phrase_recording_is_checked_against_the_reviewed_phrase(): void
    {
        $user = $this->adult();
        $cohort = $this->createCohort('pro');
        $this->enroll($user, $cohort);
        $lesson = $cohort->course->lessons()->first();
        $phrase = LessonPhrase::factory()->create(['lesson_id' => $lesson->id, 'meaning_en' => 'Good morning']);
        $variant = PhraseVariant::factory()->published()->create(['lesson_phrase_id' => $phrase->id, 'text_ar' => 'صَبَاحُ الخَيْرِ']);
        $draft = PhraseVariant::factory()->create(['lesson_phrase_id' => LessonPhrase::factory()->create(['lesson_id' => $lesson->id])->id, 'text_ar' => 'نص']);
        $this->optIn($user);
        FakeSpeechToText::$next = 'صباح الخير';

        $this->actingAs($user)->getJson(route('api.v1.voice.phrases'))->assertOk()->assertJsonPath('data.0.variant_id', $variant->id);
        $this->actingAs($user)->post(route('api.v1.voice.recordings.store'), ['audio' => $this->audio(), 'kind' => 'phrase', 'phrase_variant_id' => $variant->id, 'check' => 1], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.check.accuracy', 100)->assertJsonPath('data.reference', 'Good morning');
        $this->actingAs($user)->post(route('api.v1.voice.recordings.store'), ['audio' => $this->audio(), 'kind' => 'phrase', 'phrase_variant_id' => $draft->id], ['Accept' => 'application/json'])
            ->assertUnprocessable();
    }

    public function test_a_verse_that_is_not_imported_and_a_non_audio_file_are_refused(): void
    {
        $user = $this->adult();

        $this->recite($user, ['surah' => 2, 'ayah_from' => 1, 'ayah_to' => 1])->assertUnprocessable()->assertJsonValidationErrors('ayah_from');
        $this->actingAs($user)->post(route('api.v1.voice.recordings.store'), [
            'audio' => UploadedFile::fake()->create('evil.php', 1, 'application/x-php'), 'kind' => 'recitation', 'surah' => 1, 'ayah_from' => 1,
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('audio');
        $this->actingAs($user)->getJson(route('api.v1.voice.ayat', ['surah' => 1, 'from' => 1, 'to' => 2]))->assertOk()
            ->assertJsonPath('data.text', self::AYAH_ONE.' '.self::AYAH_TWO)->assertJsonPath('data.reciter', null);
    }

    public function test_voice_search_finds_the_verse_and_voice_commands_are_understood(): void
    {
        config(['lisan.features.voice_commands' => true]);
        $user = $this->adult();
        $this->optIn($user);

        FakeSpeechToText::$next = 'البيت الكبير';
        $this->actingAs($user)->post(route('api.v1.voice.search'), ['audio' => $this->audio()], ['Accept' => 'application/json'])->assertOk()
            ->assertJsonPath('data.results.0.surah', 1)->assertJsonPath('data.results.0.ayah', 2)->assertJsonPath('data.results.0.match', 'contains');

        FakeSpeechToText::$next = 'افتح الدروس';
        $this->actingAs($user)->post(route('api.v1.voice.command'), ['audio' => $this->audio()], ['Accept' => 'application/json'])->assertOk()
            ->assertJsonPath('data.command', 'open_lessons');

        FakeSpeechToText::$next = 'hello there';
        $this->actingAs($user)->post(route('api.v1.voice.transcribe'), ['audio' => $this->audio(), 'language' => 'en'], ['Accept' => 'application/json'])->assertOk()
            ->assertJsonPath('data.transcript', 'hello there');

        $this->assertSame(0, VoiceRecording::query()->count(), 'search, commands and dictation keep no audio');
        $this->assertSame([], Storage::disk('local')->allFiles('voice'));
    }

    public function test_the_whisper_client_posts_to_openai_with_the_configured_model_and_reads_word_timings(): void
    {
        config(['lisan.speech.openai_api_key' => 'sk-test', 'lisan.speech.model' => 'whisper-1']);
        Http::fake(['api.openai.com/v1/audio/transcriptions' => Http::response([
            'text' => 'كتب الولد', 'language' => 'arabic', 'duration' => 1.2,
            'words' => [['word' => 'كتب', 'start' => 0.0, 'end' => 0.5], ['word' => 'الولد', 'start' => 0.6, 'end' => 1.1]],
        ])]);

        $result = (new WhisperSpeechToText)->transcribe('AUDIO', 'take.webm', 'ar');

        $this->assertSame('كتب الولد', $result->text);
        $this->assertCount(2, $result->words);
        Http::assertSent(fn (HttpRequest $request): bool => $request->url() === 'https://api.openai.com/v1/audio/transcriptions'
            && $request->hasHeader('Authorization', 'Bearer sk-test')
            && $request->isMultipart()
            && collect($request->data())->contains(fn (array $part): bool => $part['name'] === 'model' && $part['contents'] === 'whisper-1'));
    }

    public function test_the_whisper_client_without_a_key_or_on_an_error_throws_a_safe_message(): void
    {
        config(['lisan.speech.openai_api_key' => null]);
        $this->assertFalse((new WhisperSpeechToText)->isConfigured());

        try {
            (new WhisperSpeechToText)->transcribe('AUDIO', 'take.webm');
            $this->fail('Expected an exception');
        } catch (SpeechToTextException $e) {
            $this->assertSame('Speech checking is not set up yet.', $e->getMessage());
        }

        config(['lisan.speech.openai_api_key' => 'sk-test']);
        Http::fake(['api.openai.com/*' => Http::response(['error' => ['message' => 'bad audio']], 400)]);
        $this->expectException(SpeechToTextException::class);
        (new WhisperSpeechToText)->transcribe('AUDIO', 'take.webm');
    }

    public function test_the_web_pages_render_in_english_and_arabic_with_the_consent_notice(): void
    {
        $user = $this->adult();
        $this->recite($user);

        $this->actingAs($user)->get('/recite')->assertOk()->assertSee('Recite and check')->assertSee('Turn on speech checking')
            ->assertSee('data-testid="voice-recording"', false)->assertSee('OpenAI Whisper');
        $this->actingAs($user)->get('/pronounce')->assertOk()->assertSee('Pronunciation practice');
        $this->actingAs($user)->post(route('voice.consent'), ['opt_in' => 1])->assertRedirect();
        $this->actingAs($user)->get('/recite')->assertSee('Speech checking is on');
        $this->actingAs($user)->get('/recite?lang=ar')->assertOk()->assertSee('اتلُ وتحقّق');

        $child = $this->child();
        $this->actingAs($child)->get('/pronounce')->assertOk()->assertSee('data-testid="voice-child-notice"', false);
    }
}
