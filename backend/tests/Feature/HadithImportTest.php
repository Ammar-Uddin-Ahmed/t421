<?php

namespace Tests\Feature;

use App\Enums\ContentArea;
use App\Enums\ContentStatus;
use App\Filament\Resources\ContentImports\Pages\ListContentImports;
use App\Filament\Resources\ContentItems\Pages\ListContentItems;
use App\Jobs\ImportHadith;
use App\Models\BoardResolution;
use App\Models\ContentImport;
use App\Models\ContentItem;
use App\Models\ContentSource;
use App\Models\User;
use App\Services\HadithImporter;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

/**
 * Bulk hadith import (F-063, ground rule 3): hadith come only from an approved, licensed collection, are copied exactly,
 * keep their reference and grade, and still need the scholars' approval. Every fixture is clearly fake test text.
 */
class HadithImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->admin()->create();
    }

    private function importer(): HadithImporter
    {
        return app(HadithImporter::class);
    }

    private function collection(bool $usable = true, string $kind = 'hadith_collection'): ContentSource
    {
        $source = ContentSource::query()->create(['kind' => $kind, 'name' => 'TEST Collection', 'attribution' => 'TEST attribution']);
        if ($usable) {
            $resolution = BoardResolution::query()->forceCreate(['reference' => 'TEST-'.$source->id, 'kind' => 'sources', 'title' => 'TEST', 'summary' => 'TEST', 'decided_on' => now()->toDateString(), 'votes' => ['for' => []], 'minutes_reference' => 'TEST']);
            $source->forceFill(['status' => 'approved', 'board_resolution_id' => $resolution->id, 'licence_confirmed_at' => now()])->save();
        }

        return $source;
    }

    private function file(string $contents, string $name = 'hadith.csv'): string
    {
        $path = 'content-imports/'.uniqid().'-'.$name;
        Storage::disk('local')->put($path, $contents);

        return $path;
    }

    private function import(ContentSource $source, string $contents, string $name = 'hadith.csv', bool $submit = true, ?string $app = 'quran'): ContentImport
    {
        return $this->importer()->start($this->admin, $source->id, $this->file($contents, $name), $name, $app, $submit)->fresh();
    }

    private const CSV = "reference,title_en,text_ar,text_en,text_ur,grade,grading_authority\n"
        ."TEST 1,TEST first,نص تجريبي أول,\"TEST text one, with a comma\",آزمائشی متن,Sahih,TEST authority\n"
        ."TEST 2,,نص تجريبي ثان,TEST text two,,Hasan,TEST authority\n";

    public function test_each_row_becomes_a_hadith_draft_with_its_reference_and_grade_and_goes_to_review(): void
    {
        $source = $this->collection();

        $import = $this->import($source, self::CSV);

        $this->assertSame(ContentImport::STATUS_DONE, $import->status);
        $this->assertSame([2, 2, 0, 0], [$import->total_rows, $import->created_count, $import->skipped_count, $import->failed_count]);
        $first = ContentItem::query()->where('source_locator', 'TEST 1')->sole();
        $this->assertSame(ContentArea::Hadith, $first->area);
        $this->assertSame(ContentStatus::InReview, $first->status);
        $this->assertSame('quran', $first->app);
        $this->assertSame($source->id, $first->content_source_id);
        $this->assertSame($import->id, $first->content_import_id);
        $this->assertSame(['Sahih', 'TEST authority'], [$first->hadith_grade, $first->grading_authority]);
        $this->assertSame(['ar' => 'نص تجريبي أول', 'en' => 'TEST text one, with a comma', 'ur' => 'آزمائشی متن'], $first->body, 'The text is copied exactly.');
        $this->assertSame($this->admin->id, $first->created_by);
        $this->assertSame('TEST Collection TEST 2', ContentItem::query()->where('source_locator', 'TEST 2')->sole()->title_en);
        $this->assertDatabaseHas('audit_logs', ['action' => 'content.submitted', 'subject_id' => $first->id]);
        $this->assertNull($import->file_path);
        $this->assertSame([], Storage::disk('local')->allFiles('content-imports'), 'The uploaded file is deleted after the import.');
    }

    public function test_imported_hadith_still_need_two_scholar_approvals_and_can_stay_as_drafts(): void
    {
        $import = $this->import($this->collection(), self::CSV, submit: false);

        $this->assertSame(2, ContentItem::query()->where('content_import_id', $import->id)->where('status', ContentStatus::Draft)->count());
        $this->assertSame(0, ContentItem::query()->published()->count());
    }

    public function test_rows_with_problems_are_reported_and_the_rest_are_imported(): void
    {
        $csv = "Reference;Text AR;Grade;Grading Authority\n"
            ."TEST 1;نص;Sahih;TEST authority\n"
            .";نص;Sahih;TEST authority\n"
            ."TEST 3;;Sahih;TEST authority\n"
            ."TEST 4;نص;;TEST authority\n"
            ."TEST 5;نص;Sahih;\n"
            .'TEST 6;نص;'.str_repeat('x', 256).";TEST authority\n";

        $import = $this->import($this->collection(), $csv);

        $this->assertSame([6, 1, 5], [$import->total_rows, $import->created_count, $import->failed_count]);
        $this->assertSame(
            [[3, 'missing_reference'], [4, 'missing_text'], [5, 'missing_grade'], [6, 'missing_authority'], [7, 'too_long']],
            collect($import->row_errors)->map(fn (array $e): array => [$e['row'], $e['code']])->all(),
        );
    }

    public function test_uploading_the_same_file_again_skips_hadith_already_imported(): void
    {
        $source = $this->collection();
        $this->import($source, self::CSV);

        $again = $this->import($source, self::CSV."TEST 3,,نص تجريبي,,,Sahih,TEST authority\n"."test  1,,نص مكرر,,,Sahih,TEST authority\n");

        $this->assertSame([4, 1, 3], [$again->total_rows, $again->created_count, $again->skipped_count]);
        $this->assertSame(3, ContentItem::query()->where('content_source_id', $source->id)->count());
    }

    public function test_a_file_can_be_filed_under_another_area(): void
    {
        $import = $this->importer()->start($this->admin, $this->collection()->id, $this->file(self::CSV), 'duas.csv', null, true, ContentArea::DuaAdhkar)->fresh();

        $this->assertSame(2, ContentItem::query()->where('content_import_id', $import->id)->where('area', ContentArea::DuaAdhkar)->count());
    }

    public function test_a_json_file_works_like_a_csv(): void
    {
        $json = json_encode([
            ['reference' => 'TEST J1', 'text_ar' => 'نص', 'grade' => 'Sahih', 'grading_authority' => 'TEST authority'],
            ['reference' => 'TEST J2', 'text_en' => 'TEST text', 'grade' => 'Hasan', 'grading_authority' => 'TEST authority'],
        ], JSON_UNESCAPED_UNICODE);

        $import = $this->import($this->collection(), $json, 'hadith.json');

        $this->assertSame([2, 2], [$import->total_rows, $import->created_count]);
    }

    public function test_only_an_approved_licensed_hadith_collection_can_be_imported_from(): void
    {
        foreach ([$this->collection(usable: false), $this->collection(kind: 'book')] as $source) {
            try {
                $this->import($source, self::CSV);
                $this->fail('An unusable source was accepted.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('content_source_id', $e->errors());
            }
        }
        $this->assertSame(0, ContentImport::query()->count());
    }

    public function test_a_collection_that_loses_its_approval_before_the_job_runs_imports_nothing(): void
    {
        Queue::fake();
        $source = $this->collection();
        $import = $this->import($source, self::CSV);
        $source->forceFill(['status' => 'withdrawn'])->save();

        $this->importer()->run($import);

        $this->assertSame([ContentImport::STATUS_FAILED, 'source_unusable'], [$import->fresh()->status, $import->fresh()->error]);
        $this->assertSame(0, ContentItem::query()->count());
    }

    public function test_files_that_cannot_be_read_fail_with_a_reason(): void
    {
        $source = $this->collection();

        $this->assertSame('missing_columns', $this->import($source, "text_ar,grade\nنص,Sahih\n")->error);
        $this->assertSame('no_rows', $this->import($source, "reference,text_ar,grade,grading_authority\n")->error);
        $this->assertSame('invalid_json', $this->import($source, '{"reference": "x"}', 'bad.json')->error);
        $this->assertSame('not_utf8', $this->import($source, "reference,text_ar,grade,grading_authority\nTEST,\xE9\xFF,Sahih,TEST\n")->error);
        $this->assertSame(0, ContentItem::query()->count());
    }

    public function test_a_failed_job_marks_the_import_failed(): void
    {
        Queue::fake();
        $import = $this->import($this->collection(), self::CSV);

        (new ImportHadith($import))->failed(new RuntimeException('TEST'));

        $this->assertSame([ContentImport::STATUS_FAILED, 'job:failed'], [$import->fresh()->status, $import->fresh()->error]);
    }

    public function test_admin_imports_a_file_from_religious_content_and_sees_the_results(): void
    {
        $source = $this->collection();
        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ListContentItems::class)
            ->callAction('import_hadith', [
                'content_source_id' => $source->id,
                'file' => UploadedFile::fake()->createWithContent('bukhari-test.csv', self::CSV."TEST 3,,,,,Sahih,TEST authority\n"),
                'app' => 'quran',
                'submit_for_review' => true,
            ])
            ->assertHasNoActionErrors()
            ->assertNotified(__('content_imports.queued'));

        $import = ContentImport::query()->sole();
        $this->assertSame('bukhari-test.csv', $import->file_name);
        $this->assertSame([2, 1], [$import->created_count, $import->failed_count]);

        Livewire::test(ListContentImports::class)
            ->assertSee('bukhari-test.csv')
            ->assertSee(__('content_imports.statuses.done'))
            ->mountTableAction('problems', $import)
            ->assertMountedActionModalSee(__('content_imports.row_errors.missing_text'));
        $this->get('/admin/content-imports')->assertOk();
    }
}
