<?php

namespace Digbly\Core\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class CreateUserCommand extends Command
{
    protected $signature = 'make:user
        {--name= : User name}
        {--email= : User email}
        {--password= : User password}
        {--super-admin : Mark as super admin}';

    protected $description = 'Create a new user interactively';

    public function handle(): int
    {
        $name = $this->option('name') ?? $this->ask('Name');
        $email = $this->option('email') ?? $this->askEmail();
        $password = $this->option('password') ?? $this->secret('Password');

        $userModel = config('auth.providers.users.model');

        // forceCreate: email_verified_at is deliberately not mass assignable.
        $user = $userModel::forceCreate([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'is_super_admin' => (bool) $this->option('super-admin'),
            'email_verified_at' => now(),
        ]);

        $this->info("User [{$user->email}] created successfully (id: {$user->id})");

        return Command::SUCCESS;
    }

    /**
     * Prompt until a valid email address is entered.
     *
     * Without interaction Symfony returns the null default without running the
     * validator, so a missing answer is rejected explicitly.
     */
    protected function askEmail(): string
    {
        return $this->output->ask('Email', null, function (?string $value): string {
            if (! filter_var($value, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Invalid email');
            }

            return $value;
        }) ?? throw new RuntimeException('Invalid email');
    }
}
