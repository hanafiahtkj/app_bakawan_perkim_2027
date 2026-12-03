<?php

namespace App\Services;

use App\Events\AppNotificationRequested;
use App\Listeners\CreateAppNotification;
use App\Listeners\LogFailedLogin;
use App\Listeners\LogSuccessfulLogin;
use App\Listeners\LogSuccessfulLogout;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Contracts\Events\Dispatcher;

class EventListenerRegistrar
{
    public function __construct(private Dispatcher $events)
    {
        //
    }

    public function register(): void
    {
        $this->events->listen(Failed::class, LogFailedLogin::class);

        $this->events->listen(Login::class, LogSuccessfulLogin::class);

        $this->events->listen(Logout::class, LogSuccessfulLogout::class);

        $this->events->listen(AppNotificationRequested::class, CreateAppNotification::class);
    }
}
