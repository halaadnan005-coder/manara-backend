<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionAttempt extends Model
{
    protected $table = 'question_attempts';

    public $timestamps = false;

    protected $fillable = [
        'child_id',
        'question_id',
        'child_answer',
        'is_correct',
        'attempt_number',
        'answered_at',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
        'attempt_number' => 'integer',
        'answered_at' => 'datetime',
    ];

    public function child()
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    public function question()
    {
        return $this->belongsTo(Question::class, 'question_id');
    }
}
