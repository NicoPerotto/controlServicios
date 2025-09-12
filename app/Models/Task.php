<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'assignment_id', 
        'send_at', 
        'certificated_at',

        'supervisor_id',
        'auditor_id',
        'photos', 
        'supervisor_comments', 
        'auditor_comments', 
        'metadata',
        
        'location', 'lat', 'lng',
        
        'status'];


    public function assignment()
    {
        return $this->belongsTo(Assignment::class);
    }

    

    // public function certifications()
    // {
    //     return $this->hasMany(Certification::class);
    // }
}
