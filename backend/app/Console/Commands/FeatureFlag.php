<?php

namespace App\Console\Commands;

use App\Services\Features;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Lists the server feature flags, or changes one with a reason. Every change is written to feature_flag_audits.
 * In production, turning a flag ON also needs --approval (the owner's written approval reference).
 */
class FeatureFlag extends Command
{
    protected $signature = 'lisan:flag
        {key? : Flag to change; leave empty to list all flags}
        {--app= : pro or quran; empty means all apps (a per-app value can only switch a feature off)}
        {--on : Turn the flag on}
        {--off : Turn the flag off}
        {--reason= : Why (at least 10 characters)}
        {--approval= : Owner approval reference; required to turn a flag on in a live environment}
        {--counsel= : Counsel sign-off reference; also required for a child-facing flag in a live environment}';

    protected $description = 'List or change server feature flags (audited)';

    public function handle(Features $features): int
    {
        $key = $this->argument('key');

        if ($key === null) {
            $rows = [];
            foreach ($features->registry() as $name => $info) {
                $rows[] = [
                    $name,
                    $info['safety_gate'] ? 'yes' : 'no',
                    $features->default($name) ? 'on' : 'off',
                    $this->show($features->stored($name)),
                    $features->enabled($name, 'pro') ? 'on' : 'off',
                    $features->enabled($name, 'quran') ? 'on' : 'off',
                ];
            }
            $this->table(['Flag', 'Safety gate', '.env default', 'Stored (all apps)', 'Lisan Pro', 'Lisan Quran'], $rows);

            return self::SUCCESS;
        }

        if ($this->option('on') === $this->option('off')) {
            $this->error('Give exactly one of --on or --off.');

            return self::INVALID;
        }

        try {
            $audit = $features->set(
                $key,
                $this->option('app') ?: null,
                (bool) $this->option('on'),
                null,
                (string) $this->option('reason'),
                $this->option('approval') ?: null,
                $this->option('counsel') ?: null,
            );
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf('%s is now %s for %s (audit #%d).', $key, $audit->new_value ? 'on' : 'off', $audit->app ?? 'all apps', $audit->id));

        return self::SUCCESS;
    }

    private function show(?bool $value): string
    {
        return $value === null ? '-' : ($value ? 'on' : 'off');
    }
}
