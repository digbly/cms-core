<?php

namespace Digbly\Core\Tests\Feature\Installer;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Installer\DatabaseConfigurator;
use Digbly\Core\Tests\FeatureTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class InstallerPageTest extends FeatureTestCase
{
    use RefreshDatabase;

    protected string $lockFile;

    protected string $envFile;

    protected string $originalConnection;

    /**
     * @var list<string>
     */
    protected array $temporaryDatabaseFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->originalConnection = (string) config('database.default');

        $suffix = getmypid().'-'.bin2hex(random_bytes(6));
        $this->lockFile = sys_get_temp_dir().'/digbly-installer-lock-'.$suffix.'.lock';
        $this->envFile = sys_get_temp_dir().'/digbly-installer-env-'.$suffix;

        @unlink($this->lockFile);
        @unlink($this->envFile);

        config([
            'installer.lock_file' => $this->lockFile,
            'installer.env_file' => $this->envFile,
        ]);
    }

    protected function tearDown(): void
    {
        config(['database.default' => $this->originalConnection]);

        foreach (['missing_connection', 'installed_check', 'installer_probe', 'sqlite'] as $connection) {
            DB::purge($connection);
        }

        @unlink($this->lockFile);
        @unlink($this->envFile);

        foreach ($this->temporaryDatabaseFiles as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    public function test_uninstalled_application_redirects_every_request_to_the_installer(): void
    {
        $this->get('/admin')->assertRedirect(route('install'));
        $this->get('/login')->assertRedirect(route('install'));
        $this->get('/profile')->assertRedirect(route('install'));
        $this->get('/unrelated')->assertRedirect(route('install'));
    }

    public function test_installer_page_renders_when_database_is_already_configured(): void
    {
        $this->assertTrue(app(DatabaseConfigurator::class)->configured());

        $this->get('/install')
            ->assertOk()
            ->assertViewIs('installer::install')
            ->assertSee(__('installer::installer.title'))
            ->assertSee(__('installer::installer.database.configured'))
            ->assertDontSee('name="db_connection"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee(route('install.store'), false);
    }

    public function test_installer_page_renders_database_fields_when_database_is_not_configured(): void
    {
        config(['database.default' => 'missing_connection']);

        $this->assertFalse(app(DatabaseConfigurator::class)->configured());

        $this->get('/install')
            ->assertOk()
            ->assertSee('name="db_connection"', false)
            ->assertSee('name="db_host"', false)
            ->assertSee('name="db_port"', false)
            ->assertSee('name="db_database"', false)
            ->assertSee('name="db_username"', false)
            ->assertSee('name="db_password"', false);
    }

    public function test_installer_page_renders_with_database_session_and_cache_drivers(): void
    {
        config([
            'database.default' => 'missing_connection',
            'session.driver' => 'database',
            'cache.default' => 'database',
        ]);

        $this->get('/install')
            ->assertOk()
            ->assertSee(__('installer::installer.title'))
            ->assertSee('name="db_connection"', false);
    }

    public function test_installer_generates_an_app_key_when_env_file_and_key_are_missing(): void
    {
        @unlink($this->envFile);

        config([
            'app.key' => null,
            'installer.env_file' => $this->envFile,
        ]);

        $this->get('/install')
            ->assertOk()
            ->assertSee(__('installer::installer.title'));

        $this->assertFileExists($this->envFile);
        $this->assertStringStartsWith('base64:', (string) config('app.key'));

        $environment = file_get_contents($this->envFile);
        $this->assertMatchesRegularExpression('/^APP_KEY="?base64:[A-Za-z0-9+\/=]+"?$/m', $environment);
    }

    public function test_install_completed_hook_receives_the_admin_without_secrets(): void
    {
        $received = null;

        add_action('install.completed', function ($user, array $data) use (&$received): void {
            $received = [$user, $data];
        });

        $this->post('/install', [
            'name' => 'Hook Admin',
            'email' => 'hook@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('login'));

        $this->assertNotNull($received);
        $this->assertSame('hook@example.com', $received[0]->email);
        $this->assertSame('Hook Admin', $received[1]['name']);
        $this->assertArrayNotHasKey('password', $received[1]);
        $this->assertArrayNotHasKey('password_confirmation', $received[1]);
        $this->assertArrayNotHasKey('db_password', $received[1]);
    }

    public function test_installer_creates_the_administrator_and_marks_the_application_installed(): void
    {
        $this->post('/install', [
            'name' => 'Site Admin',
            'email' => 'admin@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'name' => 'Site Admin',
            'email' => 'admin@example.com',
            'is_super_admin' => true,
        ]);

        $user = User::query()->where('email', 'admin@example.com')->firstOrFail();
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertFileExists($this->lockFile);

        $this->get('/login')->assertOk();
        $this->get('/install')->assertRedirect(admin_url());
    }

    public function test_installer_saves_database_connection_and_migrates_a_new_database(): void
    {
        $originalConnection = config('database.default');
        $databaseFile = sys_get_temp_dir().'/digbly-installer-'.getmypid().'-'.bin2hex(random_bytes(6)).'.sqlite';
        $this->temporaryDatabaseFiles[] = $databaseFile;

        config(['database.default' => 'missing_connection']);

        $this->post('/install', [
            'db_connection' => 'sqlite',
            'db_database' => $databaseFile,
            'name' => 'Fresh Admin',
            'email' => 'fresh@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('login'));

        $this->assertFileExists($databaseFile);
        $this->assertFileExists($this->lockFile);

        $environment = file_get_contents($this->envFile);
        $this->assertStringContainsString('DB_CONNECTION=sqlite', $environment);
        $this->assertStringContainsString('DB_DATABASE='.$databaseFile, $environment);

        config([
            'database.connections.installed_check' => [
                'driver' => 'sqlite',
                'database' => $databaseFile,
                'prefix' => '',
            ],
        ]);

        $admin = DB::connection('installed_check')
            ->table('users')
            ->where('email', 'fresh@example.com')
            ->first();

        $this->assertNotNull($admin);
        $this->assertSame('Fresh Admin', $admin->name);
        $this->assertTrue((bool) $admin->is_super_admin);
        $this->assertTrue(DB::connection('installed_check')->getSchemaBuilder()->hasTable('permissions'));

        config(['database.default' => $originalConnection]);
        DB::purge('installed_check');
        DB::purge('sqlite');
        DB::purge('installer_probe');
    }

    public function test_invalid_database_connection_returns_an_error_and_does_not_lock_installation(): void
    {
        config(['database.default' => 'missing_connection']);

        $this->post('/install', [
            'db_connection' => 'sqlite',
            'db_database' => '/this-directory-should-not-exist-'.bin2hex(random_bytes(4)).'/database.sqlite',
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('install'))
            ->assertSessionHasErrors('db_connection');

        $this->assertFileDoesNotExist($this->lockFile);
        $this->assertFileDoesNotExist($this->envFile);

        config(['database.default' => $this->originalConnection]);

        $this->assertDatabaseMissing('users', ['email' => 'admin@example.com']);
    }

    public function test_sqlite_memory_database_is_rejected(): void
    {
        config(['database.default' => 'missing_connection']);

        $this->post('/install', [
            'db_connection' => 'sqlite',
            'db_database' => ':memory:',
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('install'))
            ->assertSessionHasErrors('db_database');

        $this->assertFileDoesNotExist($this->lockFile);
    }

    public function test_validation_errors_do_not_lock_installation_or_flash_secrets(): void
    {
        $this->post('/install', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'Password123!',
            'password_confirmation' => 'Different123!',
        ])->assertRedirect(route('install'))
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertFileDoesNotExist($this->lockFile);
        $this->assertSame(null, session()->getOldInput('password'));
        $this->assertSame(null, session()->getOldInput('password_confirmation'));
    }

    public function test_installer_route_is_not_available_after_installation(): void
    {
        file_put_contents($this->lockFile, 'installed');

        $this->get('/install')->assertRedirect(admin_url());
        $this->post('/install', [
            'name' => 'Another',
            'email' => 'another@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(admin_url());

        $this->assertDatabaseMissing('users', ['email' => 'another@example.com']);
    }

    public function test_existing_super_administrator_is_recognised_as_installed(): void
    {
        User::factory()->create(['is_super_admin' => true]);

        $this->get('/login')->assertOk();
        $this->assertFileExists($this->lockFile);
    }

    public function test_duplicate_admin_email_is_rejected_after_migration(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/install', [
            'name' => 'Admin',
            'email' => 'taken@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('install'))
            ->assertSessionHasErrors('email');

        $this->assertFileDoesNotExist($this->lockFile);
    }
}
