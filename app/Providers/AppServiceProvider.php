<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        // Frontend expects bare arrays from list endpoints, not a "data" envelope.
        JsonResource::withoutWrapping();

        Gate::define('invite', fn (User $user) => $user->isOwner());

        // Named limiters, because plain `throttle:x,y` routes all share one counter per guest.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by('account:'.$this->email($request).'|'.$request->ip()),
            Limit::perMinute(20)->by('ip:'.$request->ip()),
        ]);
        RateLimiter::for('password-request', fn (Request $request) => [
            Limit::perHour(3)->by('account:'.$this->email($request)),
            Limit::perHour(10)->by('ip:'.$request->ip()),
        ]);
        RateLimiter::for('password-update', fn (Request $request) => Limit::perHour(10)->by($request->ip()));
        RateLimiter::for('invite', fn (Request $request) => Limit::perHour(20)->by($request->user()->id));
    }

    protected function email(Request $request): string
    {
        return Str::lower($request->string('email')->trim()->toString());
    }
}
