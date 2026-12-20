<?php

namespace App\Models;

use App\Enums\CohortAudience;
use App\Enums\CohortStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\Gender;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Cohort extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    /** Mirrors the column defaults so freshly created models are complete without a refresh. */
    protected $attributes = [
        'session_minutes' => 60,
        'timezone' => 'Asia/Riyadh',
        'capacity' => 20,
        'status' => 'open',
        'audience' => 'mixed',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'status' => CohortStatus::class,
            'audience' => CohortAudience::class,
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** F-072: the institution this cohort runs for, if any. */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /** F-112: the academic year and grade programme of this classroom, for institution cohorts. */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function gradeProgramme(): BelongsTo
    {
        return $this->belongsTo(GradeProgramme::class);
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function activeEnrollments(): HasMany
    {
        return $this->enrollments()->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Completed]);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class)->latest('due_at');
    }

    public function liveSessions(): HasMany
    {
        return $this->hasMany(LiveSession::class)->orderBy('starts_at');
    }

    public function conversation(): HasOne
    {
        return $this->hasOne(Conversation::class)->where('type', 'cohort');
    }

    public function seatsLeft(): int
    {
        return max(0, $this->capacity - $this->activeEnrollments()->count());
    }

    /** F-076: a men-only or women-only group admits only learners who said they belong to it. */
    public function admits(User $user): bool
    {
        return match ($this->audience) {
            CohortAudience::Mixed, null => true,
            CohortAudience::Men => $user->studentProfile?->gender === Gender::Male,
            CohortAudience::Women => $user->studentProfile?->gender === Gender::Female,
        };
    }

    public function isEnrollable(): bool
    {
        return $this->status === CohortStatus::Open && $this->seatsLeft() > 0;
    }

    public function weekdayName(): string
    {
        return Carbon::now()->startOfWeek(CarbonInterface::SUNDAY)
            ->addDays($this->weekly_day)
            ->locale(app()->getLocale())
            ->dayName;
    }

    public function scheduleLabel(): string
    {
        return $this->weekdayName().' · '.Carbon::parse($this->weekly_time)->format('H:i').' ('.$this->timezone.')';
    }
}
