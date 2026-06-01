<?php

namespace TheShit\Scaffold;

use Illuminate\Support\ServiceProvider;
use TheShit\Scaffold\Commands\GenerateCommand;
use TheShit\Scaffold\Commands\ValidateCommand;
use TheShit\Scaffold\Commands\WatchCommand;
use TheShit\Scaffold\Config\ScaffoldConfig;
use TheShit\Scaffold\Generators\BlueprintGenerator;

class ScaffoldServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ScaffoldConfig::class, function ($app) {
            return new ScaffoldConfig([]);
        });

        $this->app->singleton(BlueprintGenerator::class, function ($app) {
            return new BlueprintGenerator($app->make(ScaffoldConfig::class));
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                GenerateCommand::class,
                ValidateCommand::class,
                WatchCommand::class,
            ]);
        }
    }
}
