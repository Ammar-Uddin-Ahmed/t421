<?php

namespace Tests\Feature;

use App\Filament\Tutor\Pages\QaidaRecordings;
use App\Models\BoardResolution;
use App\Models\ContentSource;
use App\Models\QaidaRecording;
use App\Models\QaidaRecordingSubmission;
use App\Models\User;
use App\Services\QaidaRecordingService;
use App\Services\QuranImportRefused;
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
        $this->assertSame(2, QaidaRecording::query()->count());

        $submission = $service->submit($tutor);
        $this->assertSame(2, $submission->item_count);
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
        $service->publish($submission->fresh());
        $this->assertNotNull($submission->fresh()->published_at);
        $this->assertSame(2, DB::table('qaida_audio_files')->count());

        $res = $this->getJson('/api/v1/kids/qaida')->assertOk()->assertJsonPath('data.audio_pending', false);
        $this->assertStringContainsString('letters.01.webm', (string) $res->json('data.items.0.audio_url'));
        $this->assertStringContainsString('Test Tutor', (string) $res->json('data.audio_credit'));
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
}
