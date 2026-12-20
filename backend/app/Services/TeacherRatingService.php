<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\ExpertBooking;
use App\Models\LiveSession;
use App\Models\SessionAttendance;
use App\Models\TeacherRating;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * F-111 teacher and scholar evaluation. A learner may rate a teacher once per thing they took part in: a live class they
 * attended, an assignment the teacher graded, or an expert session that took place. Stars count at once. Written comments
 * wait for a moderator; child accounts give stars only (no free text from children). Teachers see averages and approved
 * comments without learner names; administrators see everything and can hide a rating.
 */
class TeacherRatingService
{
    public const COMMENT_MAX = 600;

    /**
     * Things the learner can still rate, newest first.
     *
     * @return list<array{subject_type: string, subject_id: int, teacher_id: int, teacher: string, title: string, at: string}>
     */
    public function pending(User $learner): array
    {
        $rated = TeacherRating::query()->where('learner_id', $learner->id)->get(['subject_type', 'subject_id'])
            ->map(fn (TeacherRating $r): string => $r->subject_type.':'.$r->subject_id)->all();

        $items = collect();

        SessionAttendance::query()->where('user_id', $learner->id)->with('liveSession.tutor')->latest('joined_at')->limit(20)->get()
            ->each(function (SessionAttendance $a) use ($items): void {
                $session = $a->liveSession;
                if ($session?->tutor) {
                    $items->push(['subject_type' => TeacherRating::SUBJECT_LIVE_SESSION, 'subject_id' => $session->id, 'teacher_id' => $session->tutor->id,
                        'teacher' => $session->tutor->name, 'title' => $session->title, 'at' => $session->starts_at->toIso8601String()]);
                }
            });

        AssignmentSubmission::query()->where('user_id', $learner->id)->whereNotNull('graded_at')->whereNotNull('graded_by')
            ->with(['assignment', 'grader'])->latest('graded_at')->limit(20)->get()
            ->each(function (AssignmentSubmission $s) use ($items): void {
                if ($s->grader && $s->assignment) {
                    $items->push(['subject_type' => TeacherRating::SUBJECT_ASSIGNMENT, 'subject_id' => $s->assignment_id, 'teacher_id' => $s->grader->id,
                        'teacher' => $s->grader->name, 'title' => $s->assignment->title, 'at' => $s->graded_at->toIso8601String()]);
                }
            });

        ExpertBooking::query()->where('learner_id', $learner->id)->where('status', ExpertBooking::CONFIRMED)
            ->with('slot.expert')->latest()->limit(20)->get()
            ->each(function (ExpertBooking $b) use ($items): void {
                if ($b->slot?->expert && $b->slot->starts_at->isPast()) {
                    $items->push(['subject_type' => TeacherRating::SUBJECT_EXPERT_BOOKING, 'subject_id' => $b->id, 'teacher_id' => $b->slot->expert->id,
                        'teacher' => $b->slot->expert->name, 'title' => $b->topic, 'at' => $b->slot->starts_at->toIso8601String()]);
                }
            });

        return $items->reject(fn (array $i): bool => in_array($i['subject_type'].':'.$i['subject_id'], $rated, true))
            ->sortByDesc('at')->values()->all();
    }

    /** Saves the learner's rating. The teacher comes from the record, never from the request. */
    public function rate(User $learner, string $subjectType, int $subjectId, int $stars, ?string $comment): TeacherRating
    {
        if ($stars < 1 || $stars > 5) {
            throw ValidationException::withMessages(['stars' => __('Choose between 1 and 5 stars.')]);
        }

        $teacherId = $this->teacherFor($learner, $subjectType, $subjectId);
        if ($teacherId === null) {
            throw ValidationException::withMessages(['subject_id' => __('You can only rate a class, assignment or session you took part in.')]);
        }

        $comment = trim((string) $comment);
        if ($comment !== '' && $learner->isMinor()) {
            // Children give stars only: no free text from child accounts.
            $comment = '';
        }
        if (mb_strlen($comment) > self::COMMENT_MAX) {
            throw ValidationException::withMessages(['comment' => __('Keep your comment under :max characters.', ['max' => self::COMMENT_MAX])]);
        }

        $exists = TeacherRating::query()->where('learner_id', $learner->id)->where('subject_type', $subjectType)->where('subject_id', $subjectId)->exists();
        if ($exists) {
            throw ValidationException::withMessages(['subject_id' => __('You have already rated this.')]);
        }

        return TeacherRating::query()->create([
            'learner_id' => $learner->id,
            'teacher_id' => $teacherId,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'stars' => $stars,
            'comment' => $comment === '' ? null : $comment,
            // Stars alone need no moderation.
            'status' => $comment === '' ? TeacherRating::APPROVED : TeacherRating::PENDING,
        ]);
    }

    /** Approve or hide a rating (administrators). */
    public function moderate(TeacherRating $rating, User $moderator, string $status): TeacherRating
    {
        if (! in_array($status, [TeacherRating::APPROVED, TeacherRating::HIDDEN], true)) {
            throw ValidationException::withMessages(['status' => __('Unknown status.')]);
        }

        $rating->forceFill(['status' => $status, 'moderated_by' => $moderator->id, 'moderated_at' => now()])->save();

        return $rating;
    }

    /**
     * What a teacher sees about themselves: averages and approved comments, no learner names.
     *
     * @return array{count: int, average: ?float, by_subject: array<string, array{count: int, average: float}>, comments: list<array{stars: int, comment: string, subject_type: string, at: string}>}
     */
    public function summaryFor(User $teacher): array
    {
        $rows = TeacherRating::query()->counted()->where('teacher_id', $teacher->id)
            ->groupBy('subject_type')->selectRaw('subject_type, COUNT(*) as n, AVG(stars) as avg_stars')->get();
        $count = (int) $rows->sum('n');

        return [
            'count' => $count,
            'average' => $count === 0 ? null : round($rows->sum(fn ($r) => $r->avg_stars * $r->n) / $count, 2),
            'by_subject' => $rows->mapWithKeys(fn ($r) => [$r->subject_type => ['count' => (int) $r->n, 'average' => round((float) $r->avg_stars, 2)]])->all(),
            'comments' => TeacherRating::query()->where('teacher_id', $teacher->id)->where('status', TeacherRating::APPROVED)->whereNotNull('comment')
                ->latest()->limit(20)->get()
                ->map(fn (TeacherRating $r): array => ['stars' => $r->stars, 'comment' => (string) $r->comment, 'subject_type' => $r->subject_type, 'at' => $r->created_at->toIso8601String()])->all(),
        ];
    }

    /**
     * Averages per teacher for the admin overview.
     *
     * @return Collection<int, object{teacher_id: int, name: string, ratings: int, average: float, pending: int}>
     */
    public function leaderboardForAdmins(): Collection
    {
        return DB::table('teacher_ratings')->join('users', 'users.id', '=', 'teacher_ratings.teacher_id')
            ->where('teacher_ratings.status', '!=', TeacherRating::HIDDEN)
            ->groupBy('teacher_ratings.teacher_id', 'users.name')
            ->selectRaw("teacher_ratings.teacher_id, users.name, COUNT(*) as ratings, ROUND(AVG(teacher_ratings.stars), 2) as average, SUM(CASE WHEN teacher_ratings.status = 'pending' THEN 1 ELSE 0 END) as pending")
            ->orderByDesc('ratings')->get();
    }

    /** The teacher of something the learner took part in, or null when the learner cannot rate it. */
    private function teacherFor(User $learner, string $subjectType, int $subjectId): ?int
    {
        return match ($subjectType) {
            TeacherRating::SUBJECT_LIVE_SESSION => SessionAttendance::query()->where('user_id', $learner->id)->where('live_session_id', $subjectId)->exists()
                ? LiveSession::query()->whereKey($subjectId)->value('tutor_id') : null,
            TeacherRating::SUBJECT_ASSIGNMENT => AssignmentSubmission::query()->where('user_id', $learner->id)->where('assignment_id', $subjectId)
                ->whereNotNull('graded_at')->value('graded_by'),
            TeacherRating::SUBJECT_EXPERT_BOOKING => ($booking = ExpertBooking::query()->whereKey($subjectId)->where('learner_id', $learner->id)
                ->where('status', ExpertBooking::CONFIRMED)->with('slot')->first()) && $booking->slot->starts_at->isPast() ? $booking->slot->expert_id : null,
            default => null,
        };
    }
}
