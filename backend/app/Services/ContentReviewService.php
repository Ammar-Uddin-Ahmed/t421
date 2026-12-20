<?php

namespace App\Services;

use App\Enums\ContentArea;
use App\Enums\ContentStatus;
use App\Enums\Madhhab;
use App\Models\AuditLog;
use App\Models\ContentApproval;
use App\Models\ContentItem;
use App\Models\ContentReport;
use App\Models\ContentSource;
use App\Models\QuranAyah;
use App\Models\ScholarProfile;
use App\Models\User;
use App\Services\Ai\ContentDrafter;
use App\Services\Ai\StoryIllustrator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The scholar approval workflow for religious content (F-063) and the rules that guard publishing:
 * - sources (F-039, ground rule 3): areas such as translation, tafsir, recitation and hadith take content only from a
 *   board-approved source whose licence is confirmed in writing; hadith carries its grade and grading authority;
 * - schools (F-058A): fiqh and worship show all four Sunni schools side by side; Ja'fari content is blocked until a
 *   verified Ja'fari scholar sits on the board;
 * - depictions (F-099): items that depict a prophet or companion are never published unless the board allows it;
 * - approvals: verified scholars with the area's specialisation, not the author, on the current version; any edit makes
 *   a new version that needs fresh approval;
 * - corrections (F-066): an accepted error report withdraws the item until a corrected version is approved.
 * Every step is written to the audit log.
 */
class ContentReviewService
{
    /** @param  array<string, mixed>  $data */
    public function create(array $data, User $author): ContentItem
    {
        $data = $this->normaliseVerseReference($data);

        return DB::transaction(function () use ($data, $author): ContentItem {
            $item = ContentItem::query()->create([...$data, 'created_by' => $author->id]);
            $this->snapshot($item, $author, 'Created');
            AuditLog::record($author, 'content.created', $item, ['area' => $item->area->value]);

            return $item;
        });
    }

    /**
     * Edit content. Every edit is a new version: the item leaves publication (if it was published) and needs fresh
     * approval, because the scholars approved the old wording, not the new one.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(ContentItem $item, array $data, User $editor, string $changeNote): ContentItem
    {
        $data = $this->normaliseVerseReference([...$item->only(['area', 'source_locator']), ...$data]);
        // The edit form holds only the texts; keep the rest of the body (Urdu, quiz, references of an AI draft).
        if (isset($data['body']) && is_array($data['body']) && is_array($item->body)) {
            $data['body'] = [...$item->body, ...$data['body']];
        }

        return DB::transaction(function () use ($item, $data, $editor, $changeNote): ContentItem {
            $item->fill($data);
            $item->forceFill([
                'version' => $item->version + 1,
                'status' => ContentStatus::Draft,
                'published_at' => null,
                'published_by' => null,
                'submitted_at' => null,
            ])->save();
            $this->snapshot($item, $editor, $changeNote);
            AuditLog::record($editor, 'content.edited', $item, ['version' => $item->version, 'note' => $changeNote]);

            return $item;
        });
    }

    /** Send the current version to the scholars' review queue after checking the source, grade and school rules. */
    public function submit(ContentItem $item, User $actor): ContentItem
    {
        $this->assertStatus($item, [ContentStatus::Draft, ContentStatus::ChangesRequested, ContentStatus::Withdrawn]);
        if (StoryIllustrator::isDrawing($item)) {
            throw ValidationException::withMessages(['pictures' => __('ai_drafts.pictures.wait')]);
        }
        $this->assertSourceRules($item);
        $this->assertSchoolRules($item);
        $this->normaliseVerseReference($item->only(['area', 'source_locator']));
        $this->assertAiChecks($item);

        $item->forceFill(['status' => ContentStatus::InReview, 'submitted_at' => now()])->save();
        AuditLog::record($actor, 'content.submitted', $item, ['version' => $item->version]);

        return $item;
    }

    /** A scholar's decision on the current version: approve, changes or reject. */
    public function review(ContentItem $item, User $scholarUser, string $decision, ?string $note = null, ?Madhhab $school = null): ContentApproval
    {
        $scholar = $scholarUser->scholarProfile;
        $this->assertStatus($item, [ContentStatus::InReview, ContentStatus::Approved]);

        if (! $scholar?->isVerified()) {
            throw ValidationException::withMessages(['scholar' => __('Only a verified scholar can review religious content.')]);
        }
        if (! $scholar->covers($item->area->specialisation())) {
            throw ValidationException::withMessages(['scholar' => __('This scholar does not cover this area.')]);
        }
        if ($item->created_by === $scholarUser->id) {
            throw ValidationException::withMessages(['scholar' => __('Authors cannot review their own content.')]);
        }
        if (! in_array($decision, ['approve', 'changes', 'reject'], true)) {
            throw ValidationException::withMessages(['decision' => __('Unknown decision.')]);
        }
        if ($decision !== 'approve' && blank($note)) {
            throw ValidationException::withMessages(['note' => __('Explain what needs to change.')]);
        }
        if (ContentApproval::query()->where('content_item_id', $item->id)->where('version', $item->version)->where('scholar_profile_id', $scholar->id)->exists()) {
            throw ValidationException::withMessages(['scholar' => __('You have already reviewed this version.')]);
        }
        if ($school !== null && $scholar->madhhab !== $school) {
            throw ValidationException::withMessages(['school' => __('A scholar can only speak for their own school.')]);
        }

        $approval = DB::transaction(function () use ($item, $scholar, $scholarUser, $decision, $note, $school): ContentApproval {
            $approval = ContentApproval::query()->create([
                'content_item_id' => $item->id,
                'version' => $item->version,
                'scholar_profile_id' => $scholar->id,
                'decision' => $decision,
                'note' => $note,
                'school' => ($school ?? ($item->area->showsSchools() ? $scholar->madhhab : null))?->value,
            ]);

            $status = match (true) {
                $decision !== 'approve' => ContentStatus::ChangesRequested,
                $this->approvalsSatisfied($item) => ContentStatus::Approved,
                default => ContentStatus::InReview,
            };
            $item->forceFill(['status' => $status])->save();
            AuditLog::record($scholarUser, 'content.reviewed', $item, ['version' => $item->version, 'decision' => $decision]);

            return $approval;
        });

        // lisan.board.auto_publish: the last approval publishes it. publish() checks every rule again; if one fails the
        // item stays approved for an admin to deal with.
        if ($item->status === ContentStatus::Approved && config('lisan.board.auto_publish')) {
            try {
                $this->publish($item, $scholarUser);
            } catch (ValidationException) {
                // Left approved: an admin sees why when they try to publish.
            }
        }

        return $approval;
    }

    /**
     * An AI draft (F-063) goes to the scholars only when its automatic checks pass on the current text. They run again
     * here because a person may have edited it since it was drafted.
     */
    private function assertAiChecks(ContentItem $item): void
    {
        if (! $item->isAiDraft()) {
            return;
        }

        $report = app(ContentDrafter::class)->recheck($item);
        if (! $report['passed']) {
            $failed = collect($report['results'])->reject(fn (array $r): bool => $r['passed'])->map(fn (array $r): string => __("ai_drafts.checks.{$r['key']}"))->implode(', ');

            throw ValidationException::withMessages(['ai_checks' => __('ai_drafts.errors.checks_failed', ['checks' => $failed])]);
        }
    }

    /** Whether the current version has every approval the rules require. */
    public function approvalsSatisfied(ContentItem $item): bool
    {
        $approvals = ContentApproval::query()
            ->with('scholar.user')
            ->where('content_item_id', $item->id)
            ->where('version', $item->version)
            ->where('decision', 'approve')
            ->get()
            ->filter(fn (ContentApproval $a): bool => (bool) $a->scholar?->isVerified() && $a->scholar->covers($item->area->specialisation()));

        if ($approvals->unique('scholar_profile_id')->count() < (int) config('lisan.board.min_approvals')) {
            return false;
        }

        if ($item->area->showsSchools() && config('lisan.board.approval_per_school')) {
            foreach ((array) $item->schools as $school) {
                if (! $approvals->contains(fn (ContentApproval $a): bool => $a->school === $school && $a->scholar->madhhab?->value === $school)) {
                    return false;
                }
            }
        }

        // A rejection or change request on this version blocks it even if enough others approved.
        return ! ContentApproval::query()->where('content_item_id', $item->id)->where('version', $item->version)->where('decision', '!=', 'approve')->exists();
    }

    /** Publish an approved item. Every rule is checked again here, so nothing can bypass review. */
    public function publish(ContentItem $item, User $actor): ContentItem
    {
        $this->assertStatus($item, [ContentStatus::Approved]);
        $this->assertSourceRules($item);
        $this->assertSchoolRules($item);
        $this->assertDepictionRule($item);
        if (! $this->approvalsSatisfied($item)) {
            throw ValidationException::withMessages(['approvals' => __('This version does not have the scholar approvals it needs.')]);
        }

        $item->forceFill(['status' => ContentStatus::Published, 'published_at' => now(), 'published_by' => $actor->id])->save();
        AuditLog::record($actor, 'content.published', $item, ['version' => $item->version]);

        return $item;
    }

    public function withdraw(ContentItem $item, User $actor, string $reason): ContentItem
    {
        $item->forceFill(['status' => ContentStatus::Withdrawn, 'withdrawn_at' => now(), 'withdrawn_reason' => $reason, 'published_at' => null])->save();
        AuditLog::record($actor, 'content.withdrawn', $item, ['reason' => $reason]);

        return $item;
    }

    /** A learner or teacher reports an error in published content (F-066). */
    public function report(ContentItem $item, ?User $reporter, string $category, string $note): ContentReport
    {
        if ($item->status !== ContentStatus::Published) {
            throw ValidationException::withMessages(['item' => __('Only published content can be reported.')]);
        }

        $report = ContentReport::query()->create([
            'content_item_id' => $item->id,
            'version' => $item->version,
            'reporter_id' => $reporter?->id,
            'category' => $category,
            'note' => trim($note),
        ]);
        AuditLog::record($reporter, 'content.reported', $item, ['report' => $report->id, 'category' => $category]);

        return $report;
    }

    /** A verified scholar decides a report. Accepting it withdraws the item until a corrected version is approved. */
    public function resolveReport(ContentReport $report, User $scholarUser, bool $accept, string $resolution): ContentReport
    {
        if (! $scholarUser->scholarProfile?->isVerified()) {
            throw ValidationException::withMessages(['scholar' => __('Only a verified scholar can decide a content report.')]);
        }

        return DB::transaction(function () use ($report, $scholarUser, $accept, $resolution): ContentReport {
            $report->forceFill(['status' => $accept ? 'accepted' : 'rejected', 'handled_by' => $scholarUser->id, 'handled_at' => now(), 'resolution' => $resolution])->save();
            if ($accept && $report->item->status === ContentStatus::Published) {
                $this->withdraw($report->item, $scholarUser, __('Correction pending (report #:id)', ['id' => $report->id]));
            }
            AuditLog::record($scholarUser, $accept ? 'content.report_accepted' : 'content.report_rejected', $report->item, ['report' => $report->id]);

            return $report;
        });
    }

    private function snapshot(ContentItem $item, User $actor, string $note): void
    {
        $item->versions()->create([
            'version' => $item->version,
            'snapshot' => $item->only(['area', 'title_en', 'title_ar', 'body', 'content_source_id', 'source_locator', 'hadith_grade', 'grading_authority', 'schools', 'audience', 'depicts']),
            'change_note' => $note,
            'created_by' => $actor->id,
        ]);
    }

    /** @param  list<ContentStatus>  $allowed */
    private function assertStatus(ContentItem $item, array $allowed): void
    {
        if (! in_array($item->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => __('This action is not possible while the item is :status.', ['status' => $item->status->getLabel()])]);
        }
    }

    private function assertSourceRules(ContentItem $item): void
    {
        $source = $item->content_source_id ? ContentSource::query()->find($item->content_source_id) : null;

        if ($item->area->fromSourceOnly() && ! $source) {
            throw ValidationException::withMessages(['source' => __('This area takes content only from an approved source.')]);
        }
        if ($source && ! $source->isUsable()) {
            throw ValidationException::withMessages(['source' => __('The source is not usable: it needs board approval and a licence confirmed in writing.')]);
        }
        if ($item->area === ContentArea::Hadith && (blank($item->hadith_grade) || blank($item->grading_authority) || blank($item->source_locator))) {
            throw ValidationException::withMessages(['hadith_grade' => __('A hadith needs its collection reference, grade and grading authority.')]);
        }
    }

    /**
     * A verse of the day is a reference to one ayah of the imported Tanzil text ("2:255"), never typed text (ground
     * rule 3): the reference must exist in the import, and the item keeps no body or source of its own.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normaliseVerseReference(array $data): array
    {
        $area = $data['area'] ?? null;
        $area = $area instanceof ContentArea ? $area : ContentArea::tryFrom((string) $area);
        if ($area !== ContentArea::VerseOfTheDay) {
            return $data;
        }

        $locator = preg_replace('/\s+/', '', (string) ($data['source_locator'] ?? ''));
        if (! preg_match('/^(\d{1,3}):(\d{1,3})$/', $locator, $m)
            || ! QuranAyah::query()->where('surah', (int) $m[1])->where('ayah', (int) $m[2])->exists()) {
            throw ValidationException::withMessages(['source_locator' => __('Give the verse as surah:ayah, for example 2:255, of a verse in the imported Quran text.')]);
        }

        return [...$data, 'source_locator' => ((int) $m[1]).':'.((int) $m[2]), 'body' => ['en' => '', 'ar' => ''], 'content_source_id' => null];
    }

    private function assertSchoolRules(ContentItem $item): void
    {
        $schools = (array) $item->schools;

        if (in_array(Madhhab::Jafari->value, $schools, true) && ! $this->boardHasJafariScholar()) {
            throw ValidationException::withMessages(['schools' => __("Ja'fari content is blocked until a verified Ja'fari scholar sits on the board.")]);
        }
        if ($item->area->showsSchools()) {
            $missing = array_diff(array_map(fn (Madhhab $m): string => $m->value, Madhhab::sunni()), $schools);
            if ($missing !== []) {
                throw ValidationException::withMessages(['schools' => __('Fiqh and worship content shows the four Sunni schools side by side; no single view is presented as universal.')]);
            }
        }
    }

    private function assertDepictionRule(ContentItem $item): void
    {
        if (in_array($item->depicts, ['prophet', 'companion'], true) && ! in_array($item->depicts, (array) config('lisan.board.allow_depiction_of'), true)) {
            throw ValidationException::withMessages(['depicts' => __('Depictions of prophets and companions are not published (board content policy).')]);
        }
    }

    private function boardHasJafariScholar(): bool
    {
        return ScholarProfile::query()
            ->where('madhhab', Madhhab::Jafari->value)
            ->where('verification_status', ScholarProfile::VERIFIED)
            ->whereNotNull('board_role')
            ->exists();
    }
}
