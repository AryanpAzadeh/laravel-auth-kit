@props([
    'title' => config('app.name', 'Laravel'),
    'brandName' => config('app.name', 'Laravel'),
    'homeUrl' => url('/'),
    'logo' => null,
    'darkLogo' => null,
    'direction' => 'rtl',
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    <script>
        (() => {
            let theme = null;

            try {
                theme = window.localStorage.getItem('auth-kit-theme');
            } catch (error) {
                theme = null;
            }

            if (theme !== 'light' && theme !== 'dark') {
                theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }

            document.documentElement.dataset.authTheme = theme;
        })();
    </script>
    <link rel="stylesheet" href="{{ asset('vendor/auth-kit/auth-kit.css') }}">
</head>
<body class="auth-kit">
    <main class="auth-kit__page">
        <button
            class="auth-kit__theme-toggle"
            type="button"
            data-auth-theme-toggle
            aria-label="فعال‌کردن حالت تاریک"
            title="فعال‌کردن حالت تاریک"
        >
            <svg data-auth-icon="moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z" />
            </svg>
            <svg data-auth-icon="sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <circle cx="12" cy="12" r="4" />
                <path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5" />
            </svg>
        </button>

        <section class="auth-kit__content">
            <header class="auth-kit__header">
                <a class="auth-kit__brand" href="{{ $homeUrl }}" aria-label="{{ $brandName }}، صفحهٔ اصلی">
                    @if ($logo && $darkLogo)
                        @if ($logo)
                            <img class="auth-kit__logo auth-kit__logo--light" src="{{ $logo }}" alt="{{ $brandName }}">
                        @endif
                        @if ($darkLogo)
                            <img class="auth-kit__logo auth-kit__logo--dark" src="{{ $darkLogo }}" alt="{{ $brandName }}">
                        @endif
                    @elseif ($logo || $darkLogo)
                        <img class="auth-kit__logo" src="{{ $logo ?: $darkLogo }}" alt="{{ $brandName }}">
                    @else
                        {{ $brandName }}
                    @endif
                </a>
                {{ $header ?? '' }}
            </header>

            {{ $slot }}
        </section>

        <div class="auth-kit__rail auth-kit__rail--start" aria-hidden="true"></div>
        <div class="auth-kit__rail auth-kit__rail--end" aria-hidden="true"></div>
        <div class="auth-kit__line auth-kit__line--top" aria-hidden="true"></div>
        <div class="auth-kit__line auth-kit__line--bottom" aria-hidden="true"></div>
    </main>

    <script>
        (() => {
            const button = document.querySelector('[data-auth-theme-toggle]');

            if (! button) {
                return;
            }

            const updateTheme = (theme) => {
                document.documentElement.dataset.authTheme = theme;
                document.body.dataset.authTheme = theme;

                const nextThemeLabel = theme === 'dark' ? 'فعال‌کردن حالت روشن' : 'فعال‌کردن حالت تاریک';
                button.setAttribute('aria-label', nextThemeLabel);
                button.setAttribute('title', nextThemeLabel);
            };

            updateTheme(document.documentElement.dataset.authTheme || 'light');

            button.addEventListener('click', () => {
                const nextTheme = document.documentElement.dataset.authTheme === 'dark' ? 'light' : 'dark';
                updateTheme(nextTheme);

                try {
                    window.localStorage.setItem('auth-kit-theme', nextTheme);
                } catch (error) {
                    // The current page still changes theme when storage is unavailable.
                }
            });
        })();
    </script>
</body>
</html>
