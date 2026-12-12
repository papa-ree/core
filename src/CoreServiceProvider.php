<?php

namespace Bale\Core;

use Bale\Core\Commands\AllowEntranceGateIpCommand;
use Bale\Core\Commands\CleanActivityLogCommand;
use Bale\Core\Commands\CoreProfileCheckCommand;
use Bale\Core\Commands\InstallCommand;
use Bale\Core\Commands\MigrateWpMediaCommand;
use Bale\Core\Commands\MigrateWpSqlCommand;
use Bale\Core\Commands\MigrateWpThumbnailsCommand;
use Bale\Core\Commands\PublishErrorCommand;
use Bale\Core\Commands\PublishMigrationCommand;
use Bale\Core\Commands\SeedRegionsCommand;
use Bale\Core\Commands\SyncPermissionsCommand;
use Bale\Core\Commands\WpMigrationRedispatchCommand;
use Bale\Core\Commands\WpMigrationStatusCommand;
use Bale\Core\Middleware\CheckLoginRateLimit;
use Bale\Core\Middleware\RestrictEntranceGate;
use Bale\Core\Middleware\SetLocale;
use Bale\Core\Middleware\VerifyCaptcha;
use Bale\Core\Models\UserProfile;
use Bale\Core\Services\MenuRegistry;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Component as LivewireComponent;
use Livewire\Livewire;
use Minishlink\WebPush\WebPush;
use NotificationChannels\WebPush\WebPushChannel;
use Spatie\Activitylog\Actions\CleanActivityLogAction;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\Finder\Finder;

class CoreServiceProvider extends ServiceProvider
{
    /**
     * Method register()
     *
     * Digunakan untuk mendaftarkan service, binding, atau command
     * ke dalam service container Laravel.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/core.php',
            'core'
        );

        // Daftarkan MenuRegistry sebagai singleton agar state-nya persisten
        // selama satu request lifecycle.
        $this->app->singleton(MenuRegistry::class);

        $this->registerCommands();

        $this->registerWebPushLogger();
    }

    /**
     * minishlink/web-push memakai trigger_error(E_USER_NOTICE) saat ekstensi
     * GMP/BCMath tidak ada; Laravel mengubah notice itu menjadi ErrorException
     * sehingga pengiriman push ikut gagal. Beri library logger agar peringatan
     * tetap tercatat sebagai notice, bukan error.
     */
    protected function registerWebPushLogger(): void
    {
        if (! class_exists(WebPushChannel::class) || ! class_exists(WebPush::class)) {
            return;
        }

        // Binding vendor didaftarkan saat boot; tunggu semua provider selesai.
        $this->app->booted(function (): void {
            $this->app->when(WebPushChannel::class)
                ->needs(WebPush::class)
                ->give(fn (): WebPush => $this->makeWebPush());
        });
    }

    protected function makeWebPush(): WebPush
    {
        $config = (array) config('webpush');
        $vapid = (array) ($config['vapid'] ?? []);
        $options = (array) ($config['client_options'] ?? []);
        $auth = [];

        if (! empty($vapid['public_key']) && ! empty($vapid['private_key'])) {
            $auth['VAPID'] = [
                'publicKey' => $vapid['public_key'],
                'privateKey' => $vapid['private_key'],
                'subject' => ! empty($vapid['subject']) ? $vapid['subject'] : url('/'),
            ];

            if (! empty($vapid['pem_file'])) {
                $auth['VAPID']['pemFile'] = Str::startsWith($vapid['pem_file'], 'storage')
                    ? base_path($vapid['pem_file'])
                    : $vapid['pem_file'];
            }
        }

        $client = version_compare(Application::VERSION, '13.13.0', '<')
            ? new Client(['timeout' => 30, ...$options])
            : Http::timeout(30)->withOptions($options)->buildClient();

        return (new WebPush(
            $auth,
            [],
            $client,
            new HttpFactory,
            new HttpFactory,
            null,
            logger(),
        ))
            ->setReuseVAPIDHeaders(true)
            ->setAutomaticPadding($config['automatic_padding'] ?? true);
    }

    protected function registerCommands(): void
    {
        $commands = [
            'command.core:install' => InstallCommand::class,
            'command.core:permissions:sync' => SyncPermissionsCommand::class,
            'command.core:publish-migration' => PublishMigrationCommand::class,
            'command.core:seed-regions' => SeedRegionsCommand::class,
            'command.core:publish-error' => PublishErrorCommand::class,
            'command.core:clean-activity-log' => CleanActivityLogCommand::class,
            'command.core:entrance-gate:allow' => AllowEntranceGateIpCommand::class,
            'command.core:profile-check' => CoreProfileCheckCommand::class,
            'command.core:migrate-wp-media' => MigrateWpMediaCommand::class,
            'command.core:migrate-wp-sql' => MigrateWpSqlCommand::class,
            'command.core:migrate-wp-thumbnails' => MigrateWpThumbnailsCommand::class,
            'command.core:wp-migration-status' => WpMigrationStatusCommand::class,
            'command.core:wp-migration-redispatch' => WpMigrationRedispatchCommand::class,
        ];

        foreach ($commands as $key => $class) {
            $this->app->bind($key, $class);
        }

        $this->commands(array_keys($commands));
    }

    /**
     * Method boot()
     *
     * Dipanggil setelah semua service diregistrasi.
     * Digunakan untuk load resource seperti:
     * - view
     * - migration
     * - konfigurasi
     * - Livewire component
     */
    public function boot(): void
    {
        // Relasi profil disediakan package agar model User milik app host tidak
        // perlu diubah manual (deploy package saja sudah cukup).
        Model::resolveRelationUsing('profile', fn (Model $model) => $model->hasOne(UserProfile::class, 'user_uuid', 'uuid'));

        app('router')->aliasMiddleware('recaptcha', VerifyCaptcha::class);
        app('router')->aliasMiddleware('role', RoleMiddleware::class);
        app('router')->aliasMiddleware('permission', PermissionMiddleware::class);
        app('router')->aliasMiddleware('role_or_permission', RoleOrPermissionMiddleware::class);
        app('router')->aliasMiddleware('check_login_rate_limit', CheckLoginRateLimit::class);
        app('router')->aliasMiddleware('entrance_gate', RestrictEntranceGate::class);

        // Register custom localization middleware to the web group
        app('router')->pushMiddlewareToGroup('web', SetLocale::class);
        // app('router')->aliasMiddleware('abilities', CheckAbilities::class);
        // app('router')->aliasMiddleware('ability', CheckForAnyAbility::class);
        // 'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
        // 'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
        // 'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        // 'abilities' => \Laravel\Sanctum\Http\Middleware\CheckAbilities::class,
        // 'ability' => \Laravel\Sanctum\Http\Middleware\CheckForAnyAbility::class,
        $this->app->booted(function () {
            $this->loadRoutesFrom(__DIR__.'/../routes/auth.php');
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
            $this->configureActivityLog();
            $this->registerSchedule();
            $this->discoverPackageMenus();
        });

        $this->offerPublishing();
        $this->registerViews();
        $this->registerBladeComponents();
        $this->registerLivewire4Namespaces();
        $this->registerLivewireComponents();
    }

    /**
     * Mendaftarkan namespace untuk Livewire 4 Single-File Components
     */
    protected function registerLivewire4Namespaces(): void
    {
        Livewire::addNamespace(
            'core-shared-components',
            __DIR__.'/../resources/views/livewire/shared-components'
        );
    }

    protected function registerViews(): void
    {
        $this->loadViewsFrom(
            __DIR__.'/../resources/views',
            'core'
        );
    }

    protected function registerBladeComponents(): void
    {
        $componentPath = __DIR__.'/../resources/views/components';

        if (File::isDirectory($componentPath)) {
            foreach (File::allFiles($componentPath) as $file) {
                if ($file->getExtension() === 'blade') {
                    $componentName = str_replace('.blade.php', '', $file->getFilename());
                    // Register as <x-your-package-alias-component-name />
                    Blade::component('core::'.$componentName, 'core::'.$componentName);
                }
            }
        }
    }

    /**
     * Publish file agar bisa diubah oleh user.
     */
    protected function offerPublishing(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        // Publish config
        $this->publishes([
            __DIR__.'/../config/core.php' => config_path('core.php'),
        ], 'core-config');

        $this->publishes([
            __DIR__.'/../config/activitylog.php' => config_path('activitylog.php'),
        ], 'core-config');

        $this->publishes($this->getMigrations(), 'core:migrations');

        $this->publishes([
            __DIR__.'/../resources/js/' => resource_path('js/'),
        ], 'core:assets');

        // Publish error views
        $this->publishes([
            __DIR__.'/../resources/views/errors/' => resource_path('views/errors/'),
        ], 'core:error-views');

        // Publish lang files
        $this->publishes([
            __DIR__.'/../resources/lang/' => base_path('lang/'),
        ], 'core:lang');
    }

    /**
     * Mengambil semua file migration dari direktori package.
     */
    protected function getMigrations(): array
    {
        $migrations = [];
        $sourcePath = __DIR__.'/../database/migrations/';

        // Pastikan direktori ada
        if (! is_dir($sourcePath)) {
            return $migrations;
        }

        // Loop semua file migration (baik .php maupun .stub)
        foreach (glob($sourcePath.'*.{php,stub}', GLOB_BRACE) as $file) {
            $filename = basename($file);

            // Jika file stub, ganti menjadi nama migration yang benar di aplikasi
            $targetFile = $this->getMigrationFileName($filename);

            $migrations[$file] = $targetFile;
        }

        return $migrations;
    }

    /**
     * Membuat nama file migration yang sesuai dengan timestamp laravel.
     */
    protected function getMigrationFileName(string $filename): string
    {
        $timestamp = date('Y_m_d_His');

        // Strip .php.stub → .php, or .stub → .php
        $migrationName = preg_replace('/\.php\.stub$/', '.php', $filename);
        $migrationName = preg_replace('/\.stub$/', '.php', $migrationName);

        return database_path('migrations/'.$timestamp.'_'.$migrationName);
    }

    protected function registerLivewireComponents(): void
    {
        $namespace = 'Bale\\Core\\Livewire';
        $basePath = __DIR__.'/Livewire';

        // Jika folder Livewire tidak ada, hentikan proses
        if (! is_dir($basePath)) {
            return;
        }

        $finder = new Finder;
        $finder->files()->in($basePath)->name('*.php');

        foreach ($finder as $file) {
            $relativePathname = $file->getRelativePathname();

            // Normalisasi path (Windows/Linux)
            $nsPath = str_replace(['/', '\\'], '\\', $relativePathname);

            // Konversi ke FQCN (Fully Qualified Class Name)
            $class = $namespace.'\\'.Str::beforeLast($nsPath, '.php');

            // Skip jika class tidak ditemukan
            if (! class_exists($class)) {
                continue;
            }

            // Skip jika bukan turunan Livewire\Component
            if (! is_subclass_of($class, LivewireComponent::class)) {
                continue;
            }

            // Buat alias berdasarkan struktur folder (kebab-case)
            $withoutExt = Str::replaceLast('.php', '', $relativePathname);
            $segments = preg_split('#[\\/\\\\]#', $withoutExt);
            $kebab = array_map(fn ($s) => Str::kebab($s), $segments);

            $alias = 'core.'.implode('.', $kebab);

            // Registrasi komponen ke Livewire
            Livewire::component($alias, $class);
        }
    }

    /**
     * Override activitylog config dengan konfigurasi bale-core.
     * Dilakukan di booted callback agar berjalan setelah Spatie ActivityLogServiceProvider.
     */
    protected function configureActivityLog(): void
    {
        $activityLogConfig = require __DIR__.'/../config/activitylog.php';

        config(['activitylog' => array_merge(config('activitylog', []), $activityLogConfig)]);
    }

    protected function registerSchedule(): void
    {
        Schedule::call(function () {
            $days = config('activitylog.clean_after_days', 90);
            app(CleanActivityLogAction::class)->execute($days);
        })->dailyAt('02:00')->timezone('Asia/Jakarta');
    }

    /**
     * Auto-discover file menu.php dari semua ServiceProvider yang terdaftar.
     * Hanya provider dengan namespace Bale\, Nawasara\, atau Paparee\ yang diproses.
     */
    protected function discoverPackageMenus(): void
    {
        $registry = $this->app->make(MenuRegistry::class);

        foreach (array_keys($this->app->getLoadedProviders()) as $provider) {
            if (
                str_starts_with($provider, 'Bale\\') ||
                str_starts_with($provider, 'Nawasara\\') ||
                str_starts_with($provider, 'Paparee\\')
            ) {
                $registry->registerFromProvider($provider);
            }
        }
    }
}
