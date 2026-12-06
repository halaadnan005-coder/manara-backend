<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $table = 'questions';

    public $timestamps = false;

    public function activity()
    {
        return $this->belongsTo(Activity::class, 'activity_id');
    }

    public function answerOptions()
    {
        return $this->hasMany(AnswerOption::class, 'id_question');
    }
}