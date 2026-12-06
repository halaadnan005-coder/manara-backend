<?php

namespace App\Http\Controllers;

use App\Models\Child;
use Illuminate\Http\Request;

class ChildController extends Controller
{
    // Get all children for the logged-in parent
    public function index(Request $request)
    {
        if ($request->user()->role !== 'parent') {
            return response()->json([
                'message' => 'Unauthorized. Parent access only.'
            ], 403);
        }

        $children = Child::where(
            'parent_id',
            $request->user()->id
        )->get();

        return response()->json([
            'message' => 'Children retrieved successfully',
            'children' => $children
        ], 200);
    }

    // Add a new child
    public function store(Request $request)
    {
        if ($request->user()->role !== 'parent') {
            return response()->json([
                'message' => 'Unauthorized. Parent access only.'
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'age' => 'required|integer|min:1|max:18',
            'gender' => 'required|in:male,female',
        ]);

        $child = Child::create([
            'name' => $validated['name'],
            'age' => $validated['age'],
            'gender' => $validated['gender'],
            'parent_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Child added successfully',
            'child' => $child
        ], 201);
    }
}