<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\RoleChange;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class ChangeUserRole
{
    /**
     * Change a user's role and record it. Leave out the actor for terminal changes.
     */
    public function handle(User $target, UserRole $role, ?User $actor = null): void
    {
        DB::transaction(function () use ($target, $role, $actor): void {
            // Lock both accounts and check again, so two admins who demote each
            // other at the same moment cannot leave the app without an admin.
            $locked = User::query()
                ->whereKey(array_filter([$actor?->id, $target->id]))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($actor !== null && $locked->find($actor->id)?->role !== UserRole::ADMIN) {
                throw new AuthorizationException;
            }

            $user = $locked->find($target->id)
                ?? throw (new ModelNotFoundException)->setModel(User::class, [$target->id]);

            $from = $user->role;

            if ($from === $role) {
                return;
            }

            // "role" is deliberately not mass assignable, so it is set directly.
            $user->role = $role;
            $user->save();

            RoleChange::create([
                'actor_id' => $actor?->id,
                'user_id' => $user->id,
                'from_role' => $from,
                'to_role' => $role,
            ]);
        });
    }
}
