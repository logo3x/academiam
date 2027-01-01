<?php

namespace App\Providers;

use App\Models;
use App\Policies\AdminOnlyPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\NotPwnedVerifier;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    private const ADMIN_ONLY_MODELS = [
        Models\Bundle::class,
        Models\Category::class,
        Models\Certificate::class,
        Models\Consent::class,
        Models\Coupon::class,
        Models\CustomerRequest::class,
        Models\Faq::class,
        Models\Order::class,
        Models\Page::class,
        Models\Payment::class,
        Models\SeatPack::class,
        Models\Service::class,
        Models\User::class,
    ];

    /**
     * Register any application services.
     */
    /**
     * La consulta de claves filtradas no debe dejar esperando a quien se registra si el servicio no responde.
     */
    public function register(): void
    {
        $this->app->singleton(UncompromisedVerifier::class, fn (Application $app): NotPwnedVerifier => new NotPwnedVerifier($app->make(HttpFactory::class), 4));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        foreach (self::ADMIN_ONLY_MODELS as $model) {
            Gate::policy($model, AdminOnlyPolicy::class);
        }

        Password::defaults(fn (): Password => config('academia.reject_leaked_passwords')
            ? Password::min(10)->letters()->numbers()->uncompromised()
            : Password::min(10)->letters()->numbers());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        RateLimiter::for('login', fn (Request $request): array => [
            Limit::perMinute(5)->by(Str::lower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(20)->by($request->ip()),
        ]);
        RateLimiter::for('forms', fn (Request $request): Limit => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
        /* También frena a quien prueba cupones al azar. */
        RateLimiter::for('checkout', fn (Request $request): Limit => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('verification', fn (Request $request): Limit => Limit::perMinute(30)->by($request->ip()));
    }
}
