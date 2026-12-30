<?php

namespace AryanpAzadeh\LaravelAuthKit\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class InstallAuthKitCommand extends Command
{
    protected $signature = 'auth-kit:install {--force : Replace existing files and back them up first}';

    protected $description = 'Install the Laravel Auth Kit login and registration views';

    public function handle(): int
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

        if ($existingFiles !== []) {
            $backupDirectory = storage_path('app/auth-kit-backups/'.date('Ymd_His'));

            foreach (array_values($existingFiles) as $destination) {
                $relativePath = ltrim(str_replace(base_path(), '', $destination), DIRECTORY_SEPARATOR);
                $backupPath = $backupDirectory.DIRECTORY_SEPARATOR.$relativePath;
                File::ensureDirectoryExists(dirname($backupPath));

                if (! File::copy($destination, $backupPath)) {
                    $this->error("Could not back up {$destination}.");

                    return self::FAILURE;
                }
            }

            $this->info("Existing files backed up to {$backupDirectory}.");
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
}
