<?php

namespace Tests\Feature;

use App\Filament\Resources\Lessons\Pages\EditLesson;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * F-105 lesson player on both tracks: chapters, WebVTT captions, transcript, playlist and resume, on the API (both apps)
 * and the web lesson page (both sites). A lesson locked by LessonGate gives away none of it.
 */
class LessonPlayerTest extends TestCase
{
    use RefreshDatabase;

    private User $learner;

    private Enrollment $enrollment;

    /** @var Collection<int, Lesson> */
    private Collection $lessons;

    /** @return array<string, array{string, string}> */
    public static function tracks(): array
    {
        return ['Lisan Pro' => ['student@lisan.test', 'pro'], 'Lisan Quran' => ['imran@lisan.test', 'quran']];
    }

    private function setUpLearner(string $email = 'student@lisan.test', string $track = 'pro'): void
    {
        Storage::fake('public');
        $this->seed(DemoSeeder::class);
        $this->learner = User::where('email', $email)->firstOrFail();
        $this->enrollment = $this->learner->activeEnrollments()->whereHas('course.track', fn ($q) => $q->where('code', $track))->firstOrFail();
        $this->enrollment->completedLessons()->detach();
        $this->lessons = $this->enrollment->course->modules()->orderBy('sort')->with(['lessons' => fn ($q) => $q->orderBy('sort')])->get()->flatMap->lessons->values();
        Quiz::whereIn('lesson_id', $this->lessons->pluck('id'))->delete();

        Storage::disk('public')->put('captions/demo-en.vtt', "WEBVTT\n\n00:00.000 --> 00:04.000\nDEMO caption\n");
        $this->lessons[0]->forceFill([
            'video_url' => '/demo-media/demo.mp4',
            'transcript_en' => 'DEMO transcript in English',
            'transcript_ar' => 'نص تجريبي',
            'chapters' => [
                ['start_seconds' => 90, 'title_en' => 'Second part', 'title_ar' => 'الجزء الثاني'],
                ['start_seconds' => 0, 'title_en' => 'Opening', 'title_ar' => 'البداية'],
            ],
            'captions_en_path' => 'captions/demo-en.vtt',
        ])->save();
    }

    private function playerJson(int $index): array
    {
        return $this->actingAs($this->learner, 'sanctum')
            ->getJson("/api/v1/enrollments/{$this->enrollment->id}/lessons/{$this->lessons[$index]->id}/player")
            ->assertOk()->json('data');
    }

    #[DataProvider('tracks')]
    public function test_the_api_gives_chapters_captions_transcript_and_playlist(string $email, string $track): void
    {
        $this->setUpLearner($email, $track);

        $player = $this->playerJson(0);

        $this->assertFalse($player['locked']);
        $this->assertSame([0, 90], array_column($player['chapters'], 'start_seconds'));
        $this->assertSame('Opening', $player['chapters'][0]['title']);
        $this->assertSame([['lang' => 'en', 'label' => 'English', 'url' => Storage::disk('public')->url('captions/demo-en.vtt')]], $player['captions']);
        $this->assertSame(['en' => 'DEMO transcript in English', 'ar' => 'نص تجريبي'], $player['transcript']);
        $this->assertSame($this->lessons->pluck('id')->all(), array_column($player['playlist'], 'id'));
        $this->assertTrue($player['playlist'][0]['current']);
        $this->assertNull($player['previous_lesson_id']);
        $this->assertSame($this->lessons[1]->id, $player['next_lesson_id']);
    }

    public function test_chapter_titles_follow_the_language(): void
    {
        $this->setUpLearner();

        $player = $this->actingAs($this->learner, 'sanctum')
            ->getJson("/api/v1/enrollments/{$this->enrollment->id}/lessons/{$this->lessons[0]->id}/player?lang=ar")->json('data');

        $this->assertSame(['البداية', 'الجزء الثاني'], array_column($player['chapters'], 'title'));
    }

    public function test_a_locked_lesson_gives_no_chapters_captions_or_transcript(): void
    {
        $this->setUpLearner();
        $quiz = $this->lessons[0]->quiz()->create(['title_en' => 'Quiz', 'title_ar' => 'اختبار', 'pass_percent' => 70]);
        $quiz->questions()->create(['prompt_en' => 'Q', 'prompt_ar' => 'س', 'options' => [['en' => 'A', 'ar' => 'أ'], ['en' => 'B', 'ar' => 'ب']], 'correct_index' => 0]);
        $this->lessons[1]->forceFill($this->lessons[0]->only(['transcript_en', 'transcript_ar', 'chapters', 'captions_en_path']))->save();

        $player = $this->playerJson(1);

        $this->assertTrue($player['locked']);
        $this->assertSame([], $player['chapters']);
        $this->assertSame([], $player['captions']);
        $this->assertSame(['en' => null, 'ar' => null], $player['transcript']);
        $this->assertTrue(collect($player['playlist'])->firstWhere('id', $this->lessons[1]->id)['locked']);

        $this->actingAs($this->learner, 'sanctum')
            ->putJson("/api/v1/enrollments/{$this->enrollment->id}/lessons/{$this->lessons[1]->id}/position", ['position_seconds' => 30])
            ->assertStatus(422);
    }

    public function test_the_player_resumes_where_the_learner_stopped_on_app_and_web(): void
    {
        $this->setUpLearner();
        $lesson = $this->lessons[0];

        $this->actingAs($this->learner, 'sanctum')
            ->putJson("/api/v1/enrollments/{$this->enrollment->id}/lessons/{$lesson->id}/position", ['position_seconds' => 42])
            ->assertOk();
        $this->assertSame(42, $this->playerJson(0)['resume_seconds']);

        $this->actingAs($this->learner)
            ->postJson(route('learn.position', [$this->enrollment, $lesson]), ['position_seconds' => 75])
            ->assertNoContent();
        $this->assertSame(75, $this->playerJson(0)['resume_seconds']);
        $this->assertStringContainsString('resume: 75', $this->get(route('learn.lesson', [$this->enrollment, $lesson]))->getContent());
    }

    public function test_other_learners_cannot_read_or_move_the_player(): void
    {
        $this->setUpLearner();
        $stranger = User::factory()->student()->create();

        $this->actingAs($stranger, 'sanctum')
            ->getJson("/api/v1/enrollments/{$this->enrollment->id}/lessons/{$this->lessons[0]->id}/player")->assertNotFound();
        $this->actingAs($stranger, 'sanctum')
            ->putJson("/api/v1/enrollments/{$this->enrollment->id}/lessons/{$this->lessons[0]->id}/position", ['position_seconds' => 5])->assertNotFound();
    }

    #[DataProvider('tracks')]
    public function test_the_web_lesson_page_has_caption_tracks_chapters_transcript_and_playlist(string $email, string $track): void
    {
        $this->setUpLearner($email, $track);

        $response = $this->actingAs($this->learner)->get(route('learn.lesson', [$this->enrollment, $this->lessons[0]]))->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('<track kind="captions" srclang="en" label="English" src="'.Storage::disk('public')->url('captions/demo-en.vtt').'"', $html);
        $this->assertStringContainsString('data-testid="lesson-chapters"', $html);
        $this->assertStringContainsString('data-seek="90"', $html);
        $response->assertSeeInOrder(['00:00', 'Opening', '01:30', 'Second part']);
        $this->assertStringContainsString('data-testid="lesson-transcript"', $html);
        $response->assertSee('DEMO transcript in English');
        $this->assertStringContainsString('data-testid="lesson-playlist"', $html);
        $response->assertSee('aria-current="page"', false);
    }

    public function test_chapters_of_a_youtube_video_are_listed_without_seek_buttons(): void
    {
        $this->setUpLearner();
        $this->lessons[0]->forceFill(['video_url' => 'https://youtu.be/dQw4w9WgXcQ'])->save();

        $html = $this->actingAs($this->learner)->get(route('learn.lesson', [$this->enrollment, $this->lessons[0]]))->assertOk()->getContent();

        $this->assertStringContainsString('data-testid="lesson-chapters"', $html);
        $this->assertStringNotContainsString('data-seek=', $html);
        $this->assertStringNotContainsString('<track', $html);
    }

    public function test_admins_upload_webvtt_captions_and_chapters_and_other_files_are_refused(): void
    {
        $this->setUpLearner();
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::where('email', 'admin@lisan.test')->firstOrFail());
        $lesson = $this->lessons[1];

        Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
            ->fillForm(['captions_ar_path' => UploadedFile::fake()->createWithContent('captions.srt', "1\n00:00:00,000 --> 00:00:02,000\nNot WebVTT\n")])
            ->call('save')
            ->assertHasFormErrors(['captions_ar_path']);

        Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
            ->fillForm(['captions_ar_path' => UploadedFile::fake()->createWithContent('captions.vtt', "Hello\n00:00.000 --> 00:02.000\nNo signature\n")])
            ->call('save')
            ->assertHasFormErrors(['captions_ar_path']);

        Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
            ->fillForm([
                'captions_ar_path' => UploadedFile::fake()->createWithContent('captions.vtt', "WEBVTT\n\n00:00.000 --> 00:02.000\nDEMO\n"),
                'transcript_en' => 'DEMO transcript',
                'chapters' => [['start_seconds' => 12, 'title_en' => 'Part one', 'title_ar' => 'الجزء الأول']],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $lesson->refresh();
        $this->assertNotNull($lesson->captions_ar_path);
        Storage::disk('public')->assertExists($lesson->captions_ar_path);
        $this->assertSame('DEMO transcript', $lesson->transcript_en);
        $this->assertSame(12, (int) $lesson->chapters[0]['start_seconds']);
    }
}
