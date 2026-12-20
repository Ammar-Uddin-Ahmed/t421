<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Scholar\Pages\QaidaReviews;
use App\Filament\Tutor\Pages\QaidaRecordings;
use App\Models\BoardResolution;
use App\Models\ContentSource;
use App\Models\QaidaItemReview;
use App\Models\QaidaRecording;
use App\Models\QaidaRecordingSubmission;
use App\Models\User;
use App\Services\QaidaRecordingService;
use App\Services\QuranImportRefused;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/** Qaida recordings by a tutor (F-013): record in the tutor panel, submit to the board, publish once approved. */
class QaidaRecordingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['lisan.features.kids_mode' => true, 'lisan.features.qaida' => true]);
    }

    private function clip(string $name = 'clip.webm'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, str_repeat('A', 2000))->mimeType('audio/webm');
    }

    private function approve(ContentSource $source): void
    {
        $resolution = BoardResolution::query()->create([
            'reference' => 'BR-QA-'.$source->id, 'kind' => 'sources', 'title' => 'TEST', 'summary' => 'TEST',
            'decided_on' => now()->toDateString(), 'votes' => ['for' => [1, 2], 'against' => [], 'abstain' => []], 'minutes_reference' => 'TEST',
        ]);
        $source->forceFill(['status' => 'approved', 'board_resolution_id' => $resolution->id, 'licence_reference' => 'TEST letter', 'licence_confirmed_at' => now()])->save();
    }

    public function test_a_tutor_records_submits_and_children_hear_it_only_after_approval_and_publishing(): void
    {
        $tutor = User::factory()->tutor()->create(['name' => 'Test Tutor']);
        $service = app(QaidaRecordingService::class);
        $service->save($tutor, 'letters.01', $this->clip());
        $service->save($tutor, 'letters.02', $this->clip());
        $first = QaidaRecording::query()->where('item_key', 'letters.02')->value('path');
        $this->travel(2)->seconds();
        $service->save($tutor, 'letters.02', $this->clip()); // record again replaces it
        Storage::disk('local')->assertMissing($first);
        $this->assertSame(4, QaidaRecording::query()->count()); // two letters, and their forms

        $submission = $service->submit($tutor);
        $this->assertSame(4, $submission->item_count);
        $this->assertSame('proposed', $submission->source->status);
        $this->assertSame('qaida_audio', $submission->source->kind);
        Storage::disk('local')->assertExists($submission->clips['letters.01']);

        // Re-recording after submitting never changes what the board heard.
        $service->delete($tutor, 'letters.01');
        Storage::disk('local')->assertExists($submission->clips['letters.01']);

        $child = User::factory()->create();
        $child->studentProfile()->create(['age_band' => '3-5']);
        $this->actingAs($child, 'sanctum')->getJson('/api/v1/kids/qaida')->assertJsonPath('data.audio_pending', true);

        $this->approve($submission->source);
        $this->markAll($submission, 'pass');
        $service->publish($submission->fresh());
        $this->assertNotNull($submission->fresh()->published_at);
        $this->assertSame(4, DB::table('qaida_audio_files')->count());

        $res = $this->getJson('/api/v1/kids/qaida')->assertOk()->assertJsonPath('data.audio_pending', false);
        $this->assertStringContainsString('letters.01.webm', (string) $res->json('data.items.0.audio_url'));
        $this->assertStringContainsString('Test Tutor', (string) $res->json('data.audio_credit'));
    }

    private function scholar(): User
    {
        $user = User::factory()->create(['role' => UserRole::Scholar, 'app_authentication_secret' => UserFactory::TEST_MFA_SECRET]);
        $user->scholarProfile()->create(['display_name' => 'Test Scholar', 'specialisations' => ['tajweed'], 'qualifications' => 'TEST'])
            ->forceFill(['verification_status' => 'verified', 'verified_at' => now()])->save();

        return $user->fresh();
    }

    private function markAll(QaidaRecordingSubmission $submission, string $verdict): User
    {
        $scholar = $this->scholar();
        foreach (array_keys($submission->clips) as $key) {
            app(QaidaRecordingService::class)->review($scholar, $submission, $key, $verdict);
        }

        return $scholar;
    }

    public function test_publishing_needs_every_item_marked_by_a_scholar_and_none_failed(): void
    {
        $tutor = User::factory()->tutor()->create();
        $service = app(QaidaRecordingService::class);
        $service->save($tutor, 'letters.01', $this->clip());
        $service->save($tutor, 'letters.02', $this->clip());
        $submission = $service->submit($tutor);
        $this->approve($submission->source);

        try {
            $service->publish($submission->fresh());
            $this->fail('Publishing an unmarked set must be refused.');
        } catch (QuranImportRefused $e) {
            $this->assertStringContainsString('not yet marked', implode(' ', $e->problems));
        }

        $scholar = $this->markAll($submission, 'pass');
        $review = $service->review($scholar, $submission, 'letters.02', 'fail', ['makhraj', 'not-a-problem'], 'Sounds like د');
        $this->assertSame(['makhraj'], $review->problems);
        $verdicts = $submission->itemVerdicts();
        $this->assertSame('fail', $verdicts['letters.02']['verdict']);
        $this->assertSame(['Sounds like د'], $verdicts['letters.02']['notes']);

        try {
            $service->publish($submission->fresh());
            $this->fail('Publishing a set with a failed item must be refused.');
        } catch (QuranImportRefused $e) {
            $this->assertStringContainsString('letters.02', implode(' ', $e->problems));
        }

        // A second scholar's pass does not hide the first scholar's fail; the reader sees it on the tutor page.
        $service->review($this->scholar(), $submission, 'letters.02', 'pass');
        $this->assertSame('fail', $submission->itemVerdicts()['letters.02']['verdict']);
        Filament::setCurrentPanel('tutor');
        $this->actingAs($tutor)->get('/tutor/qaida-recordings')->assertOk()
            ->assertSee('qaida-flagged-'.$submission->id, false)->assertSee('Sounds like د');

        $service->review($scholar, $submission, 'letters.02', 'minor', ['madd']);
        $service->publish($submission->fresh());
        $this->assertNotNull($submission->fresh()->published_at);
    }

    public function test_a_computer_voice_set_is_sent_to_the_board_and_reviewed_like_a_tutors(): void
    {
        $folder = sys_get_temp_dir().'/qaida-voice-'.uniqid();
        mkdir($folder);
        file_put_contents("$folder/letters.02.mp3", str_repeat('A', 2000));
        file_put_contents("$folder/madd.01.mp3", str_repeat('A', 2000));
        file_put_contents("$folder/not-an-item.mp3", str_repeat('A', 2000));

        $this->artisan('qaida:import-voice', ['folder' => $folder])->assertSuccessful();
        array_map('unlink', glob("$folder/*"));
        rmdir($folder);

        $submission = QaidaRecordingSubmission::query()->sole();
        $this->assertNull($submission->tutor_id);
        $this->assertSame('SILMA TTS', $submission->makerName());
        $this->assertSame(['letters.02', 'forms.02', 'madd.01'], array_keys($submission->clips), 'Letter forms take the Letters sound.');
        $this->assertStringContainsString('ClArTTS', (string) $submission->source->attribution);
        Storage::disk('local')->assertExists($submission->clips['madd.01']);

        Filament::setCurrentPanel('scholar');
        $this->actingAs($this->scholar())->get('/scholar/qaida-reviews?set='.$submission->id)->assertOk()->assertSee('SILMA TTS');

        $this->approve($submission->source);
        $this->markAll($submission, 'pass');
        app(QaidaRecordingService::class)->publish($submission->fresh());
        $this->assertSame(3, DB::table('qaida_audio_files')->count());
    }

    public function test_only_verified_scholars_mark_items(): void
    {
        $tutor = User::factory()->tutor()->create();
        app(QaidaRecordingService::class)->save($tutor, 'letters.01', $this->clip());
        $submission = app(QaidaRecordingService::class)->submit($tutor);

        $this->expectException(HttpException::class);
        app(QaidaRecordingService::class)->review($tutor, $submission, 'letters.01', 'pass');
    }

    public function test_the_scholar_page_plays_and_marks_items(): void
    {
        $tutor = User::factory()->tutor()->create();
        app(QaidaRecordingService::class)->save($tutor, 'letters.01', $this->clip());
        $submission = app(QaidaRecordingService::class)->submit($tutor);
        $scholar = $this->scholar();

        Filament::setCurrentPanel('scholar');
        $this->actingAs($scholar)->get('/scholar/qaida-reviews?set='.$submission->id)->assertOk()
            ->assertSee('mark-letters.01-fail', false);

        Livewire::test(QaidaReviews::class)
            ->call('open', $submission->id)
            ->call('mark', 'letters.01', 'fail', ['vowel'], 'Fatha too long')
            ->assertSee('1 of 2 marked by you');
        $this->assertSame('fail', QaidaItemReview::query()->value('verdict'));
    }

    public function test_publishing_is_refused_before_the_board_approves(): void
    {
        $tutor = User::factory()->tutor()->create();
        app(QaidaRecordingService::class)->save($tutor, 'letters.01', $this->clip());
        $submission = app(QaidaRecordingService::class)->submit($tutor);

        $this->expectException(QuranImportRefused::class);
        app(QaidaRecordingService::class)->publish($submission);
    }

    public function test_only_tutors_record_and_only_known_items(): void
    {
        $student = User::factory()->create();
        $this->expectException(HttpException::class);
        app(QaidaRecordingService::class)->save($student, 'letters.01', $this->clip());
    }

    public function test_the_tutor_page_records_through_the_browser_upload(): void
    {
        Filament::setCurrentPanel('tutor');
        $tutor = User::factory()->tutor()->create();
        $this->actingAs($tutor)->get('/tutor/qaida-recordings')->assertOk()->assertSee('qaida-row-letters.01', false);

        Livewire::test(QaidaRecordings::class)
            ->set('clip', $this->clip())
            ->call('saveClip', 'letters.03', 1500)
            ->assertHasNoErrors()
            ->call('submit');
        $this->assertSame(1, QaidaRecordingSubmission::query()->count());
        $this->assertSame(1500, QaidaRecording::query()->value('duration_ms'));
    }

    public function test_with_ffmpeg_a_silent_clip_is_refused_and_a_spoken_one_becomes_mp3(): void
    {
        $ffmpeg = (string) (getenv('LISAN_FFMPEG_TEST') ?: trim((string) shell_exec('where ffmpeg 2>NUL') ?: (string) shell_exec('command -v ffmpeg 2>/dev/null')));
        $ffmpeg = strtok($ffmpeg, "\r\n") ?: '';
        if ($ffmpeg === '' || ! is_file($ffmpeg)) {
            $this->markTestSkipped('ffmpeg is not installed.');
        }
        Storage::fake('local');
        config(['lisan.ffmpeg' => $ffmpeg]);
        $tutor = User::factory()->tutor()->create();
        $make = function (string $src) use ($ffmpeg): UploadedFile {
            $file = tempnam(sys_get_temp_dir(), 'qa').'.webm';
            exec(escapeshellarg($ffmpeg).' -hide_banner -loglevel error -y -f lavfi -i '.$src.' -t 1 -c:a libopus '.escapeshellarg($file));

            return new UploadedFile($file, 'clip.webm', 'audio/webm', null, true);
        };

        try {
            app(QaidaRecordingService::class)->save($tutor, 'letters.01', $make('anullsrc=r=48000:cl=mono'));
            $this->fail('A silent clip should be refused.');
        } catch (ValidationException) {
            $this->assertSame(0, QaidaRecording::query()->count());
        }

        $rec = app(QaidaRecordingService::class)->save($tutor, 'letters.01', $make('sine=frequency=440:sample_rate=48000'));
        $this->assertStringEndsWith('.mp3', $rec->path);
        Storage::disk('local')->assertExists($rec->path);
    }

    public function test_a_letter_recording_also_becomes_its_forms_recording(): void
    {
        $tutor = User::factory()->tutor()->create();
        app(QaidaRecordingService::class)->save($tutor, 'letters.02', $this->clip());

        $recordings = app(QaidaRecordingService::class)->recordings($tutor);
        $this->assertSame(['forms.02', 'letters.02'], collect(array_keys($recordings))->sort()->values()->all());
        $this->assertNotSame($recordings['letters.02']->path, $recordings['forms.02']->path);
        Storage::disk('local')->assertExists($recordings['forms.02']->path);
    }

    public function test_a_whole_step_take_needs_ffmpeg_and_a_recordable_step(): void
    {
        $tutor = User::factory()->tutor()->create();
        config(['lisan.ffmpeg' => null]);
        $this->assertTakeRefused(fn () => app(QaidaRecordingService::class)->saveTake($tutor, 'letters', $this->clip()));

        config(['lisan.ffmpeg' => 'ffmpeg']);
        $this->assertTakeRefused(fn () => app(QaidaRecordingService::class)->saveTake($tutor, 'forms', $this->clip()));
        $this->assertTakeRefused(fn () => app(QaidaRecordingService::class)->saveTake($tutor, 'nope', $this->clip()));
        $this->assertSame(0, QaidaRecording::query()->count());

        $this->expectException(HttpException::class);
        app(QaidaRecordingService::class)->saveTake(User::factory()->create(), 'letters', $this->clip());
    }

    public function test_with_ffmpeg_a_whole_step_is_cut_at_the_pauses_one_clip_per_item(): void
    {
        $ffmpeg = $this->ffmpeg();
        Storage::fake('local');
        config(['lisan.ffmpeg' => $ffmpeg]);
        $tutor = User::factory()->tutor()->create();

        // 27 sounds for a 28-item step: refused, nothing saved.
        try {
            app(QaidaRecordingService::class)->saveTake($tutor, 'letters', $this->tones($ffmpeg, 27));
            $this->fail('A take with the wrong number of sounds should be refused.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('27', collect($e->errors())->flatten()->first());
            $this->assertSame(0, QaidaRecording::query()->count());
        }

        // 28 items of three sounds each, with pauses between items: one clip per letter, in order, and the forms filled from them.
        $this->assertSame(28, app(QaidaRecordingService::class)->saveTake($tutor, 'letters', $this->tones($ffmpeg, 28)));
        $recordings = app(QaidaRecordingService::class)->recordings($tutor);
        $this->assertCount(56, $recordings);
        foreach (['letters.01', 'letters.28', 'forms.01', 'forms.28'] as $key) {
            $this->assertStringEndsWith('.mp3', $recordings[$key]->path);
            Storage::disk('local')->assertExists($recordings[$key]->path);
            $this->assertGreaterThan(1300, $recordings[$key]->duration_ms);
            $this->assertLessThan(2600, $recordings[$key]->duration_ms);
        }
        $this->assertSame([], array_filter(Storage::disk('local')->allDirectories(), fn ($d) => str_contains($d, 'take-')));

        Livewire::actingAs($tutor);
        Filament::setCurrentPanel(Filament::getPanel('tutor'));
        Livewire::test(QaidaRecordings::class)
            ->set('take', UploadedFile::fake()->createWithContent('short.webm', (string) file_get_contents($this->tones($ffmpeg, 27)->getRealPath()))->mimeType('audio/webm'))
            ->call('saveTake', 'short_vowels')
            ->assertNotified();
        $this->assertSame(27 + 56, QaidaRecording::query()->where('tutor_id', $tutor->id)->count());
    }

    private function assertTakeRefused(callable $call): void
    {
        try {
            $call();
            $this->fail('The take should be refused.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }
    }

    private function ffmpeg(): string
    {
        $ffmpeg = (string) (getenv('LISAN_FFMPEG_TEST') ?: trim((string) shell_exec('where ffmpeg 2>NUL') ?: (string) shell_exec('command -v ffmpeg 2>/dev/null')));
        $ffmpeg = strtok($ffmpeg, "\r\n") ?: '';
        if ($ffmpeg === '' || ! is_file($ffmpeg)) {
            $this->markTestSkipped('ffmpeg is not installed.');
        }

        return $ffmpeg;
    }

    /**
     * A take of $count items, each three short sounds (0.25 s, with 0.3 s gaps, like بَ بِ بُ), followed by a pause of
     * about 1.65 s, as the browser records it.
     */
    private function tones(string $ffmpeg, int $count): UploadedFile
    {
        $file = tempnam(sys_get_temp_dir(), 'qt').'.webm';
        $m = 'mod(t-0.5\\,3)';
        $on = "gt(t\\,0.5)*(lt({$m}\\,0.25)+between({$m}\\,0.55\\,0.8)+between({$m}\\,1.1\\,1.35))";
        exec(escapeshellarg($ffmpeg).' -hide_banner -loglevel error -y -f lavfi -i "aevalsrc='.$on.'*0.5*sin(2*PI*440*t):s=48000" -t '.(0.5 + $count * 3).' -c:a libopus '.escapeshellarg($file));

        return new UploadedFile($file, 'take.webm', 'audio/webm', null, true);
    }
}
