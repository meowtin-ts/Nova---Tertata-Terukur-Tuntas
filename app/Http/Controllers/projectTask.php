<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;

class projectTask extends Controller
{
    public function show($id) {
        $projectTask = Project::where('id', $id)->latest();

        return response()->json([
            'status' => true,
            'data' => $projectTask
        ]);
    }

    public function updatePhase(Request $request, $id) {
        $projectTask = Project::where($id)->latest();

        $projectTask->update([
            'phase' => $request->phase
        ]);

        return response()->json([
            'status' => true,
            'data' => $projectTask,
            'message' => 'Phase updated successfully'
        ]);
    }

    
}
