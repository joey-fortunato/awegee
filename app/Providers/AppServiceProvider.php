<?php

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('awegee-edit', fn (User $user): bool => in_array($user->getAttribute('editorial_role'), ['editor', 'publisher', 'admin'], true));
        Gate::define('awegee-publish', fn (User $user): bool => in_array($user->getAttribute('editorial_role'), ['publisher', 'admin'], true));
        Gate::define('awegee-contacts', fn (User $user): bool => $user->getAttribute('editorial_role') === 'admin');
        Gate::define('awegee-admin', fn (User $user): bool => $user->getAttribute('editorial_role') === 'admin');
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
