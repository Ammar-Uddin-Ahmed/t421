<?php

namespace App\Services;

use App\Models\FeatureFlag;
use App\Models\FeatureFlagAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Server-controlled feature flags (F-103).
 *
 * A flag is ON for an app only when (1) its all-apps value is on (stored row, else the config default from .env) AND
 * (2) no row for that app turns it off. A per-app row can therefore only switch a feature OFF for that app; it can never
 * open a feature that is off for all apps. That keeps the header-based app hint used by the mobile API harmless.
 *
 * Every change goes through set(), which writes an append-only audit row. In production, switching a flag ON needs an
 * approval reference (ground rule: no flag is turned on in a live environment without the owner's written approval).
 */
class Features
{
    /** @var array<string, array<string|null, bool>>|null */
    private ?array $rows = null;

    public function __construct(private AppProfile $profile) {}

    /** @return array<string, array{label: string, description: string, safety_gate: bool, child_facing: bool}> */
    public function registry(): array
    {
        return (array) config('lisan.flag_info');
    }

    public function exists(string $key): bool
    {
        return array_key_exists($key, $this->registry());
    }

    /** Effective value for the given app ('pro', 'quran', 'combined'), or for the app of the current request. */
    public function enabled(string $key, ?string $app = null): bool
    {
        if (! $this->exists($key)) {
            return false;
        }

        $app ??= $this->profile->key();
        $rows = $this->rows()[$key] ?? [];
        $allApps = $rows[''] ?? $this->default($key);

        if (! $allApps) {
            return false;
        }

        return $rows[$app] ?? true;
    }

    public function default(string $key): bool
    {
        return (bool) config("lisan.features.{$key}", false);
    }

    /** @return array<string, bool> effective values of every registered flag for one app */
    public function all(?string $app = null): array
    {
        $values = [];
        foreach (array_keys($this->registry()) as $key) {
            $values[$key] = $this->enabled($key, $app);
        }

        return $values;
    }

    /** Stored value for exactly this scope (null = all apps), or null when nothing is stored. */
    public function stored(string $key, ?string $app = null): ?bool
    {
        return $this->rows()[$key][$app ?? ''] ?? null;
    }

    /**
     * Change one flag in one scope and record who, why and under which approval.
     *
     * @param  string|null  $app  null for all apps, or 'pro' / 'quran'
     */
    public function isLiveEnvironment(): bool
    {
        return app()->environment((array) config('lisan.live_environments'));
    }

    public function set(string $key, ?string $app, bool $enabled, ?User $actor, string $reason, ?string $approvalReference = null, ?string $counselReference = null): FeatureFlagAudit
    {
        if (! $this->exists($key)) {
            throw new InvalidArgumentException("Unknown feature flag [{$key}].");
        }
        if ($app !== null && ! in_array($app, ['pro', 'quran'], true)) {
            throw new InvalidArgumentException('App must be empty (all apps), "pro" or "quran".');
        }
        if (mb_strlen(trim($reason)) < 10) {
            throw new InvalidArgumentException('Give a reason of at least 10 characters.');
        }
        // D-9: in a live environment, switching a flag on needs the owner's written approval for that environment,
        // and a child-facing flag also needs counsel's sign-off. Switching off never needs either.
        if ($enabled && $this->isLiveEnvironment()) {
            if (blank($approvalReference)) {
                throw new InvalidArgumentException('Turning a flag on in a live environment needs the owner\'s written approval reference.');
            }
            if (($this->registry()[$key]['child_facing'] ?? false) && blank($counselReference)) {
                throw new InvalidArgumentException('This flag is child-facing: turning it on in a live environment also needs counsel\'s sign-off reference.');
            }
        }

        $old = $this->stored($key, $app) ?? ($app === null ? $this->default($key) : true);

        $audit = DB::transaction(function () use ($key, $app, $enabled, $actor, $reason, $approvalReference, $counselReference, $old): FeatureFlagAudit {
            FeatureFlag::query()->updateOrCreate(['key' => $key, 'app' => $app], ['enabled' => $enabled, 'updated_by' => $actor?->id]);

            return FeatureFlagAudit::query()->create([
                'key' => $key,
                'app' => $app,
                'old_value' => $old,
                'new_value' => $enabled,
                'environment' => (string) app()->environment(),
                'user_id' => $actor?->id,
                'actor' => $actor?->email ?? 'console',
                'reason' => trim($reason),
                'approval_reference' => $approvalReference ? trim($approvalReference) : null,
                'counsel_reference' => $counselReference ? trim($counselReference) : null,
            ]);
        });

        $this->rows = null;

        return $audit;
    }

    /** @return array<string, array<string, bool>> keyed by flag, then by app ('' = all apps) */
    private function rows(): array
    {
        if ($this->rows !== null) {
            return $this->rows;
        }

        $this->rows = [];
        if (! Schema::hasTable('feature_flags')) {
            return $this->rows;
        }

        foreach (FeatureFlag::query()->get(['key', 'app', 'enabled']) as $row) {
            $this->rows[$row->key][$row->app ?? ''] = $row->enabled;
        }

        return $this->rows;
    }
}
