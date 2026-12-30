# Laravel Auth Kit

A reusable, RTL-friendly login and registration UI for Laravel Blade. When installed in the [official Livewire Starter Kit](https://github.com/laravel/livewire-starter-kit), the kit styles its existing authentication and security screens, including two-factor authentication and passkey flows.

## Install in a Laravel project

Paste this one line in the Laravel project root:

```sh
composer config repositories.auth-kit vcs https://github.com/AryanpAzadeh/laravel-auth-kit.git && composer require aryanpazadeh/laravel-auth-kit:^1.0 && php artisan auth-kit:install --force
```

The installer detects the Livewire Starter Kit and adds its stylesheet to the existing auth pages and the account security page. It keeps the starter kit's Blade views, routes, Livewire actions, validation, optional Chisel 2FA sections, and passkey components in place. The stylesheet follows the starter kit's current light or dark mode.

For other Laravel Blade projects, the installer copies the standalone login and registration views and layout component. Those views use the standard Laravel auth route names: `login`, `register`, and optionally `password.request`.

Existing files are backed up under `storage/app/auth-kit-backups/` before the installer changes them.

## Manual install

In a Livewire Starter Kit project, copy `resources/css/auth-kit-starterkit.css` to `public/vendor/auth-kit/auth-kit-starterkit.css`, add a conditional stylesheet link to `resources/views/partials/head.blade.php`, add a `data-auth-kit-starter` attribute to the auth layout body element, and add `auth-kit-starter-security` to the root section in `resources/views/pages/settings/security.blade.php`.

In another Laravel project, copy `resources/views/components/auth-kit/layout.blade.php` and `resources/views/auth/*.blade.php` into the matching paths, then copy `resources/css/auth-kit.css` to `public/vendor/auth-kit/auth-kit.css`.

## License

MIT. See [LICENSE](LICENSE).
