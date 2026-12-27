<?php

namespace Digbly\Core\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Nwidart\Modules\Contracts\RepositoryInterface;
use RuntimeException;

/**
 * Release the application, or a module that has its own repository, on GitHub.
 */
class GithubReleaseCommand extends Command
{
    protected const VERSION = '(\d+\.\d+\.\d+)';

    protected $signature = 'github:release
        {module? : Module to release, the application itself when omitted}
        {--ver= : Version to release, the next patch version when omitted}
        {--no-changelog : Do not write, commit and push CHANGELOG.md}
        {--dry-run : Only show what would be released}';

    protected $description = 'Create a GitHub release for the application or a module';

    protected string $path;

    public function handle(): int
    {
        try {
            $this->release();
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    protected function release(): void
    {
        $dryRun = (bool) $this->option('dry-run');
        $this->path = $this->resolvePath();

        $this->ensureRepositoryRoot();
        $branch = $this->currentBranch();
        $repository = $this->githubRepository();

        if (! $dryRun) {
            $this->exec(['gh', 'auth', 'status'], 'GitHub CLI is not ready, run `gh auth login`.');
            $this->synchronize();
        }

        $lastTag = $this->lastTag();
        $version = $this->nextVersion($lastTag);
        $tag = ($lastTag === null || str_starts_with($lastTag, 'v') ? 'v' : '').$version;

        if ($this->git('tag', '--list', $tag) !== '') {
            throw new RuntimeException("Tag {$tag} already exists.");
        }

        $changelog = $this->changelogFile();
        $content = File::exists($this->path.'/'.$changelog) ? File::get($this->path.'/'.$changelog) : '';

        // A section written by hand, or left by a failed release, is reused.
        $notes = $this->changelogSection($content, $version);
        $writeChangelog = $notes === null && ! $this->option('no-changelog');
        $notes ??= $this->commitNotes($lastTag);

        if ($notes === '') {
            $this->info('Nothing to release.');

            return;
        }

        $this->line("Repository: {$repository} ({$branch})");
        $this->line("Version: {$tag}");
        $this->line($notes);

        if ($dryRun) {
            $this->info('Dry run, nothing was changed.');

            return;
        }

        if ($writeChangelog) {
            $url = "https://github.com/{$repository}/releases/tag/{$tag}";

            File::put($this->path.'/'.$changelog, $this->addToChangelog($content, $version, $notes, $url));

            $this->git('add', '--', $changelog);
            $this->git('commit', '-m', "Add changelog for {$tag}", '--', $changelog);
            $this->git('push');
        }

        $url = $this->exec(
            [
                'gh', 'release', 'create', $tag,
                '--repo', $repository,
                '--target', $this->git('rev-parse', 'HEAD'),
                '--title', $tag,
                '--notes-file', '-',
                ...str_contains($version, '-') ? ['--prerelease'] : [],
            ],
            'Unable to create the GitHub release.',
            $notes
        );

        $this->info("Released {$tag}: {$url}");
    }

    protected function resolvePath(): string
    {
        $name = $this->argument('module');

        if ($name === null) {
            // Testbench boots a skeleton inside vendor, release the package instead.
            $testbench = defined('TESTBENCH_WORKING_PATH')
                && str_contains(str_replace('\\', '/', base_path()), 'orchestra/testbench-core/laravel');

            return $testbench ? TESTBENCH_WORKING_PATH : base_path();
        }

        $module = app()->bound(RepositoryInterface::class)
            ? app(RepositoryInterface::class)->find($name)
            : null;

        if ($module === null) {
            throw new RuntimeException("Module [{$name}] not found.");
        }

        return rtrim($module->getPath(), '/\\');
    }

    /**
     * Stop git from walking up to the repository that contains the directory.
     */
    protected function ensureRepositoryRoot(): void
    {
        $root = Process::path($this->path)->run(['git', 'rev-parse', '--show-toplevel']);

        if ($root->failed() || realpath(trim($root->output())) !== realpath($this->path)) {
            throw new RuntimeException("[{$this->path}] is not the root of its own git repository.");
        }
    }

    protected function currentBranch(): string
    {
        $branch = $this->git('branch', '--show-current');

        if ($branch === '') {
            throw new RuntimeException('Cannot release from a detached HEAD.');
        }

        return $branch;
    }

    protected function githubRepository(): string
    {
        $url = $this->exec(
            ['git', 'config', '--get', 'remote.origin.url'],
            'The repository has no origin remote.'
        );

        if (! preg_match('#github\.com[:/]+([^/]+/[^/]+?)(?:\.git)?/?$#i', $url, $matches)) {
            throw new RuntimeException("Origin [{$url}] is not a GitHub repository.");
        }

        return $matches[1];
    }

    protected function synchronize(): void
    {
        if ($this->git('status', '--porcelain', '--untracked-files=no') !== '') {
            throw new RuntimeException('There are uncommitted changes, commit or stash them first.');
        }

        $this->git('pull', '--ff-only');
        $this->git('fetch', '--tags');

        if ($this->git('rev-list', '@{upstream}..HEAD') !== '') {
            throw new RuntimeException('There are unpushed commits, push them first.');
        }
    }

    /**
     * The highest stable version tag reachable from the current branch.
     */
    protected function lastTag(): ?string
    {
        $tags = preg_grep(
            '/^v?'.self::VERSION.'$/',
            explode("\n", $this->git('tag', '--merged', 'HEAD'))
        );

        usort($tags, fn (string $a, string $b): int => version_compare(ltrim($b, 'v'), ltrim($a, 'v')));

        return $tags[0] ?? null;
    }

    protected function nextVersion(?string $lastTag): string
    {
        if ($version = $this->option('ver')) {
            if (! preg_match('/^v?('.self::VERSION.'(-[0-9A-Za-z.-]+)?)$/', $version, $matches)) {
                throw new RuntimeException("Invalid version [{$version}], expected e.g. 1.2.3.");
            }

            return $matches[1];
        }

        if ($lastTag === null) {
            return '1.0.0';
        }

        [$major, $minor, $patch] = explode('.', ltrim($lastTag, 'v'));

        return "{$major}.{$minor}.".($patch + 1);
    }

    protected function commitNotes(?string $lastTag): string
    {
        $log = $this->git('log', '--no-merges', '--pretty=format:%s', ...$lastTag === null ? [] : ["{$lastTag}..HEAD"]);

        return collect(explode("\n", $log))
            ->map(fn (string $subject): string => trim($subject))
            ->reject(fn (string $subject): bool => $subject === ''
                || str_contains($subject, ':construction:')
                || str_starts_with($subject, 'Add changelog for '))
            ->unique()
            ->map(fn (string $subject): string => "- {$subject}")
            ->implode("\n");
    }

    protected function changelogFile(): string
    {
        // Keep the casing of an existing file, which matters outside Windows.
        $tracked = preg_grep('/^changelog\.md$/i', explode("\n", $this->git('ls-files')));

        return reset($tracked) ?: 'CHANGELOG.md';
    }

    protected function changelogSection(string $content, string $version): ?string
    {
        $pattern = '/^##[ \t]+\[?v?'.preg_quote($version, '/').'(?![\w.-])[^\n]*\n(.*?)(?=^##[ \t]|^\[[^\]\n]+\]:|\z)/ms';

        if (! preg_match($pattern, $content, $matches)) {
            return null;
        }

        return trim($matches[1]) ?: null;
    }

    /**
     * Insert the section above the newest version, and its link reference above
     * the existing ones, following the Keep a Changelog layout.
     */
    protected function addToChangelog(string $content, string $version, string $notes, string $url): string
    {
        $eol = str_contains($content, "\r\n") ? "\r\n" : "\n";
        $content = str_replace("\r\n", "\n", $content);
        $content = trim($content) === '' ? "# Changelog\n" : rtrim($content)."\n";

        $section = "## [{$version}] - ".now()->toDateString()."\n\n{$notes}\n";
        $link = "[{$version}]: {$url}\n";

        $content = preg_match('/^(##[ \t]+\[?v?\d|\[v?\d[^\]\n]*\]:)/m', $content, $matches, PREG_OFFSET_CAPTURE)
            ? substr_replace($content, $section."\n", $matches[0][1], 0)
            : $content."\n".$section;

        $content = preg_match('/^\[v?\d[^\]\n]*\]:/m', $content, $matches, PREG_OFFSET_CAPTURE)
            ? substr_replace($content, $link, $matches[0][1], 0)
            : $content."\n".$link;

        return str_replace("\n", $eol, $content);
    }

    protected function git(string ...$arguments): string
    {
        return $this->exec(['git', ...$arguments], 'git '.$arguments[0].' failed.');
    }

    /**
     * @param  list<string>  $command
     */
    protected function exec(array $command, string $error, ?string $input = null): string
    {
        $process = Process::path($this->path)->timeout(120)->env(['GIT_TERMINAL_PROMPT' => '0']);

        if ($input !== null) {
            $process = $process->input($input);
        }

        $result = $process->run($command);

        if ($result->failed()) {
            throw new RuntimeException($error."\n".trim($result->errorOutput()));
        }

        return trim($result->output());
    }
}
