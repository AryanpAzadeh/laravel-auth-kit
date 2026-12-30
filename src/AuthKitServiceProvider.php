<?php

namespace AryanpAzadeh\LaravelAuthKit;

use AryanpAzadeh\LaravelAuthKit\Console\InstallAuthKitCommand;
use Illuminate\Support\ServiceProvider;

class AuthKitServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallAuthKitCommand::class,
            ]);
        }
    }
}
