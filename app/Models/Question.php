<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $table = 'questions';

    public $timestamps = false;

    protected $fillable = [
        'activity_id',
        'text',
        'media',
        'question_type',
        'correct_answer',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function activity()
    {
        return $this->belongsTo(Activity::class, 'activity_id');
    }

    public function answerOptions()
    {
        return $this->hasMany(AnswerOption::class, 'id_question');
    }
}
