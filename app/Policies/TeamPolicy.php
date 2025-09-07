<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;
use App\Policies\Traits\CommonPolicy;
use Illuminate\Auth\Access\Response;

class TeamPolicy
{
    use CommonPolicy;

}
