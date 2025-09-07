<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class CheckAuditorUser
{
    public function handle($request, Closure $next)
    {
    
            $user = Auth::user();

            if($user && $user->roles->contains('name', 'Auditor')){ 
                return redirect('admin'); 
            }else{
                return $next($request);
            }
    }
}

