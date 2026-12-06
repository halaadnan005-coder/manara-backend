<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\World;
use App\Models\Activity;
use App\Models\Progress;
use Illuminate\Http\Request;

class ChildProfileController extends Controller
{
    public function show(Request $request, $id)
    {
        // Check parent access
        if ($request->user()->role !== 'parent') {
            return response()->json([
                'message' => 'Unauthorized. Parent access only.'
            ], 403);
        }

        // Get child belonging to the logged-in parent
        $child = Child::where('id', $id)
            ->where('parent_id', $request->user()->id)
            ->first();

        if (!$child) {
            return response()->json([
                'message' => 'Child not found.'
            ], 404);
        }

        // Get total points from completed activities only
        $totalScore = Progress::where('child_id', $child->id)
            ->where('status', 'completed')
            ->sum('score');

        // Get all worlds with their activities
        $worlds = World::with('activities')->get();

        $worldsData = $worlds->map(function ($world) use ($child) {

            $totalActivities = $world->activities->count();

            $completedActivities = Progress::where('child_id', $child->id)
                ->whereIn('activity_id', $world->activities->pluck('id'))
                ->where('status', 'completed')
                ->count();

            $percentage = $totalActivities > 0
                ? round(($completedActivities / $totalActivities) * 100, 2)
                : 0;

            return [
                'world_id' => $world->id,
                'world_name' => $world->name,
                'total_activities' => $totalActivities,
                'completed_activities' => $completedActivities,
                'progress_percentage' => $percentage,
            ];
        });

        return response()->json([
            'message' => 'Child profile retrieved successfully',
            'child' => [
                'id' => $child->id,
                'name' => $child->name,
                'age' => $child->age,
            ],
            'total_score' => $totalScore,
            'total_activities' => Activity::count(),
            'worlds' => $worldsData,
        ], 200);
    }
}
