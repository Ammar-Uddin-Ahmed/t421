<?php

namespace Tests\Feature;

use App\Enums\CefrLevel;
use App\Filament\Resources\PlacementQuestions\Pages\CreatePlacementQuestion;
use App\Models\PlacementQuestion;
use App\Models\User;
use App\Support\ArabicAlphabet;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/** Arabic structure: alphabet (F-033), placement test (F-034), CEFR levels per course (F-035). */
class ArabicStructureTest extends TestCase
{
    use CreatesCatalog;
    use RefreshDatabase;

    /** Three questions per level for A1 to B1; option 0 is always right. */
    private function questionBank(): void
    {
        foreach (['A1', 'A2', 'B1'] as $level) {
            foreach ([1, 2, 3] as $n) {
                PlacementQuestion::create([
                    'cefr_level' => $level, 'prompt_en' => "$level question $n", 'prompt_ar' => "سؤال $level $n", 'sort' => $n,
                    'options' => [['en' => 'Right', 'ar' => 'صحيح'], ['en' => 'Wrong', 'ar' => 'خطأ']], 'correct_index' => 0, 'is_published' => true,
                ]);
            }
        }
        PlacementQuestion::create([
            'cefr_level' => 'C1', 'prompt_en' => 'Draft question', 'prompt_ar' => 'مسودة', 'options' => [['en' => 'x', 'ar' => 'x'], ['en' => 'y', 'ar' => 'y']], 'correct_index' => 0,
        ]);
    }

    public function test_the_alphabet_has_28_letters_with_correct_joining_forms_on_web_and_api(): void
    {
        $letters = ArabicAlphabet::letters();
        $this->assertCount(28, $letters);
        $this->assertSame(['ا', 'د', 'ذ', 'ر', 'ز', 'و'], array_values(array_map(fn ($l) => $l['letter'], array_filter($letters, fn ($l) => ! $l['joins_next']))));
        $this->assertSame(['isolated' => 'ب', 'initial' => 'بـ', 'medial' => 'ـبـ', 'final' => 'ـب'], $letters[1]['forms']);
        $this->assertSame(['isolated' => 'د', 'initial' => 'د', 'medial' => 'ـد', 'final' => 'ـد'], $letters[7]['forms']);

        $learner = User::factory()->student()->create();
        $this->actingAs($learner)->getJson(route('api.v1.alphabet'))->assertOk()->assertJsonCount(28, 'data')->assertJsonPath('data.0.name_en', 'alif');
        $this->actingAs($learner)->get(route('alphabet'))->assertOk()->assertSee('Arabic alphabet')->assertSee('Does not join the next letter');
        $this->actingAs($learner)->get(route('alphabet', ['lang' => 'ar']))->assertOk()->assertSee('dir="rtl"', false)->assertSee('الأبجدية العربية');
    }

    public function test_the_placement_test_places_at_the_highest_passed_level_and_suggests_courses(): void
    {
        $this->questionBank();
        $a2 = $this->createCohort()->course;
        $a2->update(['cefr_level' => 'A2']);
        $learner = User::factory()->student()->create();

        $paper = $this->actingAs($learner)->getJson(route('api.v1.placement.show'))->assertOk()
            ->assertJsonPath('data.available', true)->assertJsonCount(9, 'data.questions')->json('data.questions');
        $this->assertArrayNotHasKey('correct_index', $paper[0]);
        $this->assertNotContains('Draft question', array_column($paper, 'prompt'));

        // A1: 3/3, A2: 2/3, B1: 1/3 -> placed at A2.
        $answers = [];
        foreach ($paper as $q) {
            $n = (int) substr($q['prompt'], -1);
            $answers[$q['id']] = match ($q['level']) {
                'A1' => 0,
                'A2' => $n <= 2 ? 0 : 1,
                default => $n === 1 ? 0 : 1,
            };
        }

        $this->actingAs($learner)->postJson(route('api.v1.placement.submit'), ['answers' => $answers])->assertCreated()
            ->assertJsonPath('data.level', 'A2')->assertJsonPath('data.correct', 6)->assertJsonPath('data.courses.0.cefr_level', 'A2');

        $this->actingAs($learner)->get(route('placement'))->assertOk()->assertSee('Your level: A2 · Elementary')->assertSee($a2->title_en);
    }

    public function test_failing_a1_places_at_a1_and_the_web_form_works(): void
    {
        $this->questionBank();
        $learner = User::factory()->student()->create();
        $this->actingAs($learner)->post(route('placement.submit'), ['answers' => []])->assertRedirect(route('placement'));
        $this->actingAs($learner)->get(route('placement'))->assertSee('Your level: A1 · Beginner')->assertSee('No course is mapped to this level yet.');
    }

    public function test_without_published_questions_the_test_is_not_offered(): void
    {
        $learner = User::factory()->student()->create();
        $this->actingAs($learner)->getJson(route('api.v1.placement.show'))->assertOk()->assertJsonPath('data.available', false);
        $this->actingAs($learner)->postJson(route('api.v1.placement.submit'), ['answers' => []])->assertUnprocessable();
        $this->actingAs($learner)->get(route('placement'))->assertSee('The placement test is not available yet.');
    }

    public function test_admins_write_questions_and_map_courses_to_cefr_levels(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreatePlacementQuestion::class)
            ->fillForm([
                'cefr_level' => 'B2', 'prompt_en' => 'Pick the formal greeting', 'prompt_ar' => 'اختر التحية الرسمية',
                'options' => [['en' => 'Ahlan', 'ar' => 'أهلاً'], ['en' => 'As-salamu alaykum', 'ar' => 'السلام عليكم']],
                'correct_index' => 2, 'is_published' => true,
            ])->call('create')->assertHasNoFormErrors();

        $q = PlacementQuestion::first();
        $this->assertSame(CefrLevel::B2, $q->cefr_level);
        $this->assertSame(1, $q->correct_index);

        $course = $this->createCohort()->course;
        $course->update(['cefr_level' => 'B1']);
        $this->get(route('courses.show', $course))->assertOk()->assertSee('CEFR B1 · Intermediate');
        $this->getJson(route('api.v1.courses.show', $course))->assertJsonPath('data.cefr_level', 'B1');
    }
}
