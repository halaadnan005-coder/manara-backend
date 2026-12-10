<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    protected $table = 'activity';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'world_id',
        'level_difficulty',
        'mark',
        'duration',
        'status',
        'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    public function world()
    {
        return $this->belongsTo(World::class, 'world_id');
    }

    public function questions()
    {
        return $this->hasMany(Question::class, 'activity_id');
    }
}
