<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $breadcrumb = [
            'main'  => 'Dashboard',
            'sub'   => 'Index'
        ];

        return view('pages.dashboard.index', compact('breadcrumb'));
    }
}
