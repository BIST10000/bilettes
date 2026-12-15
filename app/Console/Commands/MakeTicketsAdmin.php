<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;

class MakeTicketsAdmin extends Command
{
    protected $signature = 'tickets:make-admin {email : Email address of an existing user}';
    protected $description = 'Grant event-catalog administration access to an existing user';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->components->error('Пользователь с таким email не найден.');
            return self::FAILURE;
        }

        $user->forceFill(['role' => UserRole::Admin])->save();
        $this->components->info("Пользователь {$user->email} теперь может управлять событиями.");
        return self::SUCCESS;
    }
}
