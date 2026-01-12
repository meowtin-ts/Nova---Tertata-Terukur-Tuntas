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

        return view('pages.user-management.index', compact('breadcrumb'));
    }   
}
