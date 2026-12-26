<?php

namespace Digbly\Core\Tests\Feature\Console;

use Digbly\Core\Models\Permission;
use Digbly\Core\Support\PermissionRegistry;
use Digbly\Core\Tests\Fixtures\User;
use Digbly\Core\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Symfony\Component\Console\Tester\CommandTester;

class CommandsTest extends TestCase
{
    public function test_make_user_with_options(): void
    {
        $this->artisan('make:user', [
            '--name' => 'Admin',
            '--email' => 'admin@example.com',
            '--password' => 'secret',
            '--super-admin' => true,
        ])->assertSuccessful();

        $user = User::sole();

        $this->assertTrue(Hash::check('secret', $user->password));
        $this->assertSame(1, (int) $user->is_super_admin);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_make_user_asks_for_missing_values(): void
    {
        $this->artisan('make:user', ['--email' => 'jane@example.com'])
            ->expectsQuestion('Name', 'Jane')
            ->expectsQuestion('Password', 'secret')
            ->assertSuccessful();

        $this->assertSame(0, (int) User::sole()->is_super_admin);
    }

    public function test_make_user_asks_again_until_the_email_is_valid(): void
    {
        $this->withoutMockingConsoleOutput();

        $command = Artisan::all()['make:user'];
        $tester = new CommandTester($command);
        $tester->setInputs(['not-an-email', '', 'jane@example.com']);
        $tester->execute(['--name' => 'Jane', '--password' => 'secret']);

        $tester->assertCommandIsSuccessful();
        $this->assertSame(2, substr_count($tester->getDisplay(), 'Invalid email'));
        $this->assertSame('jane@example.com', User::sole()->email);
    }

    public function test_make_user_without_interaction_requires_an_email(): void
    {
        $tester = new CommandTester(Artisan::all()['make:user']);

        try {
            $tester->execute(['--name' => 'Jane', '--password' => 'secret'], ['interactive' => false]);
            $this->fail('A missing email must abort the command.');
        } catch (RuntimeException $e) {
            $this->assertSame('Invalid email', $e->getMessage());
        }

        $this->assertSame(0, User::count());
    }

    public function test_permission_generate_is_idempotent(): void
    {
        app(PermissionRegistry::class)->register(['users.view', 'users.edit']);

        $this->artisan('permission:generate')->assertSuccessful();
        $this->artisan('permission:generate')->assertSuccessful();

        $registered = app(PermissionRegistry::class)->all();

        $this->assertContains('users.edit', $registered);
        $this->assertEqualsCanonicalizing($registered, Permission::pluck('name')->all());
        $this->assertSame(['web'], Permission::pluck('guard_name')->unique()->all());
    }
}
