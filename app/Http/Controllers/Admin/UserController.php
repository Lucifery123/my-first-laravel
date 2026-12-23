<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Show a read-only list of users.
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
}
