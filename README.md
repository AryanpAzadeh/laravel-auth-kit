# Laravel Auth Kit

A reusable login and registration page for Laravel Blade. It carries the centered card and patterned frame from the Sotoon auth screens, with responsive layout, right-to-left support, validation feedback, and a persisted light/dark theme switch.

The views use standard Laravel auth route names: `login`, `register`, and optionally `password.request`. The package does not require BlatUI, Livewire, Tailwind, Alpine, or a JavaScript package.

## Install in a Laravel project

Paste this one line in the Laravel project root:

```sh
composer config repositories.auth-kit vcs https://github.com/AryanpAzadeh/laravel-auth-kit.git && composer require aryanpazadeh/laravel-auth-kit:^1.0 && php artisan auth-kit:install --force
```

The installer copies the Blade component and the login/registration views into `resources/views`, then copies the standalone stylesheet into `public/vendor/auth-kit/`. If any destination already exists, it saves a timestamped backup under `storage/app/auth-kit-backups/` before replacing it.

The project should expose the standard Laravel auth routes. If its route names differ, update the `route(...)` calls in the installed views. Set `brand-name`, `home-url`, `logo`, `dark-logo`, and `direction` on `<x-auth-kit.layout>` in each view to customize the branding.

## Manual install

Copy the package's `resources/views/components/auth-kit/layout.blade.php` and `resources/views/auth/*.blade.php` into the matching paths in the Laravel app, then copy `resources/css/auth-kit.css` to `public/vendor/auth-kit/auth-kit.css`.

## License

MIT. See [LICENSE](LICENSE).
