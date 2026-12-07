<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Activity;
use App\Models\Progress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ChildActivityController extends Controller
{
    public function show($childId, $activityId)
    {
        $user = auth()->user();

        if ($user->role !== 'parent') {
            return response()->json(['message' => 'Unauthorized. Parent access only.'], 403);
        }

        $child = Child::where('id', $childId)
            ->where('parent_id', $user->id)
            ->first();

        if (!$child) {
            return response()->json(['message' => 'Child not found.'], 404);
        }

        $activity = Activity::with(['questions.answerOptions'])
            ->where('id', $activityId)
            ->first();

        if (!$activity) {
            return response()->json(['message' => 'Activity not found.'], 404);
        }

        $progress = Progress::firstOrCreate(
            [
                'child_id' => $childId,
                'activity_id' => $activityId,
            ],
            [
                'score' => 0,
                'status' => 'not_started',
            ]
        );

        return response()->json([
            'activity' => [
                'id' => $activity->id,
                'name' => $activity->name,
                'level_difficulty' => $activity->level_difficulty,
                'mark' => $activity->mark,
            ],
            'progress' => [
                'score' => $progress->score,
                'status' => $progress->status,
            ],
            'questions' => $activity->questions->map(function ($question) {
                $options = $question->question_type === 'true_false'
                    ? ['صح', 'خطأ']
                    : $question->answerOptions->map(function ($option) {
                        return [
                            'id_option' => $option->id_option,
                            'option' => $option->option,
                        ];
                    })->values();

                return [
                    'id' => $question->id,
                    'text' => $question->text,
                    'media' => $question->media,
                    'question_type' => $question->question_type,
                    'options' => $options,
                ];
            })->values(),
        ]);
    }

    public function submitAnswer(Request $request, $childId, $activityId)
    {
        $user = auth()->user();

        if ($user->role !== 'parent') {
            return response()->json(['message' => 'Unauthorized. Parent access only.'], 403);
        }

        $child = Child::where('id', $childId)
            ->where('parent_id', $user->id)
            ->first();

        if (!$child) {
            return response()->json(['message' => 'Child not found.'], 404);
        }

        $activity = Activity::with('questions')->find($activityId);

        if (!$activity) {
            return response()->json(['message' => 'Activity not found.'], 404);
        }

        $validated = $request->validate([
            'question_id' => 'required|integer|exists:questions,id',
        ]);

        $question = $activity->questions->firstWhere('id', $validated['question_id']);

        if (!$question) {
            return response()->json(['message' => 'Question does not belong to this activity.'], 422);
        }

        if ($question->question_type === 'true_false') {
            $validated = $request->validate([
                'answer' => ['required', Rule::in(['صح', 'خطأ'])],
            ]);

            $childAnswer = $validated['answer'];
            $isCorrect = $childAnswer === $question->correct_answer;
        } else {
            $validated = $request->validate([
                'answer_option_id' => 'required|integer|exists:answer_options,id_option',
            ]);

            $selectedOption = DB::table('answer_options')
                ->where('id_option', $validated['answer_option_id'])
                ->where('id_question', $question->id)
                ->first();

            if (!$selectedOption) {
                return response()->json(['message' => 'Answer option does not belong to this question.'], 422);
            }

            $childAnswer = (string) $validated['answer_option_id'];
            $isCorrect = (bool) $selectedOption->is_correct;
        }

        return DB::transaction(function () use ($childId, $activityId, $activity, $question, $childAnswer, $isCorrect) {

            $previousAttempts = DB::table('question_attempts')
                ->where('child_id', $childId)
                ->where('question_id', $question->id)
                ->count();

            $attemptNumber = $previousAttempts + 1;

            DB::table('question_attempts')->insert([
                'child_id' => $childId,
                'question_id' => $question->id,
                'child_answer' => $childAnswer,
                'is_correct' => $isCorrect,
                'attempt_number' => $attemptNumber,
                'answered_at' => now(),
            ]);

            $latestAnswers = DB::table('question_attempts as qa')
                ->join('questions as q', 'q.id', '=', 'qa.question_id')
                ->where('qa.child_id', $childId)
                ->where('q.activity_id', $activityId)
                ->whereRaw('qa.id = (
                    SELECT MAX(id)
                    FROM question_attempts
                    WHERE child_id = qa.child_id
                    AND question_id = qa.question_id
                )')
                ->get();

            $answeredCount = $latestAnswers->count();
            $correctCount = $latestAnswers->where('is_correct', 1)->count();
            $totalQuestions = $activity->questions->count();

            $score = $totalQuestions > 0
                ? ($correctCount / $totalQuestions) * $activity->mark
                : 0;

            $status = $answeredCount >= $totalQuestions
                ? 'completed'
                : 'in_progress';

            Progress::updateOrCreate(
                [
                    'child_id' => $childId,
                    'activity_id' => $activityId,
                ],
                [
                    'score' => round($score, 2),
                    'status' => $status,
                ]
            );

            return response()->json([
                'message' => 'Answer submitted successfully.',
                'is_correct' => $isCorrect,
                'attempt_number' => $attemptNumber,
                'progress' => [
                    'answered_questions' => $answeredCount,
                    'total_questions' => $totalQuestions,
                    'score' => round($score, 2),
                    'total_mark' => $activity->mark,
                    'status' => $status,
                ],
            ]);
        });
    }
}
