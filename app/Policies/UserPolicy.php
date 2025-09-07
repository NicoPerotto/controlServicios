<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Traits\CommonPolicy;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    use CommonPolicy;

    public function update(User $user): bool
    {
        return $user->hasRole('Administrador');

    }
}
