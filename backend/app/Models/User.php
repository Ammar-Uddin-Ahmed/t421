<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use App\Enums\LearnerType;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser, HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $guarded = ['id', 'remember_token'];

    protected $hidden = ['password', 'remember_token'];

    /** Mirrors the column defaults so freshly created models are complete without a refresh. */
    protected $attributes = [
        'role' => 'student',
        'locale' => 'en',
        'timezone' => 'Asia/Riyadh',
        'is_active' => true,
    ];

    /** Emails and notifications are written in the language the user chose. */
    public function preferredLocale(): string
    {
        return in_array($this->locale, ['en', 'ar'], true) ? $this->locale : 'en';
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return match ($panel->getId()) {
            'admin' => $this->isAdmin(),
            'tutor' => $this->isTutor(),
            default => false,
        };
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isTutor(): bool
    {
        return $this->role === UserRole::Tutor;
    }

    /** Admins, and tutors flagged as content reviewers, may publish phrase content. */
    public function canReviewContent(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return $this->isAdmin() || ($this->isTutor() && (bool) $this->tutorProfile?->is_content_reviewer);
    }

    /** The name other learners may see: "First L.". */
    public static function shortDisplayName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [$name];
        $lastInitial = count($parts) > 1 ? ' '.Str::upper(mb_substr(end($parts), 0, 1)).'.' : '';

        return $parts[0].$lastInitial;
    }

    public function isParent(): bool
    {
        return $this->role === UserRole::Parent;
    }

    public function isStudent(): bool
    {
        return $this->role === UserRole::Student;
    }

    /**
     * True for a learner account that belongs to a child: a child age band, or the self-chosen "child" learner type.
     * Safety gates (live sessions, chat, AI, leaderboard) use this and refuse such accounts on the server.
     * A learner with no band and another learner type counts as an adult; how age is assured is a counsel decision.
     */
    public function isMinor(): bool
    {
        if (! $this->isStudent()) {
            return false;
        }

        $profile = $this->studentProfile;

        return ($profile?->age_band?->isChild() ?? false) || $profile?->learner_type === LearnerType::Child;
    }

    /** Child profiles this guardian manages. */
    public function children(): HasMany
    {
        return $this->hasMany(ChildProfile::class, 'guardian_id');
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function tutorProfile(): HasOne
    {
        return $this->hasOne(TutorProfile::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function activeEnrollments(): HasMany
    {
        return $this->enrollments()->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Completed]);
    }

    /** Cohorts this user teaches. */
    public function taughtCohorts(): HasMany
    {
        return $this->hasMany(Cohort::class, 'tutor_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'conversation_participants')
            ->withPivot(['role', 'last_read_at'])
            ->withTimestamps();
    }

    public function isEnrolledIn(Cohort $cohort): bool
    {
        return $this->activeEnrollments()->where('cohort_id', $cohort->id)->exists();
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->take(2)->map(fn (string $p): string => mb_substr($p, 0, 1))->implode('');
    }
}
