<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $projectCount = Project::where('created_by', $user->id)->count();

        return view('pages.profile.index', compact('user', 'projectCount'));
    }
}
