<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\World;
use App\Models\Progress;
use Illuminate\Http\Request;

class ChildWorldController extends Controller
{
    public function show(Request $request, $childId, $worldId)
    {
        // Check parent access
        if ($request->user()->role !== 'parent') {
            return response()->json([
                'message' => 'Unauthorized. Parent access only.'
            ], 403);
        }

        // Get child belonging to the logged-in parent
        $child = Child::where('id', $childId)
            ->where('parent_id', $request->user()->id)
            ->first();

        if (!$child) {
            return response()->json([
                'message' => 'Child not found.'
            ], 404);
        }

        // Get the requested world with its activities
        $world = World::with('activities')->find($worldId);

        if (!$world) {
            return response()->json([
                'message' => 'World not found.'
            ], 404);
        }

        // Get child's progress in this world
        $activitiesData = $world->activities->map(function ($activity) use ($child) {

            $progress = Progress::where('child_id', $child->id)
                ->where('activity_id', $activity->id)
                ->first();

            return [
                'activity_id' => $activity->id,
                'activity_name' => $activity->name,
                'level_difficulty' => $activity->level_difficulty,

                // Show score only when activity is completed
                'child_score' => ($progress && $progress->status === 'completed')
                    ? $progress->score
                    : null,

                'total_mark' => $activity->mark,

                'status' => $progress ? $progress->status : 'not_started',
            ];
        });

        // Calculate total score from completed activities only
        $totalScore = $activitiesData
            ->where('status', 'completed')
            ->sum('child_score');

        return response()->json([
            'message' => 'World details retrieved successfully',

            'child' => [
                'id' => $child->id,
                'name' => $child->name,
            ],

            'world' => [
                'id' => $world->id,
                'name' => $world->name,
                'total_score' => $totalScore,
                'activities' => $activitiesData,
            ],
        ], 200);
    }
}
