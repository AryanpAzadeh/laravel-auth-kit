<?php

namespace AryanpAzadeh\LaravelAuthKit\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class InstallAuthKitCommand extends Command
{
    protected $signature = 'auth-kit:install {--force : Replace existing files and back them up first}';

    protected $description = 'Install the Laravel Auth Kit UI';

    public function handle(): int
    {
        if ($this->isLivewireStarterKit()) {
            return $this->installLivewireStarterKit();
        }

        return $this->installStandaloneViews();
    }

    private function isLivewireStarterKit(): bool
    {
        return File::exists(resource_path('views/pages/auth/login.blade.php'))
            && File::exists(resource_path('views/layouts/auth/simple.blade.php'))
            && File::exists(resource_path('views/partials/head.blade.php'));
    }

    private function installLivewireStarterKit(): int
    {
        $packageRoot = dirname(__DIR__, 2);
        $stylesheetSource = $packageRoot.'/resources/css/auth-kit-starterkit.css';
        $stylesheetDestination = public_path('vendor/auth-kit/auth-kit-starterkit.css');

        if (! File::exists($stylesheetSource)) {
            $this->error("Package file is missing: {$stylesheetSource}");

            return self::FAILURE;
        }

        $patches = [];
        $headPath = resource_path('views/partials/head.blade.php');
        $headContents = File::get($headPath);
        $patchedHead = $this->injectStylesheetLink($headContents);

        if ($patchedHead === null) {
            $this->error('Could not find the Vite asset line in resources/views/partials/head.blade.php.');

            return self::FAILURE;
        }

        $patches[$headPath] = $patchedHead;

        foreach (['simple', 'card', 'split'] as $variant) {
            $layoutPath = resource_path("views/layouts/auth/{$variant}.blade.php");

            if (! File::exists($layoutPath)) {
                continue;
            }

            $patchedLayout = $this->markAuthLayout(File::get($layoutPath), $variant);

            if ($patchedLayout === null) {
                $this->error("Could not find a body element in {$layoutPath}.");

                return self::FAILURE;
            }

            $patches[$layoutPath] = $patchedLayout;
        }

        $securityPath = resource_path('views/pages/settings/security.blade.php');

        if (File::exists($securityPath)) {
            $patchedSecurity = $this->markSecurityPage(File::get($securityPath));

            if ($patchedSecurity === null) {
                $this->error("Could not find the root section in {$securityPath}.");

                return self::FAILURE;
            }

            $patches[$securityPath] = $patchedSecurity;
        }

        $destinations = array_keys($patches);
        $destinations[] = $stylesheetDestination;
        $existingFiles = array_filter(
            $destinations,
            fn (string $destination): bool => File::exists($destination),
        );

        if ($existingFiles !== [] && ! $this->option('force')) {
            $this->error('Some starter-kit files already exist. Re-run with --force to back them up and apply the Auth Kit.');

            foreach (array_values($existingFiles) as $destination) {
                $this->line("  {$destination}");
            }

            return self::FAILURE;
        }

        if (! $this->backUpExistingFiles(array_values($existingFiles))) {
            return self::FAILURE;
        }

        foreach ($patches as $destination => $contents) {
            File::ensureDirectoryExists(dirname($destination));

            if (File::put($destination, $contents) === false) {
                $this->error("Could not update {$destination}.");

                return self::FAILURE;
            }
        }

        File::ensureDirectoryExists(dirname($stylesheetDestination));

        if (! File::copy($stylesheetSource, $stylesheetDestination)) {
            $this->error("Could not install {$stylesheetDestination}.");

            return self::FAILURE;
        }

        $this->info('Laravel Auth Kit styles installed for the Livewire Starter Kit.');
        $this->line('Authentication and security page behavior remains in the starter kit views.');

        return self::SUCCESS;
    }

    private function installStandaloneViews(): int
    {
        $packageRoot = dirname(__DIR__, 2);
        $files = [
            $packageRoot.'/resources/views/components/auth-kit/layout.blade.php' => resource_path('views/components/auth-kit/layout.blade.php'),
            $packageRoot.'/resources/views/auth/login.blade.php' => resource_path('views/auth/login.blade.php'),
            $packageRoot.'/resources/views/auth/register.blade.php' => resource_path('views/auth/register.blade.php'),
            $packageRoot.'/resources/css/auth-kit.css' => public_path('vendor/auth-kit/auth-kit.css'),
        ];

        foreach (array_keys($files) as $source) {
            if (! File::exists($source)) {
                $this->error("Package file is missing: {$source}");

                return self::FAILURE;
            }
        }

        $existingFiles = array_filter(
            $files,
            fn (string $destination): bool => File::exists($destination),
        );

        if ($existingFiles !== [] && ! $this->option('force')) {
            $this->error('Some auth kit files already exist. Re-run with --force to replace them.');

            foreach (array_values($existingFiles) as $destination) {
                $this->line("  {$destination}");
            }

            return self::FAILURE;
        }

        if (! $this->backUpExistingFiles(array_values($existingFiles))) {
            return self::FAILURE;
        }

        foreach ($files as $source => $destination) {
            File::ensureDirectoryExists(dirname($destination));

            if (! File::copy($source, $destination)) {
                $this->error("Could not install {$destination}.");

                return self::FAILURE;
            }
        }

        $this->info('Laravel Auth Kit installed.');

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $destinations
     */
    private function backUpExistingFiles(array $destinations): bool
    {
        if ($destinations === []) {
            return true;
        }

        $backupDirectory = storage_path('app/auth-kit-backups/'.date('Ymd_His'));

        foreach ($destinations as $destination) {
            $relativePath = ltrim(str_replace(base_path(), '', $destination), DIRECTORY_SEPARATOR);
            $backupPath = $backupDirectory.DIRECTORY_SEPARATOR.$relativePath;
            File::ensureDirectoryExists(dirname($backupPath));

            if (! File::copy($destination, $backupPath)) {
                $this->error("Could not back up {$destination}.");

                return false;
            }
        }

        $this->info("Existing files backed up to {$backupDirectory}.");

        return true;
    }

    private function injectStylesheetLink(string $contents): ?string
    {
        $marker = '<!-- auth-kit-starterkit-styles -->';

        if (str_contains($contents, $marker)) {
            return $contents;
        }

        $viteLine = "@vite(['resources/css/app.css', 'resources/js/app.js'])";

        if (! str_contains($contents, $viteLine)) {
            return null;
        }

        $stylesheet = <<<'BLADE'

{{-- auth-kit-starterkit-styles --}}
@if (request()->routeIs('login', 'register', 'password.*', 'verification.*', 'two-factor.login', 'security.edit', 'settings.security'))
    <link rel="stylesheet" href="{{ asset('vendor/auth-kit/auth-kit-starterkit.css') }}">
@endif
{{-- /auth-kit-starterkit-styles --}}
BLADE;

        return str_replace($viteLine, $viteLine.$stylesheet, $contents);
    }

    private function markAuthLayout(string $contents, string $variant): ?string
    {
        if (preg_match('/<body\b[^>]*\bdata-auth-kit-starter=/i', $contents) === 1) {
            return $contents;
        }

        $marked = preg_replace_callback(
            '/<body\b([^>]*)>/i',
            fn (array $matches): string => '<body'.$matches[1].' data-auth-kit-starter="'.$variant.'">',
            $contents,
            1,
            $count,
        );

        return $count === 1 ? $marked : null;
    }

    private function markSecurityPage(string $contents): ?string
    {
        if (str_contains($contents, 'auth-kit-starter-security')) {
            return $contents;
        }

        $marked = preg_replace_callback(
            '/<section\b([^>]*)\bclass="([^"]*)"([^>]*)>/i',
            fn (array $matches): string => '<section'.$matches[1].'class="'.$matches[2].' auth-kit-starter-security"'.$matches[3].'>',
            $contents,
            1,
            $count,
        );

        return $count === 1 ? $marked : null;
    }
}
