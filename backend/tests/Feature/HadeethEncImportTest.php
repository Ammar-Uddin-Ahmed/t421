<?php

namespace Tests\Feature;

use App\Enums\ContentArea;
use App\Enums\ContentStatus;
use App\Filament\Resources\ContentImports\Pages\ListContentImports;
use App\Models\BoardResolution;
use App\Models\ContentImport;
use App\Models\ContentItem;
use App\Models\ContentSource;
use App\Models\User;
use App\Services\Ai\RetrievedSource;
use App\Services\Ai\SourceRetriever;
use App\Services\HadithImporter;
use App\Services\QuranStudyService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Hadith fetched from the HadeethEnc API (F-063, ground rule 3): the texts, grade and attribution are copied unchanged
 * and credited, the explanation is kept for the page and the AI tutor, and scholars still approve each one. HadeethEnc is
 * faked: no test calls the real site, and every value is clearly test text.
 */
class HadeethEncImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ContentSource $source;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->source = ContentSource::query()->create(['kind' => 'hadith_collection', 'name' => 'HadeethEnc TEST', 'attribution' => 'TEST: HadeethEnc.com']);
        $resolution = BoardResolution::query()->forceCreate(['reference' => 'TEST-HE', 'kind' => 'sources', 'title' => 'TEST', 'summary' => 'TEST', 'decided_on' => now()->toDateString(), 'votes' => ['for' => []], 'minutes_reference' => 'TEST']);
        $this->source->forceFill(['status' => 'approved', 'board_resolution_id' => $resolution->id, 'licence_confirmed_at' => now()])->save();
    }

    /** @param  list<int>  $missing  hadith ids HadeethEnc fails to return */
    private function fakeHadeethEnc(array $missing = [], bool $down = false): void
    {
        Http::fake(function (Request $request) use ($missing, $down) {
            if ($down) {
                return Http::response('down', 503);
            }
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            $language = $query['language'] ?? 'en';

            return match (true) {
                str_contains($request->url(), 'categories/list') => Http::response([
                    ['id' => '5', 'title' => 'TEST Manners', 'hadeeths_count' => '2', 'parent_id' => null],
                    ['id' => '318', 'title' => 'TEST Patience', 'hadeeths_count' => '2', 'parent_id' => '5'],
                ]),
                str_contains($request->url(), 'hadeeths/list') => Http::response([
                    'data' => [['id' => '101', 'title' => 'TEST'], ['id' => '102', 'title' => 'TEST']],
                    'meta' => ['current_page' => '1', 'last_page' => 1, 'total_items' => 2, 'per_page' => '100'],
                ]),
                str_contains($request->url(), 'hadeeths/one') && in_array((int) $query['id'], $missing, true) => Http::response(['message' => 'not found'], 404),
                str_contains($request->url(), 'hadeeths/one') && $language === 'ur' && (int) $query['id'] === 102 => Http::response(['message' => 'no translation'], 404),
                str_contains($request->url(), 'hadeeths/one') => Http::response([
                    'id' => (string) $query['id'],
                    'title' => "TEST title {$query['id']} ({$language})",
                    'hadeeth' => "TEST hadith text {$query['id']} ({$language})\r\nsecond line",
                    'attribution' => $language === 'en' ? 'TEST agreed upon' : 'TEST متفق عليه',
                    'grade' => $language === 'en' ? 'TEST Authentic' : 'TEST صحيح',
                    'explanation' => "TEST explanation about steadfastness, gratitude and forbearance {$query['id']} ({$language})",
                    'hints' => ["TEST lesson one ({$language})", "TEST lesson two ({$language})"],
                    'reference' => $language === 'ar' ? 'TEST صحيح البخاري (1)' : null,
                ]),
                default => Http::response([], 404),
            };
        });
    }

    private function fetch(int $limit = 10): ContentImport
    {
        return app(HadithImporter::class)->startFetch($this->admin, $this->source->id, 318, $limit, 'quran', true)->fresh();
    }

    public function test_hadith_are_fetched_in_three_languages_unchanged_with_grade_explanation_and_credit(): void
    {
        $this->fakeHadeethEnc();

        $import = $this->fetch();

        $this->assertSame([ContentImport::STATUS_DONE, 2, 2, 0], [$import->status, $import->total_rows, $import->created_count, $import->failed_count]);
        $this->assertSame('HadeethEnc: TEST Manners › TEST Patience (2)', $import->file_name);
        $item = ContentItem::query()->where('source_locator', 'HadeethEnc 101')->sole();
        $this->assertSame([ContentArea::Hadith, ContentStatus::InReview, 'quran'], [$item->area, $item->status, $item->app]);
        $this->assertSame('TEST title 101 (en)', $item->title_en);
        $this->assertSame('TEST title 101 (ar)', $item->title_ar);
        $this->assertSame("TEST hadith text 101 (ar)\nsecond line", $item->body['ar']);
        $this->assertSame("TEST hadith text 101 (en)\nsecond line", $item->body['en']);
        $this->assertSame("TEST hadith text 101 (ur)\nsecond line", $item->body['ur']);
        $this->assertSame(['TEST Authentic', 'HadeethEnc.com · TEST agreed upon'], [$item->hadith_grade, $item->grading_authority]);
        $this->assertSame('TEST explanation about steadfastness, gratitude and forbearance 101 (en)', $item->body['explanation']['en']);
        $this->assertSame(['TEST lesson one (ur)', 'TEST lesson two (ur)'], $item->body['hints']['ur']);
        $this->assertSame('TEST صحيح البخاري (1)', $item->body['reference_detail']);
        $this->assertSame('https://hadeethenc.com/en/browse/hadith/101', $item->body['hadeethenc']['url']);
        $this->assertArrayNotHasKey('ur', ContentItem::query()->where('source_locator', 'HadeethEnc 102')->sole()->body, 'A language HadeethEnc has not translated is left out.');
    }

    public function test_fetching_again_skips_hadith_already_fetched(): void
    {
        $this->fakeHadeethEnc();
        $this->fetch();

        $again = $this->fetch();

        $this->assertSame([0, 2], [$again->created_count, $again->skipped_count]);
        $this->assertSame(2, ContentItem::query()->count());
    }

    public function test_a_hadith_that_cannot_be_fetched_is_reported_and_the_rest_are_imported(): void
    {
        $this->fakeHadeethEnc(missing: [102]);

        $import = $this->fetch();

        $this->assertSame([2, 1, 1], [$import->total_rows, $import->created_count, $import->failed_count]);
        $this->assertSame(['HadeethEnc 102', 'unavailable'], [$import->row_errors[0]['reference'], $import->row_errors[0]['code']]);
    }

    public function test_when_hadeethenc_is_down_nothing_is_started(): void
    {
        $this->fakeHadeethEnc(down: true);

        try {
            $this->fetch();
            $this->fail('A fetch started while HadeethEnc was down.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('category_id', $e->errors());
        }
        $this->assertSame(0, ContentImport::query()->count());
    }

    public function test_only_an_approved_source_and_a_sensible_number_are_accepted(): void
    {
        $this->fakeHadeethEnc();
        $unapproved = ContentSource::query()->create(['kind' => 'hadith_collection', 'name' => 'TEST unapproved', 'attribution' => 'TEST']);

        foreach ([[$unapproved->id, 10, 'content_source_id'], [$this->source->id, 0, 'limit'], [$this->source->id, HadithImporter::MAX_FETCH + 1, 'limit']] as [$sourceId, $limit, $field]) {
            try {
                app(HadithImporter::class)->startFetch($this->admin, $sourceId, 318, $limit, null, true);
                $this->fail("Accepted {$field}.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($field, $e->errors());
            }
        }
    }

    public function test_the_published_page_shows_the_explanation_lessons_references_and_credit_in_the_readers_language(): void
    {
        $this->fakeHadeethEnc();
        $this->fetch();
        $item = ContentItem::query()->where('source_locator', 'HadeethEnc 101')->sole();
        $item->forceFill(['status' => 'published', 'published_at' => now()])->save();
        config(['lisan.features.religious_content' => true]);
        $this->actingAs(User::factory()->student()->create());

        $this->get("/content/{$item->id}")->assertOk()
            ->assertSee('TEST explanation about steadfastness, gratitude and forbearance 101 (en)')
            ->assertSee('TEST lesson two (en)')
            ->assertSee('TEST صحيح البخاري (1)')
            ->assertSee('https://hadeethenc.com/en/browse/hadith/101', false);
        $this->get("/content/{$item->id}?lang=ar")->assertOk()->assertSee('TEST explanation about steadfastness, gratitude and forbearance 101 (ar)');
    }

    public function test_the_ai_tutor_finds_a_hadith_by_its_explanation_and_receives_the_explanation(): void
    {
        $this->fakeHadeethEnc();
        $this->fetch();
        ContentItem::query()->update(['status' => 'published', 'published_at' => now()]);

        $sources = app(SourceRetriever::class)->retrieve('Steadfastness, gratitude and forbearance?', 'quran');

        $this->assertNotEmpty($sources, 'These words are only in the explanation, not in the hadith text or title.');
        $this->assertSame('TEST explanation about steadfastness, gratitude and forbearance 101 (en)', $sources->first(fn (RetrievedSource $s): bool => $s->locator === 'HadeethEnc 101')->texts['explanation en']);
    }

    public function test_hadith_fetched_as_duas_appear_in_the_duas_section_with_their_grade(): void
    {
        $this->fakeHadeethEnc();
        config(['lisan.features.religious_content' => true]);

        $import = app(HadithImporter::class)->startFetch($this->admin, $this->source->id, 318, 10, null, true, ContentArea::DuaAdhkar)->fresh();

        $this->assertSame([2, 'dua_adhkar'], [$import->created_count, $import->options['area']]);
        $item = ContentItem::query()->where('source_locator', 'HadeethEnc 101')->sole();
        $this->assertSame([ContentArea::DuaAdhkar, 'TEST Authentic', ContentStatus::InReview], [$item->area, $item->hadith_grade, $item->status]);
        ContentItem::query()->update(['status' => 'published', 'published_at' => now()]);

        $duas = collect(app(QuranStudyService::class)->adhkar(null))->keyBy('citation');
        $this->assertSame("TEST hadith text 101 (ar)\nsecond line", $duas['HadeethEnc 101']['arabic']);
        $this->assertSame("TEST hadith text 101 (en)\nsecond line", $duas['HadeethEnc 101']['meaning']);
    }

    public function test_hadith_can_be_filed_under_seerah_character_or_beliefs_but_not_fiqh_or_worship(): void
    {
        $this->fakeHadeethEnc();

        foreach ([ContentArea::Seerah, ContentArea::Akhlaq, ContentArea::Aqidah] as $area) {
            $this->assertSame($area->value, app(HadithImporter::class)->startFetch($this->admin, $this->source->id, 318, 1, null, false, $area)->options['area']);
        }
        foreach ([ContentArea::Fiqh, ContentArea::Worship, ContentArea::Translation] as $area) {
            try {
                app(HadithImporter::class)->startFetch($this->admin, $this->source->id, 318, 1, null, false, $area);
                $this->fail("{$area->value} was accepted.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('area', $e->errors());
            }
        }
    }

    public function test_admin_fetches_from_the_hadith_imports_page(): void
    {
        $this->fakeHadeethEnc();
        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ListContentImports::class)
            ->callAction('fetch_hadeethenc', ['content_source_id' => $this->source->id, 'category_id' => 318, 'limit' => 5, 'area' => 'seerah', 'app' => null, 'submit_for_review' => true])
            ->assertHasNoActionErrors()
            ->assertNotified(__('content_imports.fetch_queued'));

        $this->assertSame(2, ContentImport::query()->sole()->created_count);
        $this->assertSame(2, ContentItem::query()->where('area', ContentArea::Seerah)->count());
        Livewire::test(ListContentImports::class)->assertSee('HadeethEnc: TEST Manners › TEST Patience (2)');
    }
}
