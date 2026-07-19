<?php

namespace App\Providers;

use App\Listeners\AuthActivityListener;
use App\Models\ActivityLog;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\LoginResponse;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LoginResponse::class, \App\Http\Responses\LoginResponse::class);
    }

    public function boot(): void
    {
        $this->configureDefaults();
        $this->registerActivityTracking();
        $this->registerAuthListeners();

        // Admins must always be able to reach the panel to turn maintenance mode
        // back off — without this, enabling it via Site Settings locks everyone
        // (including admins) out with no way back in except the CLI. livewire/update
        // must be excluded too since every wire:click (including tab switches and
        // the maintenance toggle itself) is a background POST to that endpoint,
        // not to the admin/* page URL. login/two-factor-challenge are excluded so a
        // logged-out staff member can still sign in during maintenance in the first
        // place. '/' is excluded from this GLOBAL check entirely because it runs
        // before the web group's session middleware, so auth() is never available
        // here — the real "block anonymous, allow staff" decision for '/' happens
        // in App\Http\Middleware\PreventPublicMaintenanceForStaff (routes/web.php),
        // which runs later, after sessions/auth are resolved.
        PreventRequestsDuringMaintenance::except([
            'admin/*', 'livewire/*', 'login', 'two-factor-challenge', '/',
        ]);
    }

    protected function registerActivityTracking(): void
    {
        ActivityLog::creating(function (ActivityLog $activity) {
            if (app()->runningInConsole()) {
                return;
            }

            $activity->ip_address ??= request()->ip();
            $activity->user_agent ??= request()->userAgent();
        });
    }

    protected function registerAuthListeners(): void
    {
        $listener = AuthActivityListener::class;

        Event::listen(Login::class,         [$listener, 'handleLogin']);
        Event::listen(Logout::class,        [$listener, 'handleLogout']);
        Event::listen(Failed::class,        [$listener, 'handleFailed']);
        Event::listen(PasswordReset::class, [$listener, 'handlePasswordReset']);
    }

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
            : null
        );
    }
}
