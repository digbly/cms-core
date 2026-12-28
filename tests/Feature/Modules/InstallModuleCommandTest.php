<?php

namespace Digbly\Core\Tests\Feature\Modules;

use Digbly\Core\Tests\ModulesTestCase;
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
