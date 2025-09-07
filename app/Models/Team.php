<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Team extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'slug', 'status','team_type_id','team_id','status'];



    public function parentTeam()
    {
        return $this->belongsTo(Team::class, 'team_id');
    }

    public function subTeams()
    {
        return $this->hasMany(Team::class, 'team_id');
    }

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_team');
    }
}
