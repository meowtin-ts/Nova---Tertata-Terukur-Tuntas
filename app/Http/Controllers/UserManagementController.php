<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class UserManagementController extends Controller
{
    public function index()
    {
        $breadcrumb = [
            'main'  => 'User Management',
            'sub'   => 'Index'
        ];
        $auth = Auth::user();
        $managers = [];

        if ($auth->role === 'admin') {
            $managers = User::where('role', 'manager')->get();
        }


        return view('pages.user-management.index', compact('breadcrumb', 'managers'));
    }

    public function datatable(Request $request)
    {
        $user = Auth::user();

        $query = User::query();
        if ($user->role === 'manager') {
            $query->where(function ($q) use ($user) {
                $q->where('manager_id', $user->id)
                    ->orWhereNull('manager_id');
            })
                ->where('role', 'staff')
                ->where('id', '!=', $user->id);
        }

        if ($user->role === 'admin') {
            $query->where('role', '!=', 'admin');
        }

        $search = $this->resolveSearchQuery($request);
        if ($search !== '') {
            $like = $this->likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('name', $like, "%{$search}%")
                    ->orWhere('email', $like, "%{$search}%")
                    ->orWhere('pic_user', $like, "%{$search}%")
                    ->orWhere('role', $like, "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('manager_id')) {
            $mgr = $request->input('manager_id');
            if ($mgr === 'none') {
                $query->whereNull('manager_id');
            } else {
                $query->where('manager_id', $mgr);
            }
        }

        $this->applyDateRangeFilter($query, 'created_at', $request->input('date_range'));

        $sortDir = $this->resolveSortDir($request);
        if (empty($request->input('order'))) {
            $query->orderBy('created_at', $sortDir)->orderBy('id', $sortDir);
        }

        return datatables()
            ->of($query) 
            ->addIndexColumn()
            ->addColumn('role', function ($row) {
                $class = [
                    'admin'   => 'badge-light-warning',
                    'manager' => 'badge-light-success',
                    'staff'   => 'badge-light-primary'
                ][$row->role] ?? 'badge-light-dark';

                return '<span class="badge ' . $class . '">' . strtoupper($row->role) . '</span>';
            })
            ->addColumn('photo', function ($row) {
                $photoUrl = $row->photo
                    ? url('/user-photo/' . basename($row->photo))
                    : asset('media/avatars/blank.png');

                return '<div style="width:40px;height:40px;border-radius:50%;overflow:hidden;border:1px solid #eee;display:inline-block;"><img src="' . e($photoUrl) . '" alt="' . e($row->name) . '" style="width:100%;height:100%;object-fit:cover;display:block;' . e($row->photoStyle()) . '"></div>';
            })
            ->addColumn('action', function ($row) use ($user) {
                $buttons = [
                    [
                        'type' => 'view',
                        'class' => 'btn-show',
                        'id' => $row->id,
                        'title' => 'Lihat Detail',
                        'i18n' => 'common.view',
                    ],
                ];

                $canManage = $user->role === 'admin'
                    || ($user->role === 'manager' && $row->role === 'staff' && ($row->manager_id === $user->id || $row->manager_id === null));

                if ($canManage) {
                    $buttons[] = [
                        'type' => 'edit',
                        'class' => 'btn-edit',
                        'id' => $row->id,
                        'title' => 'Edit',
                        'i18n' => 'common.edit',
                    ];
                }

                if (($user->role === 'admin' && $row->id !== $user->id) || $row->manager_id === $user->id) {
                    $buttons[] = [
                        'type' => 'delete',
                        'class' => 'btn-delete',
                        'id' => $row->id,
                        'title' => 'Hapus',
                        'i18n' => 'common.delete',
                    ];
                }

                return $this->renderActionButtons($buttons);
            })
            ->rawColumns(['action', 'photo', 'role'])
            ->make(true);
    }

    public function create()
    {
        $breadcrumb = [
            'main'  => 'User Management',
            'sub'   => 'Create User'
        ];

        $auth = Auth::user();
        $managers = $auth->role === 'admin' ? User::where('role', 'manager')->get() : collect();
        $clients = Client::active()->get();

        return view('pages.user-management.create', compact('breadcrumb', 'clients', 'managers'));
    }

    public function store(Request $request)
    {
        $currentUser = Auth::user();

        $rules = [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|min:8',
            'photo'    => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'pic_user' => 'required'
        ];

        if ($currentUser->role === 'admin') {
            $rules['role'] = 'required|in:admin,manager,staff';
        }



        $validated = $request->validate($rules);

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $filename = time() . '_' . $file->getClientOriginalName();
            if (MediaStorage::storeUploaded($file, 'users', $filename)) {
                $validated['photo'] = $filename;
            }
        }

        if ($currentUser->role === 'admin') {
            $validated['role'] = $request->role;
            $validated['manager_id'] = $request->manager_id;
        } elseif ($currentUser->role === 'manager') {
            $validated['role'] = 'staff';
            $validated['manager_id'] = $currentUser->id;
            if ($currentUser->role === 'manager') {
                $validated['role'] = 'staff';

                // Opsi A: Langsung jadi miliknya
                // $validated['manager_id'] = $currentUser->id;

                // Opsi B: Jika ingin buat staff "Yatim" (tanpa manager), set null:
                $validated['manager_id'] = null;
            }
        }

        $validated['password'] = bcrypt($validated['password']);

        User::create($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'title'  => 'Berhasil',
                'message' => 'User ' . $validated['name'] . ' berhasil ditambahkan ke sistem.'
            ]);
        }

        return redirect()->route('user-management')
            ->with('success', 'User ' . $validated['name'] . ' berhasil ditambahkan ke sistem.');
    }


    public function releaseStaff($id)
    {
        $user = User::findOrFail($id);

        // Pastikan hanya managernya sendiri yang bisa melepas
        if (Auth::user()->id !== $user->manager_id && Auth::user()->role !== 'admin') {
            return response()->json(['message' => 'Tidak diizinkan'], 403);
        }

        $user->update(['manager_id' => null]);

        return response()->json(['message' => 'Staff berhasil dilepaskan dari tim Anda']);
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $currentUser = Auth::user();

        if ($currentUser->role === 'manager') {
            if ($user->manager_id !== $currentUser->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Anda tidak memiliki akses untuk menghapus user di luar team Anda.'
                ], 403);
            }
        } elseif ($currentUser->role === 'staff') {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak.'
            ], 403);
        }

        if ($user->id === $currentUser->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak bisa menghapus akun Anda sendiri.'
            ], 422);
        }

        MediaStorage::deleteStored($user->photo, 'users');

        $user->delete();

        return response()->json([
            'status' => 'success',
            'title' => 'Berhasil',
            'message' => 'User ' . $user->name . ' telah dihapus dari sistem.'
        ]);
    }

    public function show($id)
    {
        $user = User::with(['assignedTasks.project', 'createdProjects'])->findOrFail($id);
        
        $breadcrumb = [
            'main' => 'User Management',
            'sub' => 'Detail'
        ];
        
        return view('pages.user-management.show', compact('user', 'breadcrumb'));
    }



    public function edit($id)
    {
        $auth = Auth::user();
        $managers = [];

        if ($auth->role === 'admin' || $auth->role === 'manager') {
            $managers = User::where('role', 'manager')->get();
        }

        $user = User::findOrFail($id);

        return view('pages.user-management.edit', compact('user', 'managers'));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $currentUser = Auth::user();

        if ($currentUser->role === 'manager') {
            $isOwner = ($user->manager_id === $currentUser->id);
            $isAvailable = ($user->manager_id === null && $user->role === 'staff');

            if (!$isOwner && !$isAvailable) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'User ini milik tim lain.'
                ], 403);
            }
        }

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'password' => 'nullable|min:8',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'pic_user' => 'required',
        ];

        if ($currentUser->role === 'admin') {
            $rules['role'] = 'required|in:admin,manager,staff';
            $rules['manager_id'] = 'nullable|exists:users,id';
        }

        $validated = $request->validate($rules);

        if ($request->hasFile('photo')) {
            MediaStorage::deleteStored($user->photo, 'users');
            $stored = MediaStorage::storeUploaded($request->file('photo'), 'users');
            if ($stored) {
                $validated['photo'] = $stored;
            }
        }

        if (!empty($validated['password'])) {
            $validated['password'] = bcrypt($validated['password']);
        } else {
            unset($validated['password']);
        }

        if ($currentUser->role === 'manager') {
            $validated['role'] = 'staff';
            $validated['manager_id'] = $currentUser->id;
        } else if ($currentUser->role === 'admin') {
            if ($validated['role'] !== 'staff') {
                $validated['manager_id'] = null;
            }
        }

        $user->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'User ' . $user->name . ' berhasil diperbarui',
        ]);
    }
}
