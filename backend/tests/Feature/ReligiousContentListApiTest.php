<?php

namespace Tests\Feature;

use App\Enums\ContentArea;
use App\Enums\ContentStatus;
use App\Models\ContentItem;
use App\Models\ContentSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The mobile religious content list (board tooling): published items only, newest first, in the reader's language,
 * with the filter tab and collection the web page uses, and only while the religious_content switch is on.
 */
class ReligiousContentListApiTest extends TestCase
{
    use RefreshDatabase;

    /** @param  array<string, mixed>  $extra */
    private function item(string $title, ContentArea $area, array $extra = []): ContentItem
    {
        return ContentItem::query()->forceCreate([
            'area' => $area, 'title_en' => $title, 'title_ar' => "TEST-AR {$title}", 'body' => ['en' => "TEST text of {$title}", 'ar' => "TEST-AR text of {$title}"],
            'status' => ContentStatus::Published, 'published_at' => now(), ...$extra,
        ]);
    }

    public function test_learners_get_published_items_newest_first_with_their_tab_and_collection(): void
    {
        $source = ContentSource::query()->create(['kind' => 'hadith_collection', 'name' => 'HadeethEnc – TEST Encyclopedia', 'attribution' => 'TEST']);
        $this->item('TEST OLD REMINDER', ContentArea::Akhlaq, ['published_at' => now()->subDays(3)]);
        $hadith = $this->item('TEST HADITH', ContentArea::Hadith, [
            'content_source_id' => $source->id, 'hadith_grade' => 'TEST Sahih',
            'body' => ['en' => 'TEST hadith text', 'ar' => 'TEST-AR hadith', 'reference_detail' => "TEST line\nصحيح البخاري (1)"],
        ]);
        $dua = $this->item('TEST DUA', ContentArea::DuaAdhkar, ['content_source_id' => $source->id, 'published_at' => now()->subDay()]);
        $this->item('TEST DRAFT', ContentArea::Hadith, ['status' => ContentStatus::Draft, 'published_at' => null]);
        $this->item('TEST VERSE OF THE DAY', ContentArea::VerseOfTheDay);
        $this->item('TEST PRO ONLY', ContentArea::Akhlaq, ['app' => 'pro']);
        $learner = User::factory()->student()->create();
        config(['lisan.features.religious_content' => true]);

        $response = $this->actingAs($learner, 'sanctum')->withHeaders(['X-Lisan-App' => 'quran', 'Accept-Language' => 'en'])->getJson('/api/v1/content')->assertOk();

        $this->assertSame(['TEST HADITH', 'TEST DUA', 'TEST OLD REMINDER'], array_column($response->json('data'), 'title'));
        $response->assertJsonPath('data.0.id', $hadith->id)->assertJsonPath('data.0.group', 'hadith')
            ->assertJsonPath('data.0.collection', 'Sahih al-Bukhari')->assertJsonPath('data.0.grade', 'TEST Sahih')
            ->assertJsonPath('data.0.text', 'TEST hadith text')->assertJsonPath('data.0.arabic', 'TEST-AR hadith')
            ->assertJsonPath('data.1.id', $dua->id)->assertJsonPath('data.1.group', 'dua')->assertJsonPath('data.1.collection', 'HadeethEnc')
            ->assertJsonPath('data.2.group', 'reminder')->assertJsonPath('data.2.area', 'akhlaq');

        $arabic = $this->actingAs($learner, 'sanctum')->withHeaders(['X-Lisan-App' => 'quran', 'Accept-Language' => 'ar'])->getJson('/api/v1/content')->assertOk();
        $arabic->assertJsonPath('data.0.title', 'TEST-AR TEST HADITH')->assertJsonPath('data.0.text', 'TEST-AR hadith')->assertJsonPath('data.0.arabic', null);
    }

    public function test_the_list_is_closed_until_the_switch_is_on_and_needs_a_signed_in_learner(): void
    {
        $this->item('TEST ITEM', ContentArea::Hadith);

        $this->getJson('/api/v1/content')->assertUnauthorized();
        $this->actingAs(User::factory()->student()->create(), 'sanctum')->getJson('/api/v1/content')->assertNotFound();
    }

    public function test_demo_items_are_never_listed_in_production(): void
    {
        config(['lisan.features.religious_content' => true]);
        $this->item('TEST DEMO ITEM', ContentArea::Akhlaq, ['is_demo' => true]);
        $this->item('TEST REAL ITEM', ContentArea::Akhlaq);
        $learner = User::factory()->student()->create();

        $this->actingAs($learner, 'sanctum')->getJson('/api/v1/content')->assertJsonCount(2, 'data');
        $this->app->detectEnvironment(fn (): string => 'production');
        $this->actingAs($learner, 'sanctum')->getJson('/api/v1/content')->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'TEST REAL ITEM');
    }
}
