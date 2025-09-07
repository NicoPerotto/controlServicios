<?php

namespace App\Policies\Traits;

trait CommonPolicy
{
    public function viewAny($user): bool
    {
        return $user->hasAnyRole('Administrador','Auditor');
    }

    public function view($user, $model): bool
    {
        return $user->hasAnyRole('Administrador','Auditor');
    }

    public function create($user): bool
    {
        return $user->hasAnyRole('Administrador','Auditor');
    }

    public function update($user, $model): bool
    {
        return $user->hasAnyRole('Administrador','Auditor');
    }

    public function delete($user, $model): bool
    {
        return $user->hasRole('Administrador');
    }

    public function restore($user, $model): bool
    {
        return $user->hasAnyRole('Administrador','Auditor');
    }

    public function forceDelete($user, $model): bool
    {
        return $user->hasRole('Administrador');
    }
}
