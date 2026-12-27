<?php

namespace Digbly\Core\Tests\Feature\Console;

use Digbly\Core\Tests\ModulesTestCase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * Runs real git against throwaway repositories, only `gh` is faked.
 */
class GithubReleaseCommandTest extends ModulesTestCase
{
    private const REMOTE = 'git@github.com:acme/demo.git';

    private string $workspace;

    private string $repository;

    private string $basePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workspace = sys_get_temp_dir().'/digbly-core-release-'.uniqid();
        $this->repository = $this->workspace.'/app';
        File::ensureDirectoryExists($this->workspace.'/origin');

        $this->git($this->workspace.'/origin', 'init', '--bare', '--initial-branch=main');
        $this->createRepository($this->repository, $this->workspace.'/origin');

        $this->basePath = $this->app->basePath();
        $this->app->setBasePath($this->repository);

        Process::fake([
            '*auth*status*' => Process::result(),
            '*release*create*' => Process::result('https://github.com/acme/demo/releases/tag/new'),
        ]);
    }

    protected function tearDown(): void
    {
        $this->app->setBasePath($this->basePath);

        // Git marks its objects read-only, which blocks deletion on Windows.
        foreach (File::allFiles($this->workspace, true) as $file) {
            @chmod($file->getPathname(), 0666);
        }

        File::deleteDirectory($this->workspace);

        parent::tearDown();
    }

    public function test_it_releases_the_next_patch_version_and_writes_the_changelog(): void
    {
        $this->git($this->repository, 'tag', 'v1.0.0');
        $this->commit('Add search');

        $this->artisan('github:release')->assertSuccessful();

        $changelog = File::get($this->repository.'/CHANGELOG.md');
        $this->assertStringContainsString('## [1.0.1] - '.now()->toDateString()."\n\n- Add search\n", $changelog);
        $this->assertStringContainsString('[1.0.1]: https://github.com/acme/demo/releases/tag/v1.0.1', $changelog);
        $this->assertSame(
            $this->git($this->repository, 'rev-parse', 'HEAD'),
            $this->git($this->workspace.'/origin', 'rev-parse', 'main')
        );
        Process::assertRan(fn (PendingProcess $process): bool => in_array('create', $process->command, true)
            && in_array('v1.0.1', $process->command, true)
            && $process->input === '- Add search');
    }

    public function test_a_retry_reuses_the_existing_changelog_section(): void
    {
        File::put($this->repository.'/CHANGELOG.md', "# Changelog\n\n## [1.0.0] - 2026-01-01\n\nHand written.\n");
        $this->commit('Prepare notes');

        $this->artisan('github:release')->assertSuccessful();

        $this->assertSame('Prepare notes', $this->git($this->repository, 'log', '-1', '--pretty=%s'));
        Process::assertRan(fn (PendingProcess $process): bool => $process->input === 'Hand written.');
    }

    public function test_dry_run_changes_nothing(): void
    {
        $head = $this->git($this->repository, 'rev-parse', 'HEAD');

        $this->artisan('github:release', ['--dry-run' => true, '--ver' => '2.0.0'])
            ->expectsOutputToContain('Version: v2.0.0')
            ->assertSuccessful();

        $this->assertSame($head, $this->git($this->repository, 'rev-parse', 'HEAD'));
        $this->assertFileDoesNotExist($this->repository.'/CHANGELOG.md');
        Process::assertDidntRun(fn (PendingProcess $process): bool => in_array('gh', $process->command, true));
    }

    public function test_it_releases_a_module_with_its_own_repository(): void
    {
        $module = $this->modulesPath.'/blog';
        File::ensureDirectoryExists($this->workspace.'/blog-origin');
        $this->git($this->workspace.'/blog-origin', 'init', '--bare', '--initial-branch=main');
        $this->createRepository($module, $this->workspace.'/blog-origin');
        File::put($module.'/module.json', '{"name": "Blog", "alias": "blog"}');
        $this->git($module, 'add', '.');
        $this->git($module, 'commit', '-m', 'Add manifest');
        $this->git($module, 'push');

        $this->artisan('github:release', ['module' => 'Blog', '--no-changelog' => true])->assertSuccessful();

        $this->assertFileDoesNotExist($module.'/CHANGELOG.md');
        Process::assertRan(fn (PendingProcess $process): bool => in_array('v1.0.0', $process->command, true));
    }

    public function test_it_refuses_unsafe_releases(): void
    {
        $this->artisan('github:release', ['module' => 'Missing'])
            ->expectsOutputToContain('not found')
            ->assertFailed();

        $this->artisan('github:release', ['--ver' => 'next'])
            ->expectsOutputToContain('Invalid version')
            ->assertFailed();

        File::put($this->repository.'/README.md', 'changed');

        $this->artisan('github:release')
            ->expectsOutputToContain('uncommitted changes')
            ->assertFailed();

        $this->commit('Not pushed', push: false);

        $this->artisan('github:release')
            ->expectsOutputToContain('unpushed commits')
            ->assertFailed();

        Process::assertDidntRun(fn (PendingProcess $process): bool => in_array('create', $process->command, true));
    }

    private function createRepository(string $path, string $origin): void
    {
        File::ensureDirectoryExists($path);

        $this->git($path, 'init', '--initial-branch=main');
        $this->git($path, 'config', 'user.name', 'Tester');
        $this->git($path, 'config', 'user.email', 'tester@example.com');
        $this->git($path, 'config', 'commit.gpgsign', 'false');
        // The command reads a GitHub URL, git itself talks to the local one.
        $this->git($path, 'config', "url.{$origin}.insteadOf", self::REMOTE);
        $this->git($path, 'remote', 'add', 'origin', self::REMOTE);

        File::put($path.'/README.md', 'demo');
        $this->git($path, 'add', '.');
        $this->git($path, 'commit', '-m', 'Initial commit');
        $this->git($path, 'push', '-u', 'origin', 'main');
    }

    private function commit(string $message, bool $push = true): void
    {
        File::append($this->repository.'/README.md', "\n{$message}");
        $this->git($this->repository, 'add', '.');
        $this->git($this->repository, 'commit', '-m', $message);

        if ($push) {
            $this->git($this->repository, 'push');
        }
    }

    private function git(string $path, string ...$arguments): string
    {
        $process = new \Symfony\Component\Process\Process(['git', ...$arguments], $path);
        $process->mustRun();

        return trim($process->getOutput());
    }
}
