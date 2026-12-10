<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\World;
use App\Models\QuestionAttempt;
use App\Models\Progress;
use Illuminate\Support\Facades\DB;

class UserProgressController extends Controller
{
    public function dashboard()
    {
        // إجمالي الأطفال
        $totalChildren = Child::count();

        // الأطفال الذين أجابوا عن سؤال خلال آخر 30 يومًا
        $activeChildren = QuestionAttempt::where(
            'answered_at',
            '>=',
            now()->subDays(30)
        )
            ->distinct('child_id')
            ->count('child_id');

        // إجمالي الأنشطة المكتملة
        $completedActivities = Progress::where(
            'status',
            'completed'
        )->count();

        // جلب العوالم مع عدد الأنشطة في كل عالم
        $worlds = World::withCount('activities')->get();

        // جلب الأطفال
        $children = Child::all();

        // عدد الأنشطة المكتملة لكل طفل داخل كل عالم
        $completedByChildAndWorld = DB::table('progress')
            ->join('activity', 'progress.activity_id', '=', 'activity.id')
            ->where('progress.status', 'completed')
            ->select(
                'progress.child_id',
                'activity.world_id',
                DB::raw('COUNT(*) as completed_count')
            )
            ->groupBy('progress.child_id', 'activity.world_id')
            ->get();

        // تجهيز البيانات للوصول السريع
        $completedMap = [];

        foreach ($completedByChildAndWorld as $item) {
            $key = $item->child_id . '_' . $item->world_id;
            $completedMap[$key] = $item->completed_count;
        }

        // حساب متوسط التقدم لكل طفل داخل كل عالم
        $progressPercentages = [];

        foreach ($children as $child) {
            foreach ($worlds as $world) {

                $totalActivities = $world->activities_count;

                // تجاهل العالم الذي لا يحتوي على أنشطة
                if ($totalActivities == 0) {
                    continue;
                }

                $key = $child->id . '_' . $world->id;

                $completed = $completedMap[$key] ?? 0;

                $percentage = ($completed / $totalActivities) * 100;

                $progressPercentages[] = $percentage;
            }
        }

        // المتوسط العام لنسب التقدم
        $averageProgress = count($progressPercentages) > 0
            ? array_sum($progressPercentages) / count($progressPercentages)
            : 0;

        return response()->json([
            'message' => 'User progress dashboard retrieved successfully',

            'statistics' => [
                'total_children' => $totalChildren,
                'active_children' => $activeChildren,
                'completed_activities' => $completedActivities,
                'average_progress' => round($averageProgress, 2),
            ],
        ]);
    }

public function topStudents()
{
    $children = Child::all();
    $worlds = World::withCount('activities')->get();

    $completedByChildAndWorld = DB::table('progress')
        ->join('activity', 'progress.activity_id', '=', 'activity.id')
        ->where('progress.status', 'completed')
        ->select(
            'progress.child_id',
            'activity.world_id',
            DB::raw('COUNT(*) as completed_count')
        )
        ->groupBy('progress.child_id', 'activity.world_id')
        ->get();

    $completedMap = [];

    foreach ($completedByChildAndWorld as $item) {
        $key = $item->child_id . '_' . $item->world_id;
        $completedMap[$key] = $item->completed_count;
    }

    $students = [];

    foreach ($children as $child) {

        $percentages = [];

        foreach ($worlds as $world) {

            $totalActivities = $world->activities_count;

            if ($totalActivities == 0) {
                continue;
            }

            $key = $child->id . '_' . $world->id;

            $completed = $completedMap[$key] ?? 0;

            $percentage = ($completed / $totalActivities) * 100;

            $percentages[] = $percentage;
        }

        $averageProgress = count($percentages) > 0
            ? array_sum($percentages) / count($percentages)
            : 0;

        $students[] = [
            'child_id' => $child->id,
            'child_name' => $child->name,
            'progress_percentage' => round($averageProgress, 2),
        ];
    }

    // ترتيب الأطفال تنازليًا حسب نسبة التقدم
    usort($students, function ($a, $b) {
        return $b['progress_percentage'] <=> $a['progress_percentage'];
    });

    // إرجاع أفضل 3 أطفال
    return response()->json([
        'message' => 'Top students retrieved successfully',
        'top_students' => array_slice($students, 0, 3),
    ]);
}

public function progressLevels()
{
    $children = Child::all();
    $worlds = World::withCount('activities')->get();

    $completedByChildAndWorld = DB::table('progress')
        ->join('activity', 'progress.activity_id', '=', 'activity.id')
        ->where('progress.status', 'completed')
        ->select(
            'progress.child_id',
            'activity.world_id',
            DB::raw('COUNT(*) as completed_count')
        )
        ->groupBy('progress.child_id', 'activity.world_id')
        ->get();

    $completedMap = [];

    foreach ($completedByChildAndWorld as $item) {
        $key = $item->child_id . '_' . $item->world_id;
        $completedMap[$key] = $item->completed_count;
    }

    $levels = [
        'excellent' => 0,
        'good' => 0,
        'needs_support' => 0,
    ];

    foreach ($children as $child) {

        $percentages = [];

        foreach ($worlds as $world) {

            $totalActivities = $world->activities_count;

            if ($totalActivities == 0) {
                continue;
            }

            $key = $child->id . '_' . $world->id;
            $completed = $completedMap[$key] ?? 0;

            $percentages[] = ($completed / $totalActivities) * 100;
        }

        $averageProgress = count($percentages) > 0
            ? array_sum($percentages) / count($percentages)
            : 0;

        if ($averageProgress >= 80) {
            $levels['excellent']++;
        } elseif ($averageProgress >= 50) {
            $levels['good']++;
        } else {
            $levels['needs_support']++;
        }
    }

    return response()->json([
        'message' => 'Progress levels retrieved successfully',
        'progress_levels' => $levels,
    ]);
}

public function childrenProgress()
{
    $children = Child::all();
    $worlds = World::withCount('activities')->get();

    $completedByChildAndWorld = DB::table('progress')
        ->join('activity', 'progress.activity_id', '=', 'activity.id')
        ->where('progress.status', 'completed')
        ->select(
            'progress.child_id',
            'activity.world_id',
            DB::raw('COUNT(*) as completed_count')
        )
        ->groupBy('progress.child_id', 'activity.world_id')
        ->get();

    $completedMap = [];

    foreach ($completedByChildAndWorld as $item) {
        $key = $item->child_id . '_' . $item->world_id;
        $completedMap[$key] = $item->completed_count;
    }

    $lastActivities = DB::table('question_attempts')
        ->join('questions', 'question_attempts.question_id', '=', 'questions.id')
        ->join('activity', 'questions.activity_id', '=', 'activity.id')
        ->select(
            'question_attempts.child_id',
            'activity.world_id',
            DB::raw('MAX(question_attempts.answered_at) as last_activity')
        )
        ->groupBy('question_attempts.child_id', 'activity.world_id')
        ->get();

    $lastActivityMap = [];

    foreach ($lastActivities as $item) {
        $key = $item->child_id . '_' . $item->world_id;
        $lastActivityMap[$key] = $item->last_activity;
    }

    $rows = [];

    foreach ($children as $child) {
        foreach ($worlds as $world) {

            $key = $child->id . '_' . $world->id;

            $totalActivities = $world->activities_count;
            $completed = $completedMap[$key] ?? 0;

            $percentage = $totalActivities > 0
                ? ($completed / $totalActivities) * 100
                : 0;

            if ($totalActivities == 0 || $percentage < 50) {
                $level = 'needs_support';
            } elseif ($percentage < 80) {
                $level = 'good';
            } else {
                $level = 'excellent';
            }

            $rows[] = [
                'child_id' => $child->id,
                'child_name' => $child->name,
                'world_id' => $world->id,
                'world_name' => $world->name,
                'completed_activities' => $completed,
                'tests' => $completed,
                'student_average' => round($percentage, 2),
                'level' => $level,
                'last_activity' => $lastActivityMap[$key] ?? null,
            ];
        }
    }

    return response()->json([
        'message' => 'Children progress retrieved successfully',
        'total_rows' => count($rows),
        'data' => $rows,
    ]);
}

public function weeklyProgress()
{
    // بداية الأسبوع الحالي
    $currentWeekStart = now()->startOfWeek();

    // جلب تاريخ إكمال كل نشاط لكل طفل
    $completionDates = DB::table('progress')
        ->join('questions', 'questions.activity_id', '=', 'progress.activity_id')
        ->join('question_attempts', function ($join) {
            $join->on('question_attempts.question_id', '=', 'questions.id')
                ->on('question_attempts.child_id', '=', 'progress.child_id');
        })
        ->where('progress.status', 'completed')
        ->select(
            'progress.child_id',
            'progress.activity_id',
            DB::raw('MAX(question_attempts.answered_at) as completed_at')
        )
        ->groupBy('progress.child_id', 'progress.activity_id')
        ->get();

    $weeklyData = [];

    // تجهيز آخر 4 أسابيع
    for ($i = 3; $i >= 0; $i--) {

        $weekStart = $currentWeekStart->copy()->subWeeks($i);
        $weekEnd = $weekStart->copy()->endOfWeek();

        $count = $completionDates->filter(function ($item) use ($weekStart, $weekEnd) {

            if (!$item->completed_at) {
                return false;
            }

            return $item->completed_at >= $weekStart->toDateTimeString()
                && $item->completed_at <= $weekEnd->toDateTimeString();
        })->count();

        $weeklyData[] = [
            'week' => 'Week ' . (4 - $i),
            'from' => $weekStart->toDateString(),
            'to' => $weekEnd->toDateString(),
            'completed_activities' => $count,
        ];
    }

    return response()->json([
        'message' => 'Weekly progress retrieved successfully',
        'weekly_progress' => $weeklyData,
    ]);
}


}
