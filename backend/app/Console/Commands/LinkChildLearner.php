<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\ChildProfile;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * F-071: staff link a parent's child profile to the child's own learner account, so the parent portal can show the
 * child's course progress, quiz and exam results. Parents cannot link an account themselves until counsel chooses the
 * parent-verification method (plan 20 s13 item 2); staff check the relationship offline first. Every change is audited.
 */
class LinkChildLearner extends Command
{
    protected $signature = 'lisan:link-child {child : child profile id} {learner? : learner account email or id} {--unlink : remove the link} {--reason= : why, at least 10 characters}';

    protected $description = 'Link (or unlink) a child profile to the child\'s learner account, after staff have checked the relationship';

    public function handle(): int
    {
        $child = ChildProfile::query()->find($this->argument('child'));
        if ($child === null) {
            $this->error('No child profile with that id.');

            return self::FAILURE;
        }

        $reason = trim((string) $this->option('reason'));
        if (mb_strlen($reason) < 10) {
            $this->error('Give a --reason of at least 10 characters (for example the support ticket that checked the relationship).');

            return self::FAILURE;
        }

        if ($this->option('unlink')) {
            $old = $child->learner_id;
            $child->forceFill(['learner_id' => null])->save();
            AuditLog::record(null, 'child_profile.learner_unlinked', $child, ['learner_id' => $old, 'reason' => $reason]);
            $this->info('Unlinked.');

            return self::SUCCESS;
        }

        $key = (string) $this->argument('learner');
        $learner = User::query()->where('email', $key)->orWhere('id', ctype_digit($key) ? (int) $key : 0)->first();
        if ($learner === null || ! $learner->isMinor()) {
            $this->error('The learner must be an existing child learner account.');

            return self::FAILURE;
        }
        if (ChildProfile::query()->where('learner_id', $learner->id)->whereKeyNot($child->id)->exists()) {
            $this->error('That learner account is already linked to another child profile.');

            return self::FAILURE;
        }

        $child->forceFill(['learner_id' => $learner->id])->save();
        AuditLog::record(null, 'child_profile.learner_linked', $child, ['learner_id' => $learner->id, 'reason' => $reason]);
        $this->info("Linked child profile {$child->id} to learner {$learner->id}.");

        return self::SUCCESS;
    }
}
