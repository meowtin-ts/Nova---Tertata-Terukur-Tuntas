<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

    public function datatable(Request $request)
    {
        $projects = User::with('client')->latest();

        return datatables()
            ->of($projects)
            ->addIndexColumn()
            ->addColumn('client', fn($row) => $row->client->client_name ?? '-')
            ->addColumn('status', function ($row) {
                return '<span class="badge badge-light-primary">'
                    . $row->status_label .
                    '</span>';
            })
            ->addColumn('phase', fn($row) => $row->phase_label)
            ->addColumn('period', function ($row) {
                if (!$row->start_date) return '-';
                return $row->start_date->format('d M Y')
                    . ' - ' .
                    optional($row->end_date)->format('d M Y');
            })
            ->addColumn('action', function ($row) {
                return '
                    <a href="' . route('project.show', $row->id) . '"
                        class="btn btn-icon btn-sm btn-light-info">
                        <i class="ki-solid ki-eye fs-5"></i>
                    </a>

                    <button class="btn btn-icon btn-sm btn-light-primary btn-edit"
                            data-id="' . $row->id . '">
                        <i class="ki-solid ki-pencil fs-5"></i>
                    </button>

                    <button class="btn btn-icon btn-sm btn-light-danger btn-delete"
                            data-id="' . $row->id . '">
                        <i class="ki-solid ki-trash fs-5"></i>
                    </button>
                ';
            })
            ->rawColumns(['status', 'action'])
            ->make(true);
    }

    
    public function create()
    {
        $breadcrumb = [
            'main'  => 'User Management',
            'sub'   => 'Create User'
        ];

        return view('pages.user-management.create', compact('breadcrumb'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        return redirect()->route('user-management')->with('success', 'User created successfully.');
    }
}
