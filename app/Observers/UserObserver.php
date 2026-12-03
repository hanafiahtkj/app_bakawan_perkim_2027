<?php

namespace App\Observers;

use App\Models\User;
use App\Traits\UserCachingTrait;
use Carbon\Carbon;
use Illuminate\Support\Str;

class UserObserver
{
    use UserCachingTrait;

    public function creating(User $user): void
    {
        if (! $user->username) {
            $base = $user->email ? Str::before($user->email, '@') : ($user->name ?: 'user');
            $slug = Str::slug($base) ?: 'user';
            $user->username = $slug.'-'.Str::lower(Str::random(5));
        }

        if (! $user->user_slug) {
            $base = Str::slug($user->username ?: $user->name ?: 'user') ?: 'user';
            $user->user_slug = $base.'-'.Str::lower(Str::random(6));
        }

        if (! $user->locale) {
            $user->locale = 'id';
        }

        if (! $user->password) {
            $user->password = null;
        }
    }

    public function created(User $user): void
    {
        $this->resetUserCache($user);
    }

    public function updated(User $user): void
    {
        $this->resetUserCache($user);
    }

    public function deleted(User $user): void
    {
        $user->update([
            'restore_date' => null,
        ]);

        $this->resetUserCache($user);
    }

    public function restored(User $user): void
    {
        $user->update([
            'restore_date' => Carbon::now(),
        ]);

        $this->resetUserCache($user);
    }

    public function forceDeleted(User $user): void
    {
        $this->resetUserCache($user);
    }
}
