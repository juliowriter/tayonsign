<?php

namespace App\Providers;

use App\Services\Tayon\ContactApiEmailValidator;
use App\Services\Tayon\EmailValidator;
use App\Services\Tayon\FakeEmailValidator;
use App\Services\Tayon\FakeTayonLaunch;
use App\Services\Tayon\FakeTayonSign;
use App\Services\Tayon\TayonLaunch;
use App\Services\Tayon\TayonLaunchClient;
use App\Services\Tayon\TayonSign;
use App\Services\Tayon\TayonSignClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TayonSign::class, fn () => config('services.tayon.sign_fake')
            ? new FakeTayonSign
            : new TayonSignClient(config('services.tayon.sign_url')));

        $this->app->bind(EmailValidator::class, fn () => config('services.tayon.validate_fake')
            ? new FakeEmailValidator
            : new ContactApiEmailValidator(config('services.tayon.api_url'), config('services.tayon.validate_token')));

        $this->app->bind(TayonLaunch::class, fn () => config('services.tayon.launch_fake')
            ? new FakeTayonLaunch
            : new TayonLaunchClient(config('services.tayon.app_url'), config('services.tayon.launch_secret')));
    }

    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        $who = fn (Request $r) => $r->user()?->id ? 'u'.$r->user()->id : 'ip'.$r->ip();

        // Generous for real work, tight enough to stop scripts. No monthly document quota anywhere.
        RateLimiter::for('uploads', fn (Request $r) => [Limit::perMinute(60)->by($who($r)), Limit::perHour(600)->by('ip'.$r->ip())]);
        RateLimiter::for('files', fn (Request $r) => [Limit::perMinute(240)->by($who($r))]);
        RateLimiter::for('sign', fn (Request $r) => [Limit::perMinute(120)->by('ip'.$r->ip())]);
        RateLimiter::for('verify', fn (Request $r) => [Limit::perMinute(30)->by('ip'.$r->ip()), Limit::perDay(1000)->by('ip'.$r->ip())]);
        RateLimiter::for('tayon-connect', fn (Request $r) => [Limit::perMinute(30)->by('ip'.$r->ip())]);
        RateLimiter::for('public-forms', fn (Request $r) => [Limit::perMinute(10)->by('ip'.$r->ip()), Limit::perHour(60)->by('ip'.$r->ip())]);
    }
}
