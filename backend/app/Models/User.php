<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use App\Enums\LearnerType;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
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
use SensitiveParameter;

class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasEmailAuthentication, HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /** MFA columns are written only through the methods below, never by mass assignment. */
    protected $guarded = ['id', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes', 'has_email_authentication'];

    protected $hidden = ['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'];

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
        return in_array($this->locale, (array) config('lisan.locales'), true) ? $this->locale : 'en';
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
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
            'has_email_authentication' => 'boolean',
        ];
    }

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(#[SensitiveParameter] ?string $secret): void
    {
        $this->forceFill(['app_authentication_secret' => $secret])->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    /** @return array<string>|null */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->app_authentication_recovery_codes;
    }

    /** @param  array<string>|null  $codes */
    public function saveAppAuthenticationRecoveryCodes(#[SensitiveParameter] ?array $codes): void
    {
        $this->forceFill(['app_authentication_recovery_codes' => $codes])->save();
    }

    public function hasEmailAuthentication(): bool
    {
        return (bool) $this->has_email_authentication;
    }

    public function toggleEmailAuthentication(bool $condition): void
    {
        $this->forceFill(['has_email_authentication' => $condition])->save();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return match ($panel->getId()) {
            'admin' => $this->isAdmin(),
            'tutor' => $this->isTutor(),
            // F-094: scholars use their own portal, and only once an administrator has verified their identity.
            'scholar' => $this->isScholar() && (bool) $this->scholarProfile?->isVerified(),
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

    public function isScholar(): bool
    {
        return $this->role === UserRole::Scholar;
    }

    public function scholarProfile(): HasOne
    {
        return $this->hasOne(ScholarProfile::class);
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

    /** F-072: institutions whose portal this user can see. */
    public function institutions(): BelongsToMany
    {
        return $this->belongsToMany(Institution::class)->withPivot('role')->withTimestamps();
    }

    public function activeEnrollments(): HasMany
    {
        return $this->enrollments()->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Completed]);
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function assignmentSubmissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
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
