<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Assignment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'service_id', 
        'team_id', 
        'assigned_at',
        'unassigned_at',
        'status'
    ];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

}
