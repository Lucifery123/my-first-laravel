<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ChangeUserRole;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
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
    public function updateRole(UpdateUserRoleRequest $request, User $user, ChangeUserRole $changeUserRole): RedirectResponse
    {
        $changeUserRole->handle($user, UserRole::from($request->validated('role')), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role updated.')]);

        return back();
    }
}
