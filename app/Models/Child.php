<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Child extends Model
{
    protected $table = 'children';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'age',
        'gender',
        'parent_id',
        'grade'
    ];
}