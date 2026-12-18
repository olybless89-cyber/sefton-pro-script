<?php

namespace App\Providers;

use League\Flysystem\Filesystem;
use League\Flysystem\Sftp\SftpAdapter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Schema;
use App\Support\TableCheck;
use App\Models\Settings;
use App\Models\SettingsCont;
use App\Models\TermsPrivacy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage as FacadesStorage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        FacadesStorage::extend('sftp', function ($app, $config) {
            return new Filesystem(new SftpAdapter($config));
        });

        Paginator::useBootstrap();

        // Sharing settings with all views (safe when tables/rows don't exist yet)
        // and when the database is unreachable, so artisan commands still run)
        $settings = $terms = $moreset = null;
        try {
            $settings = TableCheck::has('settings') ? Settings::where('id', '1')->first() : null;
            $terms = TableCheck::has('terms_privacies') ? TermsPrivacy::find(1) : null;
            $moreset = TableCheck::has('settings_conts') ? SettingsCont::find(1) : null;
        } catch (\Throwable $e) {
            report($e);
        }

        View::share('settings', $settings);
        View::share('terms', $terms);
        View::share('moresettings', $moreset);
        View::share('mod', $settings->modules ?? null);
    }
}
