<?php

namespace App\Providers;

use App\Models\SmtpSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** Cache key for the SMTP row; SettingController::SmtpUpdate() clears it. */
    public const SMTP_CACHE_KEY = 'smtp_settings';

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->guardProductionDebug();
        $this->applySmtpSettings();
    }

    /**
     * APP_DEBUG=true in production shows stack traces, .env values and SQL to visitors.
     * If the server was deployed that way by mistake, turn debug off and log it loudly.
     */
    protected function guardProductionDebug(): void
    {
        if ($this->app->environment('production') && config('app.debug')) {
            Config::set('app.debug', false);
            Log::critical('APP_DEBUG=true in production: debug output was forced off. Set APP_DEBUG=false in .env.');
        }
    }

    /**
     * Use the SMTP settings saved by the admin, if any.
     *
     * Before: Schema::hasTable() plus a SELECT on every request, and the whole `mail` config was
     * replaced by an old (Laravel 5) layout. Now: one cached read, and only the smtp mailer and
     * the sender are overridden, so the rest of config/mail.php keeps working.
     */
    protected function applySmtpSettings(): void
    {
        try {
            $smtp = Cache::rememberForever(self::SMTP_CACHE_KEY, fn () => SmtpSetting::first());
        } catch (\Throwable $e) {
            // Database or table not ready yet (fresh install, migrate, package:discover): keep .env mail settings.
            return;
        }

        // Nothing saved yet (no row, or an empty one from SettingsTableSeeder): keep .env mail settings.
        if (! $smtp || empty($smtp->host)) {
            return;
        }

        $mailer = $smtp->mailer ?: 'smtp';

        Config::set('mail.default', $mailer);
        Config::set("mail.mailers.{$mailer}", array_merge(config("mail.mailers.{$mailer}", []), [
            'transport' => config("mail.mailers.{$mailer}.transport", $mailer),
            'host' => $smtp->host,
            'port' => $smtp->port,
            'username' => $smtp->username,
            'password' => $smtp->password,
            'encryption' => $smtp->encryption,
        ]));
        Config::set('mail.from', [
            'address' => $smtp->from_address,
            'name' => 'Linguanacourse',
        ]);
    }
}
