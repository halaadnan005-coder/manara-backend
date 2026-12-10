<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActivityManagementController extends Controller
{
    public function statistics()
    {
        return response()->json([
            'total_activities' => Activity::count(),
            'published_activities' => Activity::where('status', 'published')->count(),
            'in_progress_activities' => Activity::where('status', 'in_progress')->count(),
            'ended_activities' => Activity::where('status', 'ended')->count(),
        ]);
    }

    public function index(Request $request)
    {
        $query = Activity::with('world')
            ->withCount('questions');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('world_id')) {
            $query->where('world_id', $request->world_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('level_difficulty')) {
            $query->where('level_difficulty', $request->level_difficulty);
        }

        $activities = $query->orderBy('id', 'desc')->paginate(10);

        return response()->json($activities);
    }

public function store(Request $request)
{
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'world_id' => 'required|exists:worlds,id',
        'level_difficulty' => 'required|integer|in:1,2,3',
        'mark' => 'required|integer|min:1',
        'duration' => 'required|integer|min:1',
        'status' => 'required|in:published,in_progress,ended',
    ]);

    $validated['published_at'] = now();

    $activity = Activity::create($validated);

    return response()->json([
        'message' => 'Activity created successfully',
        'activity' => $activity->load('world')->loadCount('questions'),
    ], 201);
}

public function update(Request $request, $id)
{
    $activity = Activity::findOrFail($id);

    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'world_id' => 'required|exists:worlds,id',
        'level_difficulty' => 'required|integer|in:1,2,3',
        'mark' => 'required|integer|min:1',
        'duration' => 'required|integer|min:1',
        'status' => 'required|in:published,in_progress,ended',
    ]);

    if ($validated['status'] === 'published' && $activity->published_at === null) {
        $validated['published_at'] = now();
    }

    $activity->update($validated);

    return response()->json([
        'message' => 'Activity updated successfully',
        'activity' => $activity->fresh()
            ->load('world')
            ->loadCount('questions'),
    ]);
}

public function destroy($id)
{
    $activity = Activity::findOrFail($id);

    DB::transaction(function () use ($activity) {

        $questionIds = $activity->questions()->pluck('id');

        DB::table('question_attempts')
            ->whereIn('question_id', $questionIds)
            ->delete();

        DB::table('answer_options')
            ->whereIn('id_question', $questionIds)
            ->delete();

        $activity->questions()->delete();

        DB::table('progress')
            ->where('activity_id', $activity->id)
            ->delete();

        $activity->delete();
    });

    return response()->json([
        'message' => 'Activity deleted successfully',
    ]);
}



}
