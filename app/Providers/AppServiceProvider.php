<?php

namespace App\Providers;

use App\Support\SiteSettings;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Settings are read once per request (or queued job) and then reused.
        $this->app->scoped(SiteSettings::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiting();
        $this->configureUrls();
    }

    /**
     * In production, generated links (canonical URLs, sitemap, WhatsApp messages)
     * always use APP_URL instead of the request's Host header.
     */
    protected function configureUrls(): void
    {
        if (! $this->app->isProduction()) {
            return;
        }

        URL::forceRootUrl(config()->string('app.url'));

        if (str_starts_with(config()->string('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }

    /**
     * Inquiry submissions are limited per IP address. The IP is only a transient
     * cache key here and is never stored with the inquiry.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('inquiries', fn (Request $request): Limit => Limit::perMinutes(
            config()->integer('inquiries.rate_limit.decay_minutes'),
            config()->integer('inquiries.rate_limit.max_attempts'),
        )->by('inquiries|'.$request->ip())->response(
            fn () => back()->withErrors(['form' => 'Terlalu banyak pertanyaan dalam waktu singkat. Silakan coba lagi beberapa menit lagi.']),
        ));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
