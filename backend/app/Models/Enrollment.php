<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use App\Services\CertificateService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Enrollment extends Model
{
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'enrolled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function completedLessons(): BelongsToMany
    {
        return $this->belongsToMany(Lesson::class, 'lesson_progress')->withPivot('completed_at');
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, [EnrollmentStatus::Active, EnrollmentStatus::Completed], true);
    }

    public function recalculateProgress(): void
    {
        $total = $this->course->lessons()->count();
        $done = $this->completedLessons()->count();
        $this->progress_percent = $total > 0 ? (int) round($done / $total * 100) : 0;
        $this->save();

        app(CertificateService::class)->issueIfEligible($this);
    }
}
