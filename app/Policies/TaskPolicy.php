<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use App\Policies\Traits\CommonPolicy;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\Response;

class TaskPolicy
{
        use CommonPolicy;

}
