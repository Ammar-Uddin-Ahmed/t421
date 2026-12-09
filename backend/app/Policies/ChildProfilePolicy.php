<?php

namespace App\Policies;

use App\Models\ChildProfile;
use App\Models\User;

/** A child profile can be seen and managed only by its own active guardian. Nobody else, staff included. */
class ChildProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isParent();
    }

    public function create(User $user): bool
    {
        return $user->isParent();
    }

    public function view(User $user, ChildProfile $childProfile): bool
    {
        return $this->ownsChild($user, $childProfile);
    }

    public function update(User $user, ChildProfile $childProfile): bool
    {
        return $this->ownsChild($user, $childProfile);
    }

    public function delete(User $user, ChildProfile $childProfile): bool
    {
        return $this->ownsChild($user, $childProfile);
    }

    private function ownsChild(User $user, ChildProfile $childProfile): bool
    {
        return $user->isParent() && $user->is_active && $childProfile->guardian_id === $user->id;
    }
}
