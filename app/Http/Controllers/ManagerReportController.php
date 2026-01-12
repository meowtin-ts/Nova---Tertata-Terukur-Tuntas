<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ManagerReportController extends Controller
{
    public function index()
    {
        $breadcrumb = [
            'main'  => 'Manager Report',
            'sub'   => 'Index'
        ];

        return view('pages.manager-report.index', compact('breadcrumb'));
    }
}
