<?php

namespace Digbly\Core\Tests\Feature\Modules;

use Digbly\Core\Tests\ModulesTestCase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use ZipArchive;

class InstallModuleCommandTest extends ModulesTestCase
{
    private string $source;

    protected function setUp(): void
    {
        parent::setUp();

        $this->source = sys_get_temp_dir().'/digbly-core-source-'.uniqid();

        File::ensureDirectoryExists($this->source.'/vendor');
        File::put($this->source.'/module.json', json_encode(['name' => 'Shop']));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->source);
        File::delete($this->source.'.zip');

        parent::tearDown();
    }

    public function test_it_copies_a_local_module_without_its_dependencies(): void
    {
        $this->install($this->source)->assertSuccessful();

        $this->assertFileExists($this->modulesPath.'/shop/module.json');
        $this->assertDirectoryDoesNotExist($this->modulesPath.'/shop/vendor');
    }

    public function test_it_only_replaces_an_installed_module_with_force(): void
    {
        $this->install($this->source)->assertSuccessful();
        File::put($this->source.'/new.txt', 'new');

        $this->install($this->source)->assertFailed();
        $this->assertFileDoesNotExist($this->modulesPath.'/shop/new.txt');

        $this->install($this->source, ['--force' => true])->assertSuccessful();
        $this->assertFileExists($this->modulesPath.'/shop/new.txt');
    }

    public function test_it_links_a_local_module(): void
    {
        $this->install($this->source, ['--link' => true])->assertSuccessful();

        $this->assertTrue(is_link($this->modulesPath.'/shop'));
    }

    public function test_it_installs_a_zip_wrapped_in_a_folder(): void
    {
        $zip = new ZipArchive;
        $zip->open($this->source.'.zip', ZipArchive::CREATE);
        $zip->addFile($this->source.'/module.json', 'shop-main/module.json');
        $zip->close();

        $this->install($this->source.'.zip')->assertSuccessful();

        $this->assertFileExists($this->modulesPath.'/shop/module.json');
    }

    public function test_it_installs_a_git_ref(): void
    {
        foreach ([['init'], ['add', 'module.json'], ['commit', '-m', 'Init'], ['tag', 'v1']] as $command) {
            Process::path($this->source)
                ->run(['git', '-c', 'user.name=Test', '-c', 'user.email=test@example.com', ...$command])
                ->throw();
        }

        $this->install('file://'.$this->source, ['--ref' => 'v1'])->assertSuccessful();

        $this->assertFileExists($this->modulesPath.'/shop/module.json');
        $this->assertDirectoryDoesNotExist($this->modulesPath.'/shop/.git');
    }

    public function test_it_drops_the_git_history_and_development_dependencies(): void
    {
        File::ensureDirectoryExists($this->source.'/.git');
        $composer = '{"require":{"php":"^8.2"},"require-dev":{"a/b":"^1.0"},"extra":{"aliases":{}}}';
        File::put($this->source.'/composer.json', $composer);

        $this->install($this->source)->assertSuccessful();

        $installed = json_decode(File::get($this->modulesPath.'/shop/composer.json'));

        $this->assertObjectNotHasProperty('require-dev', $installed);
        $this->assertEquals(new \stdClass, $installed->extra->aliases);
        $this->assertDirectoryDoesNotExist($this->modulesPath.'/shop/.git');
        $this->assertSame($composer, File::get($this->source.'/composer.json'));
    }

    public function test_it_installs_a_composer_package(): void
    {
        Process::fake(function (PendingProcess $process) {
            File::ensureDirectoryExists($process->command[3]);
            File::copy($this->source.'/module.json', $process->command[3].'/module.json');

            return Process::result();
        });

        $this->install('acme/shop:^1.0')->assertSuccessful();

        Process::assertRan(fn (PendingProcess $process): bool => array_slice($process->command, 0, 3) === ['composer', 'create-project', 'acme/shop']
            && $process->command[4] === '^1.0');
        $this->assertFileExists($this->modulesPath.'/shop/module.json');
    }

    public function test_it_rejects_a_name_that_leaves_the_modules_directory(): void
    {
        File::put($this->source.'/module.json', json_encode(['name' => '../evil']));

        $this->install($this->source)->assertFailed();

        $this->assertDirectoryDoesNotExist($this->modulesPath.'/evil');
    }

    private function install(string $source, array $options = [])
    {
        return $this->artisan('module:install', ['source' => $source, '--no-composer' => true] + $options);
    }
}
