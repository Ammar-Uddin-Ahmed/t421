<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Dialects\Pages\CreateDialect;
use App\Filament\Resources\Dialects\Pages\ListDialects;
use App\Filament\Resources\Quizzes\Pages\EditQuiz;
use App\Filament\Resources\Quizzes\Pages\ListQuizzes;
use App\Models\Dialect;
use App\Models\Quiz;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LearningEngineAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_admin_can_list_and_create_accents(): void
    {
        $this->seed(DemoSeeder::class);

        Livewire::test(ListDialects::class)->assertCanSeeTableRecords(Dialect::all());

        Livewire::test(CreateDialect::class)
            ->fillForm(['code' => 'yemeni', 'name_en' => 'Yemeni', 'name_ar' => 'اليمنية', 'is_active' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('dialects', ['code' => 'yemeni', 'name_en' => 'Yemeni']);
    }

    public function test_accent_code_must_be_unique(): void
    {
        $this->seed(DemoSeeder::class);

        Livewire::test(CreateDialect::class)
            ->fillForm(['code' => 'gulf', 'name_en' => 'Gulf again', 'name_ar' => 'الخليجية'])
            ->call('create')
            ->assertHasFormErrors(['code' => 'unique']);
    }

    public function test_admin_can_list_quizzes_and_open_one_for_editing_with_one_based_answer(): void
    {
        $this->seed(DemoSeeder::class);
        $quiz = Quiz::with('questions')->first();

        Livewire::test(ListQuizzes::class)->assertCanSeeTableRecords(Quiz::all());

        // The editor shows the correct option as a 1-based number; storage stays 0-based.
        $component = Livewire::test(EditQuiz::class, ['record' => $quiz->getKey()]);
        $first = array_values($component->get('data.questions'))[0];
        $this->assertSame($quiz->questions->first()->correct_index + 1, (int) $first['correct_index']);
    }
}
