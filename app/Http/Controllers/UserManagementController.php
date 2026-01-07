<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class UserManagementController extends Controller
{
    public function index()
    {
        $breadcrumb = [
            'main'  => 'User Management',
            'sub'   => 'Index'
        ];

        return view('user-management.index', compact('breadcrumb'));
    }
}
