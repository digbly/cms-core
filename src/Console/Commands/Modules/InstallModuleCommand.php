<?php

namespace Digbly\Core\Console\Commands\Modules;

use Composer\InstalledVersions;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Nwidart\Modules\Contracts\ActivatorInterface;
use Nwidart\Modules\Contracts\RepositoryInterface;
use RuntimeException;
use ZipArchive;

/**
 * Install a module from a Composer package, a git repository, a zip archive or a
 * local directory. The copy drops its git history and development dependencies.
 */
class InstallModuleCommand extends Command
{
    protected $signature = 'module:install
        {source : Composer package (vendor/name:version), git URL, zip URL or file, or local directory}
        {--ref= : Branch, tag or commit of a git source}
        {--link : Symlink a local directory instead of copying it}
        {--force : Replace the module when it is already installed}
        {--enable : Enable the module after installing}
        {--migrate : Run the migrations after installing}
        {--no-composer : Do not run composer}';

    protected $description = 'Install a module from a Composer package, git repository, zip archive or local directory';

    public function handle(): int
    {
        $staging = storage_path('framework/module-install-'.Str::random(12));

        try {
            File::ensureDirectoryExists($staging);

            $name = $this->install((string) $this->argument('source'), $staging);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } finally {
            File::deleteDirectory($staging);
        }

        $this->info("Module [{$name}] installed.");

        return $this->finish($name) ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Fetch the source and move it into the modules directory.
     *
     * @return string The module name.
     */
    protected function install(string $source, string $staging): string
    {
        $link = (bool) $this->option('link');
        // PHP treats file:// URLs as paths, but they are meant for git.
        $local = ! str_contains($source, '://') && File::isDirectory($source);

        if ($link && ! $local) {
            throw new RuntimeException('--link needs a local directory.');
        }

        $remote = ! $local && ! File::isFile($source);
        $package = $remote && $this->isPackage($source);
        $git = $remote && ! $package ? $this->gitUrl($source) : null;

        if ($this->option('ref') && $git === null) {
            throw new RuntimeException('--ref is only supported for git sources.');
        }

        $path = match (true) {
            $local => realpath($source),
            $package => $this->downloadPackage($source, $staging.'/source'),
            $git !== null => $this->cloneRepository($git, $staging.'/source'),
            default => $this->extractArchive($source, $staging),
        };

        $name = $this->moduleName($path);
        $modules = $this->laravel['config']->get('modules.paths.modules');
        $installed = $this->laravel[RepositoryInterface::class]->find($name);
        $target = $installed?->getPath() ?? $modules.'/'.Str::slug($name);
        $exists = file_exists($target) || is_link($target);

        if ($exists && ! $this->option('force')) {
            throw new RuntimeException("Module [{$name}] already exists at [{$target}], use --force to replace it.");
        }

        if ($local && $exists && realpath($target) === $path) {
            throw new RuntimeException("[{$source}] is already the installed module.");
        }

        // Prepare the new copy first, so a failure keeps the installed module.
        if ($local && ! $link) {
            $this->copyModule($path, $staging.'/copy');
            $path = $staging.'/copy';
        }

        // A linked directory is the developer's own checkout, leave it as is.
        if (! $link) {
            $this->cleanModule($path);
        }

        File::ensureDirectoryExists($modules);

        if ($exists) {
            is_link($target) ? File::delete($target) : File::moveDirectory($target, $staging.'/previous');
        }

        $moved = $link ? symlink($path, $target) : File::moveDirectory($path, $target);

        if (! $moved) {
            if (File::isDirectory($staging.'/previous')) {
                File::moveDirectory($staging.'/previous', $target);
            }

            throw new RuntimeException("Unable to write [{$target}].");
        }

        return $name;
    }

    /**
     * Whether the source is a Composer package name, with an optional version.
     */
    protected function isPackage(string $source): bool
    {
        return preg_match('#^[a-z0-9]([_.-]?[a-z0-9]+)*/[a-z0-9](([_.]|-{1,2})?[a-z0-9]+)*(:[^:/\\\\]+)?$#i', $source) === 1;
    }

    /**
     * Download a package without installing it into vendor, its dependencies
     * are resolved by the application once it is in the modules directory.
     */
    protected function downloadPackage(string $source, string $path): string
    {
        [$package, $version] = array_pad(explode(':', $source, 2), 2, null);

        $downloaded = $this->runProcess([
            'composer', 'create-project', $package, $path, ...$version === null ? [] : [$version],
            '--no-install', '--no-scripts', '--no-plugins', '--remove-vcs', '--prefer-dist', '--no-interaction',
        ]);

        if (! $downloaded) {
            throw new RuntimeException("Unable to download the package [{$source}].");
        }

        return $path;
    }

    /**
     * The clone URL of a git source, or null when the source is not one.
     */
    protected function gitUrl(string $source): ?string
    {
        if (preg_match('#^https?://#i', $source)) {
            $path = (string) parse_url($source, PHP_URL_PATH);

            return str_ends_with(strtolower($path), '.zip') ? null : $source;
        }

        return preg_match('#^(ssh://|git://|file://|[\w.-]+@[\w.-]+:)#', $source) ? $source : null;
    }

    protected function cloneRepository(string $url, string $path): string
    {
        $ref = (string) $this->option('ref');

        if (str_starts_with($ref, '-')) {
            throw new RuntimeException("Invalid ref [{$ref}].");
        }

        $this->line("Cloning {$url}");

        $this->git(['clone', '--', $url, $path]);

        if ($ref !== '') {
            $this->git(['-C', $path, 'checkout', $ref, '--']);
        }

        return $path;
    }

    /**
     * @param  list<string>  $arguments
     */
    protected function git(array $arguments): void
    {
        $result = Process::timeout(600)->env(['GIT_TERMINAL_PROMPT' => '0'])->run(['git', ...$arguments]);

        if ($result->failed()) {
            throw new RuntimeException("git failed.\n".trim($result->errorOutput()));
        }
    }

    /**
     * Extract a local or remote zip and return the directory of the module,
     * which may be wrapped in a single folder as in GitHub archives.
     */
    protected function extractArchive(string $source, string $staging): string
    {
        $file = $source;

        if (preg_match('#^https?://#i', $source)) {
            $file = $staging.'/module.zip';

            $this->line("Downloading {$source}");

            if (! Http::timeout(600)->sink($file)->get($source)->successful()) {
                throw new RuntimeException("Unable to download [{$source}].");
            }
        }

        $zip = new ZipArchive;

        if (! File::isFile($file) || $zip->open($file) !== true) {
            throw new RuntimeException("[{$source}] is not a package, directory, zip archive or git URL.");
        }

        $path = $staging.'/source';
        $extracted = $zip->extractTo($path);
        $zip->close();

        if (! $extracted) {
            throw new RuntimeException("Unable to extract [{$source}].");
        }

        $directories = File::directories($path);

        if (! File::exists($path.'/module.json') && count($directories) === 1) {
            return $directories[0];
        }

        return $path;
    }

    protected function moduleName(string $path): string
    {
        $file = $path.'/module.json';

        if (! File::isFile($file)) {
            throw new RuntimeException('The source is not a module, module.json is missing.');
        }

        $name = json_decode(File::get($file), true)['name'] ?? null;

        // The name becomes a directory, so it must not contain path characters.
        if (! is_string($name) || ! preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $name)) {
            throw new RuntimeException('module.json has no valid name.');
        }

        return $name;
    }

    /**
     * Copy a local module without its git history and installed dependencies.
     */
    protected function copyModule(string $from, string $to): void
    {
        File::ensureDirectoryExists($to);

        foreach (new \FilesystemIterator($from) as $item) {
            if (in_array($item->getFilename(), ['vendor', 'node_modules', '.git'], true)) {
                continue;
            }

            $destination = $to.'/'.$item->getFilename();

            match (true) {
                $item->isLink() => symlink($item->getRealPath() ?: $item->getLinkTarget(), $destination),
                $item->isDir() => File::copyDirectory($item->getPathname(), $destination),
                default => File::copy($item->getPathname(), $destination),
            };
        }
    }

    /**
     * Remove the git history, and the development dependencies which the
     * merge plugin would otherwise install into the application.
     */
    protected function cleanModule(string $path): void
    {
        File::deleteDirectory($path.'/.git');

        $file = $path.'/composer.json';

        // Decoded as an object so empty objects are not written back as arrays.
        $composer = File::isFile($file) ? json_decode(File::get($file)) : null;

        if (! isset($composer->{'require-dev'})) {
            return;
        }

        unset($composer->{'require-dev'});

        File::put($file, json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
    }

    /**
     * The new module is not autoloaded in this process, so everything that
     * needs its classes runs in a new one.
     */
    protected function finish(string $name): bool
    {
        $module = $this->laravel['config']->get('modules.paths.modules').'/'.Str::slug($name);

        if (! $this->option('no-composer') && ! $this->composer($module)) {
            $this->warn('Composer failed, fix the problem and run `composer update` before using the module.');

            return false;
        }

        if ($this->option('enable')) {
            $this->laravel[ActivatorInterface::class]->setActiveByName($name, true);
            $this->info("Module [{$name}] enabled.");
        } else {
            $this->line("Enable it with: php artisan module:enable {$name}");
        }

        if ($this->option('migrate')) {
            return $this->runProcess([PHP_BINARY, 'artisan', 'migrate', '--force']);
        }

        return true;
    }

    /**
     * Refresh the autoloader, installing the dependencies the module adds.
     */
    protected function composer(string $module): bool
    {
        $composer = File::isFile($module.'/composer.json')
            ? json_decode(File::get($module.'/composer.json'), true)
            : null;

        if ($composer === null) {
            return true;
        }

        $root = File::isFile(base_path('composer.json'))
            ? json_decode(File::get(base_path('composer.json')), true)
            : [];

        if (! isset($root['extra']['merge-plugin'])) {
            $this->warn('Add "modules/*/composer.json" to extra.merge-plugin.include in composer.json to autoload modules.');
        }

        $missing = array_values(array_filter(
            array_keys($composer['require'] ?? []),
            fn (string $package): bool => str_contains($package, '/') && ! InstalledVersions::isInstalled($package)
        ));

        return $this->runProcess($missing === []
            ? ['composer', 'dump-autoload']
            : ['composer', 'update', ...$missing, '--with-dependencies']);
    }

    /**
     * @param  list<string>  $command
     */
    protected function runProcess(array $command): bool
    {
        $this->line('Running '.implode(' ', $command));

        return Process::path(base_path())
            ->forever()
            ->run($command, fn (string $type, string $output) => $this->output->write($output))
            ->successful();
    }
}
