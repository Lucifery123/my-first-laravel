<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoleChange;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class RoleChangeController extends Controller
{
    /**
     * Show the history of role changes, newest first.
     */
    public function index(): Response
    {
        return Inertia::render('admin/role-changes/Index', [
            'changes' => RoleChange::query()
                ->with(['actor', 'user'])
                ->orderByDesc('id')
                ->paginate(15)
                ->through(fn (RoleChange $change): array => [
                    'id' => $change->id,
                    'actor' => $change->actor_id === null
                        ? 'Terminal'
                        : $this->label($change->actor, $change->actor_id),
                    'user' => $this->label($change->user, $change->user_id),
                    'from' => $change->from_role?->value,
                    'to' => $change->to_role->value,
                    'changed_at' => $change->created_at?->toIso8601String(),
                ]),
        ]);
    }

    private function label(?User $user, int $id): string
    {
        return $user === null ? "Deleted account #{$id}" : $user->email;
    }
}
