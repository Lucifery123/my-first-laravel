<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SetUserRole extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:role
                            {email : The email address of an existing user}
                            {role : The role to assign (admin, manager, or user)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Change the role of an existing user';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $role = UserRole::tryFrom((string) $this->argument('role'));

        if ($role === null) {
            $this->error('Invalid role. Use one of: '.implode(', ', array_column(UserRole::cases(), 'value')).'.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', Str::lower((string) $this->argument('email')))->first();

        if ($user === null) {
            $this->error('No user was found with that email address.');

            return self::FAILURE;
        }

        // "role" is deliberately not mass assignable, so it is set directly.
        $user->role = $role;
        $user->save();

        $this->info("{$user->email} now has the role: {$role->value}.");

        return self::SUCCESS;
    }
}
