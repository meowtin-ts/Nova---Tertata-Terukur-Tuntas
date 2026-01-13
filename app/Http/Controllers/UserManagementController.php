<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\User;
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

    public function datatable(Request $request)
    {
        $projects = User::query();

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

        $clients = Client::active()->get();

        return view('pages.user-management.create', compact('breadcrumb', 'clients'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => bcrypt($validated['password']),
        ]);

        return response()->json([
            'status' => 'success',
            'title' => 'Berhasil',
            'message' => 'User berhasil ditambahkan',
            'data' => $user
        ]);
    }
}
