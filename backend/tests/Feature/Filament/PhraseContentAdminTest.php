<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Lessons\Pages\EditLesson;
use App\Filament\Resources\Lessons\RelationManagers\PhrasesRelationManager;
use App\Models\Dialect;
use App\Models\LessonPhrase;
use App\Models\PhraseVariant;
use App\Models\TutorProfile;
use App\Models\User;
use App\Services\PhraseService;
use Database\Seeders\DemoSeeder;
use Database\Seeders\PhraseDemoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PhraseContentAdminTest extends TestCase
{
    use RefreshDatabase;

    private function setUpPhrase(): array
    {
        $this->seed(DemoSeeder::class);
        $this->seed(PhraseDemoSeeder::class);
        Filament::setCurrentPanel('admin');
        $phrase = LessonPhrase::firstOrFail();

        return [$phrase, $phrase->variants()->where('dialect_id', Dialect::where('code', 'gulf')->value('id'))->firstOrFail()];
    }

    private function manager(LessonPhrase $phrase)
    {
        return Livewire::test(PhrasesRelationManager::class, ['ownerRecord' => $phrase->lesson, 'pageClass' => EditLesson::class]);
    }

    public function test_demo_seeder_creates_only_drafts_and_is_idempotent(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(PhraseDemoSeeder::class);
        $this->seed(PhraseDemoSeeder::class);

        $this->assertSame(1, LessonPhrase::count());
        $this->assertSame(3, PhraseVariant::count());
        $this->assertSame(0, PhraseVariant::published()->count());
        $this->assertSame(0, PhraseVariant::whereNotNull('reviewed_by')->count());
    }

    public function test_admin_can_publish_a_variant_as_the_reviewer_and_unpublish_it(): void
    {
        [$phrase, $variant] = $this->setUpPhrase();
        $admin = User::factory()->admin()->create(['name' => 'Amal Hasan']);
        $this->actingAs($admin);

        $this->manager($phrase)
            ->assertCanSeeTableRecords([$phrase])
            ->callTableAction('publishVariant', $phrase, ['variant_id' => $variant->id, 'credential_en' => 'native Gulf speaker', 'credential_ar' => 'متحدث خليجي'])
            ->assertHasNoTableActionErrors();

        $variant->refresh();
        $this->assertSame('published', $variant->status);
        $this->assertSame($admin->id, $variant->reviewed_by);
        $this->assertNotNull($variant->reviewed_at);
        $this->assertSame('native Gulf speaker', $variant->reviewer_credential_en);

        $this->manager($phrase)
            ->callTableAction('unpublishVariant', $phrase, ['variant_id' => $variant->id])
            ->assertHasNoTableActionErrors();

        $this->assertSame('draft', $variant->fresh()->status);
    }

    public function test_non_reviewers_do_not_see_publish_and_cannot_run_it(): void
    {
        [$phrase, $variant] = $this->setUpPhrase();

        foreach ([User::factory()->student()->create(), User::factory()->tutor()->create()] as $user) {
            $this->actingAs($user);

            $this->manager($phrase)
                ->assertTableActionHidden('publishVariant', $phrase)
                ->assertTableActionHidden('unpublishVariant', $phrase);
        }

        $this->assertSame('draft', $variant->fresh()->status);

        $tutor = User::factory()->tutor()->create();
        TutorProfile::updateOrCreate(['user_id' => $tutor->id], ['is_content_reviewer' => true]);
        $this->actingAs($tutor->fresh());
        $this->manager($phrase)->assertTableActionVisible('publishVariant', $phrase);
    }

    public function test_editing_a_published_phrase_in_the_admin_sends_it_back_to_draft_with_a_notice(): void
    {
        [$phrase, $variant] = $this->setUpPhrase();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        app(PhraseService::class)->publish($variant, $admin, 'native Gulf speaker');

        $this->manager($phrase)
            ->callTableAction('edit', $phrase, ['meaning_en' => 'What is the price?'])
            ->assertHasNoTableActionErrors()
            ->assertNotified(__('Editing reviewed content sends it back to draft.'));

        $this->assertSame('draft', $variant->fresh()->status);
        $this->assertNull($variant->fresh()->reviewed_by);
    }
}
