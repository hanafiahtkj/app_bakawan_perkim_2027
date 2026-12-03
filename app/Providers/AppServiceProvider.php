<?php

namespace App\Providers;

use App\Models\Rtlh;
use App\Policies\RtlhPolicy;
use App\Services\EventListenerRegistrar;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(EventListenerRegistrar $eventListenerRegistrar): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Password::defaults(function () {
            return Password::min(8)
                ->mixedCase()
                ->numbers()
                ->symbols();
        });

        Gate::policy(Rtlh::class, RtlhPolicy::class);

        $eventListenerRegistrar->register();
    }
}
