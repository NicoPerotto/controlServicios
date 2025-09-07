<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\Response;

class TaskPolicy
{
    /**
     * Determine whether the user can view any models.
     */

     protected bool $itsUserpanel;

     public function __construct()
     {
         // Define si el panel actual es 'user'
         $this->itsUserpanel = Filament::getCurrentPanel()->getId() === 'user';
     }

     public function viewAny(User $user): bool
     {
         // Usa $this->itsUserpanel en lugar de $itsUserpanel
         return $user->hasAnyRole('Administrador', 'Auditor') || ($this->itsUserpanel && $user->hasRole('Supervisor'));
     }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Task $task): bool
    {
        return $user->hasAnyRole('Administrador', 'Auditor') || ($this->itsUserpanel && $user->hasRole('Supervisor'));
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole('Administrador', 'Auditor') || ($this->itsUserpanel && $user->hasRole('Supervisor'));

    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Task $task): bool
    {
        return $user->hasRole('Administrador');

    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Task $task): bool
    {
        return $user->hasRole('Administrador');

    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Task $task): bool
    {
        return $user->hasAnyRole('Administrador', 'Auditor') || ($this->itsUserpanel && $user->hasRole('Supervisor'));

    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Task $task): bool
    {
        return $user->hasRole('Administrador');

    }
}
