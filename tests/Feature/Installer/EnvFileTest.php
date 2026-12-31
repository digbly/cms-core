<?php

namespace Digbly\Core\Tests\Feature\Installer;

use Digbly\Core\Installer\EnvFile;
use Digbly\Core\Tests\TestCase;

class EnvFileTest extends TestCase
{
    protected string $envFile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->envFile = sys_get_temp_dir().'/digbly-env-'.getmypid().'-'.bin2hex(random_bytes(6));
        config(['installer.env_file' => $this->envFile]);
    }

    protected function tearDown(): void
    {
        @unlink($this->envFile);

        parent::tearDown();
    }

    public function test_existing_keys_are_replaced_and_new_keys_are_appended(): void
    {
        file_put_contents($this->envFile, "# App\nAPP_NAME=Demo\nDB_HOST=old-host\nDB_PASSWORD=old-password\n");

        (new EnvFile)->set([
            'DB_HOST' => 'db.example.com',
            'DB_PASSWORD' => 'p@ss word#1',
            'DB_DATABASE' => 'app_db',
        ]);

        $contents = file_get_contents($this->envFile);

        $this->assertStringContainsString("# App\nAPP_NAME=Demo\n", $contents);
        $this->assertStringContainsString("DB_HOST=db.example.com\n", $contents);
        $this->assertStringContainsString('DB_PASSWORD="p@ss word#1"'."\n", $contents);
        $this->assertStringContainsString("DB_DATABASE=app_db\n", $contents);
    }

    public function test_missing_file_is_created(): void
    {
        (new EnvFile)->set(['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => '/tmp/app.sqlite']);

        $contents = file_get_contents($this->envFile);

        $this->assertStringContainsString("DB_CONNECTION=sqlite\n", $contents);
        $this->assertStringContainsString("DB_DATABASE=/tmp/app.sqlite\n", $contents);
    }
}
