<?php

namespace App\Providers;

use App\Listeners\AuthEventSubscriber;
use App\Models\Child;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureRateLimiting();
        $this->configureStudentAuth();

        // Audit sign-in and sign-out, which are not model changes.
        Event::subscribe(AuthEventSubscriber::class);
    }

    /**
     * Register the "child" user provider used by the student auth guard.
     */
    protected function configureStudentAuth(): void
    {
        Auth::provider('child', fn (Application $app): EloquentUserProvider => new EloquentUserProvider(
            $app->make(Hasher::class),
            Child::class,
        ));
    }

    /**
     * Define the rate limiter used to throttle newsletter delivery.
     */
    protected function configureRateLimiting(): void
    {
        // Cap newsletter sends so a large campaign cannot flood the mail server.
        RateLimiter::for('newsletters', fn () => Limit::perMinute(120));
    }

    /**
     * Define the gates used to protect the administration console.
     */
    protected function configureAuthorization(): void
    {
        // Staff and administrators manage content, classes, and member data.
        Gate::define('manage-content', fn (User $user): bool => $user->canManageContent());
        Gate::define('manage-classes', fn (User $user): bool => $user->canManageContent());

        // Account moderation and staff provisioning are administrator-only.
        Gate::define('manage-accounts', fn (User $user): bool => $user->isAdmin());
        Gate::define('manage-admins', fn (User $user): bool => $user->isAdmin());

        // Financial reporting is administrator-only.
        Gate::define('manage-payments', fn (User $user): bool => $user->isAdmin());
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
