<?php

namespace App\Providers;

use App\Models\MailConfig;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        $this->configureMail();
        RateLimiter::for('news-comments', function (Request $request) {
            return [
                Limit::perMinute(3)->by(
                    'minute:'.$request->ip()
                ),
                Limit::perHour(15)->by(
                    'hour:'.$request->ip()
                ),
            ];
        });
    }

    /**
     * Configure mail from database.
     */
    protected function configureMail(): void
    {
        if (! Schema::hasTable('mail_configs')) {
            return;
        }

        $settings = Cache::remember(
            'mail_config',
            now()->addHour(),
            fn () => MailConfig::first()
        );

        if (! $settings) {
            return;
        }

        Config::set('mail.default', $settings->mailer ?? 'smtp');

        Config::set('mail.mailers.smtp', [

            'transport' => $settings->mailer ?? 'smtp',

            'host' => $settings->host ?? '127.0.0.1',

            'port' => $settings->port ?? 2525,

            'username' => $settings->username,

            'password' => $settings->password,

            'encryption' => $settings->encryption,

            'timeout' => null,

            'auth_mode' => null,

        ]);

        Config::set('mail.from', [

            'address' => $settings->from_address ?? 'hello@example.com',

            'name' => $settings->from_name ?? config('app.name'),

        ]);
    }

    /**
     * Configure application defaults.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction()
        );

        Password::defaults(

            fn (): ?Password => app()->isProduction()

                ? Password::min(12)
                    ->mixedCase()
                    ->letters()
                    ->numbers()
                    ->symbols()
                    ->uncompromised()

                : null

        );
    }
}
