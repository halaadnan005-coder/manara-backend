<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ActivityQuestionsSeeder extends Seeder
{
    public function run(): void
    {
        $world = DB::table('worlds')->where('id', 1)->first();

        if (!$world) {
            throw new \Exception('Mathematics World not found.');
        }

        $activityName = 'تدريب تجريبي - الجمع';

        $activity = DB::table('activity')
            ->where('world_id', $world->id)
            ->where('name', $activityName)
            ->first();

        if (!$activity) {
            $activityId = DB::table('activity')->insertGetId([
                'name' => $activityName,
                'world_id' => $world->id,
                'level_difficulty' => 1,
                'mark' => 10,
            ]);
        } else {
            $activityId = $activity->id;
        }

        $questions = [
            [
                'text' => 'كم يساوي 2 + 3؟',
                'options' => [
                    ['option' => '4', 'is_correct' => false],
                    ['option' => '5', 'is_correct' => true],
                    ['option' => '6', 'is_correct' => false],
                    ['option' => '7', 'is_correct' => false],
                ],
            ],
            [
                'text' => 'كم يساوي 4 + 2؟',
                'options' => [
                    ['option' => '5', 'is_correct' => false],
                    ['option' => '6', 'is_correct' => true],
                    ['option' => '7', 'is_correct' => false],
                    ['option' => '8', 'is_correct' => false],
                ],
            ],
        ];

        foreach ($questions as $questionData) {
            $question = DB::table('questions')
                ->where('activity_id', $activityId)
                ->where('text', $questionData['text'])
                ->first();

            if (!$question) {
                $questionId = DB::table('questions')->insertGetId([
                    'activity_id' => $activityId,
                    'text' => $questionData['text'],
                    'media' => null,
                ]);
            } else {
                $questionId = $question->id;
            }

            foreach ($questionData['options'] as $optionData) {
                $exists = DB::table('answer_options')
                    ->where('id_question', $questionId)
                    ->where('option', $optionData['option'])
                    ->exists();

                if (!$exists) {
                    DB::table('answer_options')->insert([
                        'id_question' => $questionId,
                        'option' => $optionData['option'],
                        'is_correct' => $optionData['is_correct'],
                    ]);
                }
            }
        }
    }
}
