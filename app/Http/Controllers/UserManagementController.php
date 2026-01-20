<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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
            ->addColumn('role', function ($row) {
                if ($row->role == 'admin') {
                    return '<span class="badge badge-light-warning">' . $row->role . '</span>';
                } else if ($row->role == 'manager') {
                    return '<span class="badge badge-light-success">' . $row->role . '</span>';
                } else {
                    return '<span class="badge badge-light-primary">' . $row->role . '</span>';
                }
            })
            ->addColumn('photo', function ($row) {
                $img = $row->photo
                    ? asset('storage/' . $row->photo)
                    : asset('media/avatars/blank.png');

                return '<img src="' . url('/user-photo/' . basename($row->photo)) . '" style="width:50px;height:50px;object-fit:cover;border-radius:50%;">';
            })
            ->addColumn('action', function ($row) {
                return '
                <button class="btn btn-icon btn-sm btn-light-info btn-show"
                data-id="' . $row->id . '">
                <i class="ki-solid ki-eye fs-5"></i>
                </button>
                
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
            ->rawColumns(['status', 'action', 'photo', 'role'])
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
            'photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048'
        ]);

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')
                ->store('users', 'public');
        }

        $validated['password'] = bcrypt($validated['password']);

        $user = User::create($validated);

        return response()->json([
            'status' => 'success',
            'title' => 'Berhasil',
            'message' => 'User berhasil ditambahkan'
        ]);
    }



    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $user->delete();

        return response()->json([
            'status' => 'success',
            'title' => 'Berhasil',
            'message' => $user->name . ' berhasil dihapus'
        ]);
    }

    public function show($id)
    {
        $user = User::findOrFail($id);
        return view('pages.user-management.show', compact('user'));
    }



    public function edit($id)
    {
        $user = User::findOrFail($id);

        return view('pages.user-management.edit', compact('user'));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'password' => 'nullable|min:8',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048'
        ]);

        if ($request->hasFile('photo')) {
            if ($user->photo && Storage::disk('public')->exists($user->photo)) {
                Storage::disk('public')->delete($user->photo);
            }

            $validated['photo'] = $request->file('photo')
                ->store('users', 'public');
        }

        if (!empty($validated['password'])) {
            $validated['password'] = bcrypt($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'User berhasil diperbarui'
        ]);
    }
}
