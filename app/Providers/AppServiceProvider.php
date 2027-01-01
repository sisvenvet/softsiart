<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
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
        Model::preventLazyLoading(! $this->app->isProduction());

        // PostgreSQL rejects ids that are not valid integers, so treat them as not found.
        Route::patterns(array_fill_keys(['tool', 'category', 'user', 'image', 'comment'], '[0-9]{1,18}'));

        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)
            ->by($request->user()?->id ?: $request->ip()));

        // Requests arrive through Next.js, so all visitors share one IP address. Limit each email separately.
        RateLimiter::for('guest-forms', function (Request $request): array {
            $email = $request->input('email');

            return [
                Limit::perMinute(6)->by($request->path().'|'.(is_string($email) ? Str::lower($email) : '')),
                Limit::perMinute(60)->by($request->path().'|'.$request->ip()),
            ];
        });

        ResetPassword::createUrlUsing(fn (User $user, string $token): string => config('app.frontend_url')
            ."/reset-password/{$token}?".http_build_query(['email' => $user->email]));
    }
}
