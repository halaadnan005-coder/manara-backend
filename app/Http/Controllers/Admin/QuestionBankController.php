<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\AnswerOption;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class QuestionBankController extends Controller
{
    public function statistics()
    {
        $total = Question::count();

        $counts = Question::join('activity', 'questions.activity_id', '=', 'activity.id')
            ->selectRaw('activity.level_difficulty, COUNT(questions.id) as total')
            ->groupBy('activity.level_difficulty')
            ->pluck('total', 'activity.level_difficulty');

        return response()->json([
            'total_questions' => $total,
            'easy_questions' => (int) ($counts[1] ?? 0),
            'medium_questions' => (int) ($counts[2] ?? 0),
            'hard_questions' => (int) ($counts[3] ?? 0),
        ]);
    }

    public function index(Request $request)
    {
        $query = Question::with(['activity.world', 'answerOptions']);

        if ($request->filled('search')) {
            $query->where('text', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('difficulty')) {
            $query->whereHas('activity', function ($q) use ($request) {
                $q->where('level_difficulty', $request->difficulty);
            });
        }

        if ($request->filled('world_id')) {
            $query->whereHas('activity', function ($q) use ($request) {
                $q->where('world_id', $request->world_id);
            });
        }

        $questions = $query->orderByDesc('id')->paginate(10);

        $data = $questions->getCollection()->map(function ($question) {
            $difficulty = $question->activity->level_difficulty ?? null;

            $options = $question->question_type === 'true_false'
                ? ['صح', 'خطأ']
                : $question->answerOptions->map(function ($option) {
                    return [
                        'id' => $option->id_option,
                        'option' => $option->option,
                        'is_correct' => (bool) $option->is_correct,
                    ];
                })->values();

            return [
                'id' => $question->id,
                'text' => $question->text,
                'question_type' => $question->question_type,
                'correct_answer' => $question->correct_answer,
                'difficulty' => $difficulty,
                'difficulty_name' => match ($difficulty) {
                    1 => 'سهل',
                    2 => 'متوسط',
                    3 => 'صعب',
                    default => null,
                },
                'activity' => $question->activity->name ?? null,
                'world_id' => $question->activity->world->id ?? null,
                'world_name' => $question->activity->world->name ?? null,
                'created_at' => $question->created_at,
                'options' => $options,
            ];
        });

        return response()->json([
            'questions' => $data,
            'pagination' => [
                'current_page' => $questions->currentPage(),
                'last_page' => $questions->lastPage(),
                'per_page' => $questions->perPage(),
                'total' => $questions->total(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'activity_id' => 'required|exists:activity,id',
            'text' => 'required|string',
            'question_type' => ['required', Rule::in(['multiple_choice', 'true_false'])],
            'options' => 'required_if:question_type,multiple_choice|array|min:2',
            'options.*.option' => 'required_if:question_type,multiple_choice|string',
            'options.*.is_correct' => 'required_if:question_type,multiple_choice|boolean',
            'correct_answer' => 'required_if:question_type,true_false|in:صح,خطأ',
        ]);

        if ($validated['question_type'] === 'multiple_choice') {
            $correctAnswers = collect($validated['options'])
                ->where('is_correct', true)
                ->count();

            if ($correctAnswers !== 1) {
                return response()->json([
                    'message' => 'يجب تحديد إجابة صحيحة واحدة فقط.',
                ], 422);
            }
        }

        DB::transaction(function () use ($validated) {
            $question = Question::create([
                'activity_id' => $validated['activity_id'],
                'text' => $validated['text'],
                'question_type' => $validated['question_type'],
                'correct_answer' => $validated['question_type'] === 'true_false'
                    ? $validated['correct_answer']
                    : null,
                'created_at' => now(),
            ]);

            if ($validated['question_type'] === 'multiple_choice') {
                foreach ($validated['options'] as $option) {
                    AnswerOption::create([
                        'id_question' => $question->id,
                        'option' => $option['option'],
                        'is_correct' => $option['is_correct'],
                    ]);
                }
            }
        });

        return response()->json([
            'message' => 'Question created successfully.',
        ], 201);
    }

public function update(Request $request, $id)
{
    $question = Question::find($id);

    if (!$question) {
        return response()->json([
            'message' => 'Question not found.',
        ], 404);
    }

    $validated = $request->validate([
        'activity_id' => 'required|exists:activity,id',
        'text' => 'required|string',
        'question_type' => ['required', Rule::in(['multiple_choice', 'true_false'])],
        'options' => 'required_if:question_type,multiple_choice|array|min:2',
        'options.*.option' => 'required_if:question_type,multiple_choice|string',
        'options.*.is_correct' => 'required_if:question_type,multiple_choice|boolean',
        'correct_answer' => 'required_if:question_type,true_false|in:صح,خطأ',
    ]);

    if ($validated['question_type'] === 'multiple_choice') {
        $correctAnswers = collect($validated['options'])
            ->where('is_correct', true)
            ->count();

        if ($correctAnswers !== 1) {
            return response()->json([
                'message' => 'يجب تحديد إجابة صحيحة واحدة فقط.',
            ], 422);
        }
    }

    DB::transaction(function () use ($question, $validated) {
        $question->update([
            'activity_id' => $validated['activity_id'],
            'text' => $validated['text'],
            'question_type' => $validated['question_type'],
            'correct_answer' => $validated['question_type'] === 'true_false'
                ? $validated['correct_answer']
                : null,
        ]);

        $question->answerOptions()->delete();

        if ($validated['question_type'] === 'multiple_choice') {
            foreach ($validated['options'] as $option) {
                AnswerOption::create([
                    'id_question' => $question->id,
                    'option' => $option['option'],
                    'is_correct' => $option['is_correct'],
                ]);
            }
        }
    });

    return response()->json([
        'message' => 'Question updated successfully.',
    ]);
}

public function destroy($id)
{
    $question = Question::find($id);

    if (!$question) {
        return response()->json([
            'message' => 'Question not found.',
        ], 404);
    }

    DB::transaction(function () use ($question) {
        $question->answerOptions()->delete();
        $question->delete();
    });

    return response()->json([
        'message' => 'Question deleted successfully.',
    ]);
}

public function export(Request $request)
{
    $questions = Question::with(['activity.world', 'answerOptions'])
        ->when($request->search, function ($query, $search) {
            $query->where('text', 'like', "%{$search}%");
        })
        ->when($request->difficulty, function ($query, $difficulty) {
            $query->whereHas('activity', function ($q) use ($difficulty) {
                $q->where('level_difficulty', $difficulty);
            });
        })
        ->when($request->world_id, function ($query, $worldId) {
            $query->whereHas('activity', function ($q) use ($worldId) {
                $q->where('world_id', $worldId);
            });
        })
        ->orderBy('id')
        ->get();

    return response()->streamDownload(function () use ($questions) {
        $handle = fopen('php://output', 'w');

        fwrite($handle, "\xEF\xBB\xBF");

        fputcsv($handle, [
            'رقم السؤال',
            'العالم',
            'النشاط',
            'مستوى الصعوبة',
            'نوع السؤال',
            'نص السؤال',
            'الخيارات',
            'الإجابة الصحيحة',
            'تاريخ الإضافة'
        ]);

        foreach ($questions as $question) {
            $options = $question->question_type === 'true_false'
                ? 'صح | خطأ'
                : $question->answerOptions->pluck('option')->implode(' | ');

            $correctAnswer = $question->question_type === 'true_false'
                ? $question->correct_answer
                : $question->answerOptions
                    ->where('is_correct', true)
                    ->pluck('option')
                    ->implode(' | ');

            $difficulty = [
                1 => 'سهل',
                2 => 'متوسط',
                3 => 'صعب'
            ][$question->activity->level_difficulty] ?? 'غير محدد';

            fputcsv($handle, [
                $question->id,
                $question->activity->world->name ?? '',
                $question->activity->name ?? '',
                $difficulty,
                $question->question_type === 'true_false' ? 'صح وخطأ' : 'اختيار من متعدد',
                $question->text,
                $options,
                $correctAnswer,
                $question->created_at
            ]);
        }

        fclose($handle);
    }, 'manara_questions.csv', [
        'Content-Type' => 'text/csv; charset=UTF-8'
    ]);
}

public function import(Request $request)
{
    $request->validate([
        'file' => 'required|file|mimes:csv,txt|max:5120',
    ]);

    $handle = fopen($request->file('file')->getRealPath(), 'r');

    if (!$handle) {
        return response()->json([
            'message' => 'Unable to read the file.',
        ], 422);
    }

    fgetcsv($handle, 0, ',');

    $questions = [];
    $errors = [];
    $rowNumber = 1;

    $difficultyMap = [
        'سهل' => 1,
        'متوسط' => 2,
        'صعب' => 3,
    ];

    while (($row = fgetcsv($handle, 0, ',')) !== false) {
        $rowNumber++;

        if (count($row) < 8 || trim(implode('', $row)) === '') {
            continue;
        }

        $worldName = trim($row[1]);
        $activityName = trim($row[2]);
        $difficultyName = trim($row[3]);
        $type = trim($row[4]);
        $questionText = trim($row[5]);
        $optionsText = trim($row[6]);
        $correctAnswer = trim($row[7]);

        $activity = Activity::where('name', $activityName)
            ->whereHas('world', function ($query) use ($worldName) {
                $query->where('name', $worldName);
            })
            ->first();

        if (!$activity) {
            $errors[] = "Row {$rowNumber}: النشاط أو العالم غير موجود.";
            continue;
        }

        if (
            !isset($difficultyMap[$difficultyName]) ||
            $difficultyMap[$difficultyName] != $activity->level_difficulty
        ) {
            $errors[] = "Row {$rowNumber}: مستوى الصعوبة غير مطابق للنشاط.";
            continue;
        }

        if ($type === 'اختيار من متعدد') {
            $questionType = 'multiple_choice';
        } elseif ($type === 'صح وخطأ') {
            $questionType = 'true_false';
        } else {
            $errors[] = "Row {$rowNumber}: نوع السؤال غير صحيح.";
            continue;
        }

        if ($questionText === '') {
            $errors[] = "Row {$rowNumber}: نص السؤال فارغ.";
            continue;
        }

        $options = [];

        if ($questionType === 'multiple_choice') {
            $options = array_map('trim', explode('|', $optionsText));

            $correctCount = count(array_filter(
                $options,
                fn($option) => $option === $correctAnswer
            ));

            if (count($options) < 2 || $correctCount !== 1) {
                $errors[] = "Row {$rowNumber}: الخيارات أو الإجابة الصحيحة غير صحيحة.";
                continue;
            }
        } elseif (!in_array($correctAnswer, ['صح', 'خطأ'])) {
            $errors[] = "Row {$rowNumber}: الإجابة الصحيحة يجب أن تكون صح أو خطأ.";
            continue;
        }

        $questions[] = [
            'activity_id' => $activity->id,
            'text' => $questionText,
            'question_type' => $questionType,
            'correct_answer' => $correctAnswer,
            'options' => $options,
        ];
    }

    fclose($handle);

    if (count($questions) === 0 || count($errors) > 0) {
        return response()->json([
            'message' => 'Import failed. Please check the file.',
            'errors' => $errors,
        ], 422);
    }

    DB::transaction(function () use ($questions) {
        foreach ($questions as $data) {
            $question = Question::create([
                'activity_id' => $data['activity_id'],
                'text' => $data['text'],
                'question_type' => $data['question_type'],
                'correct_answer' => $data['question_type'] === 'true_false'
                    ? $data['correct_answer']
                    : null,
                'created_at' => now(),
            ]);

            if ($data['question_type'] === 'multiple_choice') {
                foreach ($data['options'] as $option) {
                    AnswerOption::create([
                        'id_question' => $question->id,
                        'option' => $option,
                        'is_correct' => $option === $data['correct_answer'],
                    ]);
                }
            }
        }
    });

    return response()->json([
        'message' => 'Questions imported successfully.',
        'imported_questions' => count($questions),
    ]);
}



}
