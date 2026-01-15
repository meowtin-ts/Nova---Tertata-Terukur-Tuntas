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

    
}
