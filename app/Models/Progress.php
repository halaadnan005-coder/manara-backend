<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Progress extends Model
{
    protected $table = 'progress';

    public $timestamps = false;

    protected $fillable = [
        'child_id',
        'activity_id',
        'score',
        'status',
    ];
}
