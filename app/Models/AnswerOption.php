<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnswerOption extends Model
{
    protected $table = 'answer_options';

    protected $primaryKey = 'id_option';

    public $timestamps = false;

    public function question()
    {
        return $this->belongsTo(Question::class, 'id_question');
    }
}