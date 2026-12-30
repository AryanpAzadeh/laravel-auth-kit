<?php

namespace AryanpAzadeh\LaravelAuthKit\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class InstallAuthKitCommand extends Command
{
    protected $signature = 'auth-kit:install {--force : Apply changes without asking and back up existing files first}';

    protected $description = 'Install and configure the Laravel Auth Kit UI';

    public function handle(): int
    {
        $isLivewireStarterKit = $this->isLivewireStarterKit();
        $suggestions = $this->inspectProject($isLivewireStarterKit);

        if ($this->input->isInteractive()) {
            $this->showProjectSuggestions($suggestions);
        }

        $settings = $this->collectSettings($suggestions);

        if ($isLivewireStarterKit) {
            return $this->installLivewireStarterKit($settings);
        }

        return $this->installStandaloneViews($settings);
    }

    private function isLivewireStarterKit(): bool
    {
        return File::exists(resource_path('views/pages/auth/login.blade.php'))
            && File::exists(resource_path('views/layouts/auth/simple.blade.php'))
            && File::exists(resource_path('views/partials/head.blade.php'));
    }

    /**
     * @return array{
     *     project_type: string,
     *     app_name: string,
     *     locale: string,
     *     direction: string,
     *     direction_source: string,
     *     auth_layout: string,
     *     primary_color: string,
     *     color_source: string,
     *     logo_path: ?string,
     *     dark_logo_path: ?string
     * }
     */
    private function inspectProject(bool $isLivewireStarterKit): array
    {
        $locale = (string) config('app.locale', 'en');
        $defaultDirection = preg_match('/^(ar|fa|he|ur)(_|$)/i', $locale) === 1 ? 'rtl' : 'ltr';
        $directionSource = "locale {$locale}";
        $authLayout = 'standalone';

        if ($isLivewireStarterKit) {
            $authLayout = $this->detectAuthLayout();
            $layoutPath = resource_path('views/layouts/auth/'.($authLayout === 'standalone' ? 'simple' : $authLayout).'.blade.php');

            if (File::exists($layoutPath) && preg_match('/<html\b[^>]*\bdir=["\'](rtl|ltr)["\']/i', File::get($layoutPath), $matches) === 1) {
                $defaultDirection = strtolower($matches[1]);
                $directionSource = "current dir in {$authLayout}";
            }
        }

        [$primaryColor, $colorSource] = $this->detectPrimaryColor();

        return [
            'project_type' => $isLivewireStarterKit ? 'Livewire Starter Kit' : 'Laravel Blade',
            'app_name' => (string) config('app.name', 'Laravel'),
            'locale' => $locale,
            'direction' => $defaultDirection,
            'direction_source' => $directionSource,
            'auth_layout' => $authLayout,
            'primary_color' => $primaryColor,
            'color_source' => $colorSource,
            'logo_path' => $this->detectLogoPath(false),
            'dark_logo_path' => $this->detectLogoPath(true),
        ];
    }

    /**
     * @param  array{
     *     project_type: string,
     *     app_name: string,
     *     locale: string,
     *     direction: string,
     *     direction_source: string,
     *     auth_layout: string,
     *     primary_color: string,
     *     color_source: string,
     *     logo_path: ?string,
     *     dark_logo_path: ?string
     * }  $suggestions
     */
    private function showProjectSuggestions(array $suggestions): void
    {
        $this->newLine();
        $this->info('Project inspection complete:');
        $this->line("  Project type: {$suggestions['project_type']}");
        $this->line("  Application name: {$suggestions['app_name']}");
        $this->line("  Locale: {$suggestions['locale']}; suggested direction: {$suggestions['direction']} ({$suggestions['direction_source']})");
        $this->line("  Authentication layout: {$suggestions['auth_layout']}; this layout will be preserved.");
        $this->line("  Suggested color: {$suggestions['primary_color']} ({$suggestions['color_source']})");
        $this->line('  Logo: '.$this->formatDetectedPath($suggestions['logo_path']));

        if ($suggestions['dark_logo_path'] !== null) {
            $this->line('  Dark logo: '.$this->formatDetectedPath($suggestions['dark_logo_path']));
        }

        $this->newLine();
    }

    /**
     * @param  array{
     *     project_type: string,
     *     app_name: string,
     *     locale: string,
     *     direction: string,
     *     direction_source: string,
     *     auth_layout: string,
     *     primary_color: string,
     *     color_source: string,
     *     logo_path: ?string,
     *     dark_logo_path: ?string
     * }  $suggestions
     * @return array{primary_color: string, direction: string, logo_path: ?string, dark_logo_path: ?string}
     */
    private function collectSettings(array $suggestions): array
    {
        if (! $this->input->isInteractive()) {
            return [
                'primary_color' => $suggestions['primary_color'],
                'direction' => $suggestions['direction'],
                'logo_path' => null,
                'dark_logo_path' => null,
            ];
        }

        $primaryColor = $this->askForPrimaryColor($suggestions['primary_color']);
        $directionChoice = $this->choice(
            'Authentication page direction?',
            ['auto - follow the project locale', 'rtl - right to left', 'ltr - left to right'],
            $suggestions['direction'] === 'rtl' ? 1 : 2,
        );
        $direction = match (explode(' ', $directionChoice, 2)[0]) {
            'rtl' => 'rtl',
            'ltr' => 'ltr',
            default => $suggestions['direction'],
        };

        $logoPath = $this->askForLogoPath('Light logo file path', $suggestions['logo_path']);
        $darkLogoPath = $logoPath === null
            ? null
            : $this->askForLogoPath('Dark logo file path (optional)', $suggestions['dark_logo_path']);

        return [
            'primary_color' => $primaryColor,
            'direction' => $direction,
            'logo_path' => $logoPath,
            'dark_logo_path' => $darkLogoPath,
        ];
    }

    private function askForPrimaryColor(string $defaultColor): string
    {
        while (true) {
            $answer = trim((string) $this->ask('Primary brand color (hex)', $defaultColor));
            $color = $this->normalizeHexColor($answer);

            if ($color !== null) {
                return $color;
            }

            $this->error('Enter a color in #RRGGBB or #RGB format, for example #4654C7.');
        }
    }

    private function askForLogoPath(string $question, ?string $suggestedPath): ?string
    {
        while (true) {
            $answer = trim((string) $this->ask("{$question} (enter none to skip)", $suggestedPath ?? ''));

            if ($answer === '' && $suggestedPath === null) {
                return null;
            }

            if (in_array(strtolower($answer), ['none', 'no', '-'], true)) {
                return null;
            }

            $path = $this->resolveUserPath($answer);

            if (! is_file($path)) {
                $this->error("File not found: {$answer}");

                continue;
            }

            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

            if (! in_array($extension, ['png', 'jpg', 'jpeg', 'webp', 'svg'], true)) {
                $this->error('The logo must be a PNG, JPG, WEBP, or SVG file.');

                continue;
            }

            return realpath($path) ?: $path;
        }
    }

    private function resolveUserPath(string $path): string
    {
        if (str_starts_with($path, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }

    private function detectAuthLayout(): string
    {
        $layoutPath = resource_path('views/layouts/auth.blade.php');

        if (! File::exists($layoutPath)) {
            return 'simple';
        }

        $contents = File::get($layoutPath);

        foreach (['simple', 'card', 'split'] as $variant) {
            if (str_contains($contents, "auth.{$variant}")) {
                return $variant;
            }
        }

        return 'simple';
    }

    /**
     * @return array{string, string}
     */
    private function detectPrimaryColor(): array
    {
        $candidates = [
            [public_path('vendor/auth-kit/auth-kit-starterkit.css'), '/--auth-kit-primary:\s*(#[0-9a-f]{3,6})/i', 'existing Auth Kit CSS'],
            [public_path('vendor/auth-kit/auth-kit.css'), '/--auth-primary:\s*(#[0-9a-f]{3,6})/i', 'existing Auth Kit CSS'],
            [resource_path('css/app.css'), '/--color-accent:\s*(#[0-9a-f]{3,6})/i', 'resources/css/app.css'],
            [resource_path('css/app.css'), '/--color-primary:\s*(#[0-9a-f]{3,6})/i', 'resources/css/app.css'],
            [resource_path('css/app.css'), '/--primary:\s*(#[0-9a-f]{3,6})/i', 'resources/css/app.css'],
        ];

        foreach ($candidates as [$path, $pattern, $source]) {
            if (! File::exists($path) || preg_match($pattern, File::get($path), $matches) !== 1) {
                continue;
            }

            $color = $this->normalizeHexColor($matches[1]);

            if ($color !== null) {
                return [$color, $source];
            }
        }

        return ['#4654C7', 'Auth Kit default; no usable hex color found in CSS'];
    }

    private function detectLogoPath(bool $dark): ?string
    {
        $names = $dark
            ? [
                'vendor/auth-kit/logos/logo-dark.svg',
                'vendor/auth-kit/logos/logo-dark.png',
                'vendor/auth-kit/logos/logo-dark.webp',
                'logo-dark.svg',
                'logo-dark.png',
                'logo-dark.webp',
                'images/logo-dark.svg',
                'images/logo-dark.png',
                'images/logo-dark.webp',
            ]
            : [
                'vendor/auth-kit/logos/logo-light.svg',
                'vendor/auth-kit/logos/logo-light.png',
                'vendor/auth-kit/logos/logo-light.webp',
                'logo.svg',
                'logo.png',
                'logo.webp',
                'images/logo.svg',
                'images/logo.png',
                'images/logo.webp',
                'img/logo.svg',
                'img/logo.png',
                'img/logo.webp',
            ];

        foreach ($names as $relativePath) {
            $path = public_path($relativePath);

            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function formatDetectedPath(?string $path): string
    {
        if ($path === null) {
            return 'Not found; you can enter a path manually.';
        }

        return str_replace(base_path().DIRECTORY_SEPARATOR, '', $path);
    }

    /**
     * @param  array{primary_color: string, direction: string, logo_path: ?string, dark_logo_path: ?string}  $settings
     */
    private function installLivewireStarterKit(array $settings): int
    {
        $packageRoot = dirname(__DIR__, 2);
        $stylesheetSource = $packageRoot.'/resources/css/auth-kit-starterkit.css';
        $stylesheetDestination = public_path('vendor/auth-kit/auth-kit-starterkit.css');

        if (! File::exists($stylesheetSource)) {
            $this->error("Package file is missing: {$stylesheetSource}");

            return self::FAILURE;
        }

        $writes = [];
        $copies = [];
        $headPath = resource_path('views/partials/head.blade.php');
        $patchedHead = $this->injectStylesheetLink(File::get($headPath));

        if ($patchedHead === null) {
            $this->error('Could not find the Vite asset line in resources/views/partials/head.blade.php.');

            return self::FAILURE;
        }

        $writes[$headPath] = $patchedHead;
        [$lightLogoAsset, $darkLogoAsset] = $this->prepareLogoAssets($settings, $copies);

        foreach (['simple', 'card', 'split'] as $variant) {
            $layoutPath = resource_path("views/layouts/auth/{$variant}.blade.php");

            if (! File::exists($layoutPath)) {
                continue;
            }

            $patchedLayout = $this->configureAuthLayout(
                File::get($layoutPath),
                $variant,
                $settings['direction'],
                $lightLogoAsset,
                $darkLogoAsset,
            );

            if ($patchedLayout === null) {
                $this->error("Could not apply the Auth Kit layout settings to {$layoutPath}.");

                return self::FAILURE;
            }

            $writes[$layoutPath] = $patchedLayout;
        }

        $securityPath = resource_path('views/pages/settings/security.blade.php');

        if (File::exists($securityPath)) {
            $patchedSecurity = $this->markSecurityPage(File::get($securityPath));

            if ($patchedSecurity === null) {
                $this->error("Could not find the root section in {$securityPath}.");

                return self::FAILURE;
            }

            $writes[$securityPath] = $patchedSecurity;
        }

        $writes[$stylesheetDestination] = $this->applyPrimaryColor(
            File::get($stylesheetSource),
            $settings['primary_color'],
            'starter-kit',
        );

        return $this->saveInstallFiles($writes, $copies, 'Livewire Starter Kit', $settings['primary_color']);
    }

    /**
     * @param  array{primary_color: string, direction: string, logo_path: ?string, dark_logo_path: ?string}  $settings
     */
    private function installStandaloneViews(array $settings): int
    {
        $packageRoot = dirname(__DIR__, 2);
        $files = [
            $packageRoot.'/resources/views/components/auth-kit/layout.blade.php' => resource_path('views/components/auth-kit/layout.blade.php'),
            $packageRoot.'/resources/views/auth/login.blade.php' => resource_path('views/auth/login.blade.php'),
            $packageRoot.'/resources/views/auth/register.blade.php' => resource_path('views/auth/register.blade.php'),
        ];

        foreach (array_keys($files) as $source) {
            if (! File::exists($source)) {
                $this->error("Package file is missing: {$source}");

                return self::FAILURE;
            }
        }

        $writes = [];
        $copies = [];
        [$lightLogoAsset, $darkLogoAsset] = $this->prepareLogoAssets($settings, $copies);

        foreach ($files as $source => $destination) {
            $contents = File::get($source);

            if (in_array($destination, [
                resource_path('views/auth/login.blade.php'),
                resource_path('views/auth/register.blade.php'),
            ], true)) {
                $contents = $this->configureStandaloneView(
                    $contents,
                    $settings['direction'],
                    $lightLogoAsset,
                    $darkLogoAsset,
                );
            }

            $writes[$destination] = $contents;
        }

        $stylesheetSource = $packageRoot.'/resources/css/auth-kit.css';
        $stylesheetDestination = public_path('vendor/auth-kit/auth-kit.css');

        if (! File::exists($stylesheetSource)) {
            $this->error("Package file is missing: {$stylesheetSource}");

            return self::FAILURE;
        }

        $writes[$stylesheetDestination] = $this->applyPrimaryColor(
            File::get($stylesheetSource),
            $settings['primary_color'],
            'standalone',
        );

        return $this->saveInstallFiles($writes, $copies, 'Laravel Blade', $settings['primary_color']);
    }

    /**
     * @param  array{primary_color: string, direction: string, logo_path: ?string, dark_logo_path: ?string}  $settings
     * @param  array<string, string>  $copies
     * @return array{?string, ?string}
     */
    private function prepareLogoAssets(array $settings, array &$copies): array
    {
        $lightLogoAsset = $this->addLogoCopy($settings['logo_path'], 'logo-light', $copies);
        $darkLogoAsset = $this->addLogoCopy($settings['dark_logo_path'], 'logo-dark', $copies);

        return [$lightLogoAsset, $darkLogoAsset];
    }

    /**
     * @param  array<string, string>  $copies
     */
    private function addLogoCopy(?string $source, string $name, array &$copies): ?string
    {
        if ($source === null) {
            return null;
        }

        $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION));
        $asset = "vendor/auth-kit/logos/{$name}.{$extension}";
        $destination = public_path($asset);

        if (realpath($source) !== realpath($destination)) {
            $copies[$destination] = $source;
        }

        return $asset;
    }

    /**
     * @param  array<string, string>  $writes
     * @param  array<string, string>  $copies
     */
    private function saveInstallFiles(array $writes, array $copies, string $projectType, string $primaryColor): int
    {
        $destinations = array_merge(array_keys($writes), array_keys($copies));
        $existingFiles = array_values(array_filter(
            $destinations,
            fn (string $destination): bool => File::exists($destination),
        ));

        if (! $this->confirmExistingFiles($existingFiles)) {
            return self::FAILURE;
        }

        if (! $this->backUpExistingFiles($existingFiles)) {
            return self::FAILURE;
        }

        foreach ($writes as $destination => $contents) {
            File::ensureDirectoryExists(dirname($destination));

            if (File::put($destination, $contents) === false) {
                $this->error("Could not update {$destination}.");

                return self::FAILURE;
            }
        }

        foreach ($copies as $destination => $source) {
            File::ensureDirectoryExists(dirname($destination));

            if (! File::copy($source, $destination)) {
                $this->error("Could not install {$destination}.");

                return self::FAILURE;
            }
        }

        $this->info("Laravel Auth Kit installed for {$projectType}.");
        $this->line("Primary color: {$primaryColor}");

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $existingFiles
     */
    private function confirmExistingFiles(array $existingFiles): bool
    {
        if ($existingFiles === [] || $this->option('force')) {
            return true;
        }

        if (! $this->input->isInteractive()) {
            $this->error('Some destination files already exist. Run interactively or pass --force to back them up and replace them.');

            return false;
        }

        $this->warn('These files will be backed up to storage/app/auth-kit-backups/ before being changed:');

        foreach ($existingFiles as $path) {
            $this->line("  {$path}");
        }

        return $this->confirm('Continue and update the existing files?', true);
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

    private function applyPrimaryColor(string $stylesheet, string $primaryColor, string $projectType): string
    {
        if ($projectType === 'starter-kit') {
            $stylesheet = preg_replace(
                '/(--auth-kit-primary:\s*)#[0-9a-f]{6}/i',
                '$1'.$primaryColor,
                $stylesheet,
            ) ?? $stylesheet;

            return preg_replace(
                '/(--color-accent-foreground:\s*)#[0-9a-f]{3,6}/i',
                '$1'.$this->contrastingColor($primaryColor),
                $stylesheet,
            ) ?? $stylesheet;
        }

        $stylesheet = preg_replace(
            '/(--auth-primary:\s*)#[0-9a-f]{3,6}/i',
            '$1'.$primaryColor,
            $stylesheet,
        ) ?? $stylesheet;

        return preg_replace(
            '/(--auth-button-text:\s*)#[0-9a-f]{3,6}/i',
            '$1'.$this->contrastingColor($primaryColor),
            $stylesheet,
        ) ?? $stylesheet;
    }

    private function configureAuthLayout(
        string $contents,
        string $variant,
        string $direction,
        ?string $lightLogoAsset,
        ?string $darkLogoAsset,
    ): ?string {
        if (preg_match('/<body\b[^>]*\bdata-auth-kit-starter=["\'][^"\']*["\']/i', $contents) === 1) {
            $contents = preg_replace(
                '/(data-auth-kit-starter=["\'])[^"\']*(["\'])/i',
                '$1'.$variant.'$2',
                $contents,
                1,
            ) ?? '';
        } else {
            $contents = preg_replace_callback(
                '/<body\b([^>]*)>/i',
                fn (array $matches): string => '<body'.$matches[1].' data-auth-kit-starter="'.$variant.'">',
                $contents,
                1,
                $bodyCount,
            ) ?? '';

            if ($bodyCount !== 1) {
                return null;
            }
        }

        if ($direction !== 'auto') {
            $contents = $this->setHtmlDirection($contents, $direction);

            if ($contents === '') {
                return null;
            }
        }

        $themeToggle = <<<'BLADE'
{{-- auth-kit-theme-toggle --}}
<button type="button" class="auth-kit-starter-theme-toggle" x-data x-on:click="$flux.appearance = $flux.dark ? 'light' : 'dark'" :aria-label="$flux.dark ? 'Switch to light mode' : 'Switch to dark mode'" :title="$flux.dark ? 'Switch to light mode' : 'Switch to dark mode'">
    <svg class="auth-kit-starter-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z" /></svg>
    <svg class="auth-kit-starter-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="12" cy="12" r="4" /><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5" /></svg>
</button>
{{-- /auth-kit-theme-toggle --}}
BLADE;

        if (! str_contains($contents, '{{-- auth-kit-theme-toggle --}}')) {
            $contents = preg_replace_callback('/<\/body\s*>/i', fn (): string => $themeToggle."\n</body>", $contents, 1, $count) ?? '';

            if ($count !== 1) {
                return null;
            }
        }

        if ($lightLogoAsset === null) {
            return $contents;
        }

        $logoMarkup = $this->makeStarterKitLogoMarkup($lightLogoAsset, $darkLogoAsset);
        $logoPattern = '/\{\{-- auth-kit-starter-logo --\}\}.*?\{\{-- \/auth-kit-starter-logo --\}\}/s';

        if (preg_match($logoPattern, $contents) === 1) {
            $contents = preg_replace_callback(
                $logoPattern,
                fn (array $matches): string => $logoMarkup,
                $contents,
            ) ?? '';

            return $contents === '' ? null : $contents;
        }

        $contents = preg_replace_callback(
            '/<x-app-logo-icon\b[^>]*\/>/i',
            fn (array $matches): string => $logoMarkup,
            $contents,
            -1,
            $logoCount,
        ) ?? '';

        return $logoCount > 0 && $contents !== '' ? $contents : null;
    }

    private function makeStarterKitLogoMarkup(string $lightLogoAsset, ?string $darkLogoAsset): string
    {
        $markup = "{{-- auth-kit-starter-logo --}}\n<img class=\"auth-kit-starter-logo auth-kit-starter-logo--light\" src=\"{{ asset('{$lightLogoAsset}') }}\" alt=\"\" aria-hidden=\"true\">";

        if ($darkLogoAsset !== null) {
            $markup .= "\n<img class=\"auth-kit-starter-logo auth-kit-starter-logo--dark\" src=\"{{ asset('{$darkLogoAsset}') }}\" alt=\"\" aria-hidden=\"true\">";
        }

        return $markup."\n{{-- /auth-kit-starter-logo --}}";
    }

    private function setHtmlDirection(string $contents, string $direction): string
    {
        $contents = preg_replace_callback(
            '/<html\b((?:"[^"]*"|\'[^\']*\'|[^\'">])*)>/i',
            function (array $matches) use ($direction): string {
                $attributes = preg_replace('/\s+dir=["\'][^"\']*["\']/i', '', $matches[1]) ?? $matches[1];

                return '<html'.$attributes.' dir="'.$direction.'">';
            },
            $contents,
            1,
            $count,
        ) ?? '';

        return $count === 1 ? $contents : '';
    }

    private function configureStandaloneView(
        string $contents,
        string $direction,
        ?string $lightLogoAsset,
        ?string $darkLogoAsset,
    ): string {
        $attributes = [];

        if ($lightLogoAsset !== null) {
            $attributes[] = 'logo="{{ asset(\''.$lightLogoAsset.'\') }}"';
        }

        if ($darkLogoAsset !== null) {
            $attributes[] = 'dark-logo="{{ asset(\''.$darkLogoAsset.'\') }}"';
        }

        if ($direction !== 'auto') {
            $attributes[] = 'direction="'.$direction.'"';
        }

        if ($attributes === []) {
            return $contents;
        }

        return preg_replace_callback(
            '/<x-auth-kit\.layout\b([^>]*)>/i',
            fn (array $matches): string => '<x-auth-kit.layout'.$matches[1].' '.implode(' ', $attributes).'>',
            $contents,
            1,
            $count,
        ) ?? $contents;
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

    private function injectStylesheetLink(string $contents): ?string
    {
        if (str_contains($contents, '{{-- auth-kit-starterkit-styles --}}')
            || str_contains($contents, '<!-- auth-kit-starterkit-styles -->')) {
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

    private function normalizeHexColor(string $color): ?string
    {
        $color = trim($color);

        if (preg_match('/^#?([0-9a-f]{3})$/i', $color, $matches) === 1) {
            return '#'.strtoupper(implode('', array_map(
                fn (string $digit): string => $digit.$digit,
                str_split($matches[1]),
            )));
        }

        if (preg_match('/^#?([0-9a-f]{6})$/i', $color, $matches) === 1) {
            return '#'.strtoupper($matches[1]);
        }

        return null;
    }

    private function contrastingColor(string $hexColor): string
    {
        $channels = sscanf(ltrim($hexColor, '#'), '%02x%02x%02x');
        $linear = array_map(
            fn (int $channel): float => ($channel / 255) <= 0.04045
                ? ($channel / 255) / 12.92
                : ((($channel / 255) + 0.055) / 1.055) ** 2.4,
            $channels,
        );
        $luminance = (0.2126 * $linear[0]) + (0.7152 * $linear[1]) + (0.0722 * $linear[2]);

        return $luminance > 0.179 ? '#171923' : '#FFFFFF';
    }
}
