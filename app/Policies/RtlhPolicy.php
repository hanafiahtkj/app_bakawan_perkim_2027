<?php

namespace App\Policies;

use App\Models\Rtlh;
use App\Models\User;

class RtlhPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-rtlh');
    }

    public function view(User $user, Rtlh $rtlh): bool
    {
        return $user->can('view-rtlh') && $this->canAccessRecord($user, $rtlh);
    }

    public function create(User $user): bool
    {
        return $user->can('create-rtlh');
    }

    public function update(User $user, Rtlh $rtlh): bool
    {
        if (! $user->can('edit-rtlh') || ! $this->canAccessRecord($user, $rtlh)) {
            return false;
        }

        if ($user->hasAnyRole(['Admin', 'superuser'])) {
            return true;
        }

        return $rtlh->stts_verif === null || (int) $rtlh->stts_verif === 3;
    }

    public function delete(User $user, Rtlh $rtlh): bool
    {
        return $user->can('delete-rtlh') && $this->canAccessRecord($user, $rtlh);
    }

    public function realize(User $user, Rtlh $rtlh): bool
    {
        return $user->can('realize-rtlh')
            && $this->canAccessRecord($user, $rtlh)
            && $rtlh->stts_verif !== null;
    }

    public function verify(User $user, Rtlh $rtlh): bool
    {
        return $user->can('verify-rtlh') && $this->canAccessRecord($user, $rtlh);
    }

    public function comment(User $user, Rtlh $rtlh): bool
    {
        return $user->can('view-rtlh') && $this->canAccessRecord($user, $rtlh);
    }

    public function export(User $user): bool
    {
        return $user->can('export-rtlh');
    }

    public function import(User $user): bool
    {
        return $user->can('import-rtlh');
    }

    private function canAccessRecord(User $user, Rtlh $rtlh): bool
    {
        if ($user->hasAnyRole(['Admin', 'superuser', 'TFL'])) {
            return true;
        }

        if ($user->hasAnyRole(['General', 'Konsultan'])) {
            return (int) $rtlh->id_user === (int) $user->id;
        }

        return false;
    }
}
