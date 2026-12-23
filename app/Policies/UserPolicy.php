<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can view the target user.
     */
    public function view(User $user, User $target): bool
    {
        return $user->is($target);
    }

    /**
     * Determine whether the user can update the target user.
     */
    public function update(User $user, User $target): bool
    {
        return $user->is($target);
    }

    /**
     * Determine whether the user can delete the target user.
     */
    public function delete(User $user, User $target): bool
    {
        return $user->is($target);
    }
}
