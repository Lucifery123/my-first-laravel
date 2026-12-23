<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Show the list of users.
     */
    public function index(): Response
    {
        return Inertia::render('admin/users/Index', [
            // Only the listed fields are sent to the browser.
            'users' => User::query()
                ->orderBy('id')
                ->paginate(15)
                ->through(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role?->value,
                    'verified' => $user->hasVerifiedEmail(),
                    'joined' => $user->created_at?->toDateString(),
                ]),
        ]);
    }

    /**
     * Change another user's role.
     */
    public function updateRole(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        $role = UserRole::from($request->validated('role'));
        $adminId = $request->user()?->id;

        DB::transaction(function () use ($user, $role, $adminId): void {
            // Lock both accounts and check again, so two admins who demote each
            // other at the same moment cannot leave the app without an admin.
            $locked = User::query()
                ->whereKey([$adminId, $user->id])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            abort_unless($locked->find($adminId)?->role === UserRole::ADMIN, 403);

            // "role" is deliberately not mass assignable, so it is set directly.
            $target = $locked->find($user->id) ?? abort(404);
            $target->role = $role;
            $target->save();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role updated.')]);

        return back();
    }
}
