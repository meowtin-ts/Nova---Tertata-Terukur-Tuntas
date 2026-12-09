<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class UserManagementController extends Controller
{
    public function index()
    {
        $breadcrumb = [
            'main' => 'User Management',
            'sub'  => 'Index',
        ];
        $auth = Auth::user();
        $managers = [];

        if (in_array($auth->role, ['admin', 'manager'], true)) {
            $managers = User::where('role', 'manager')->get();
        }

        return view('pages.user-management.index', compact('breadcrumb', 'managers'));
    }

    public function datatable(Request $request)
    {
        $user = Auth::user();

        // Both Admin and Manager can view all accounts across all roles
        $query = User::query();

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
            $roleFilter = $request->input('role');
            if ($roleFilter === 'manager_staff') {
                $query->whereIn('role', ['manager', 'staff']);
            } else {
                $query->where('role', $roleFilter);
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
                    'staff'   => 'badge-light-primary',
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
                        // Detail user membuka halaman profil (bukan modal), mode baca-saja.
                        'type' => 'view',
                        'tag' => 'a',
                        'href' => route('profile.show', $row->id),
                        'title' => 'Lihat Profil',
                        'i18n' => 'users.view_profile',
                    ],
                ];

                // Admin can ONLY edit/delete roles below Admin (never fellow Admin accounts).
                // Manager is strictly read-only across all roles.
                $canManageTarget = $user->role === 'admin' && $row->role !== 'admin';

                if ($canManageTarget) {
                    $buttons[] = [
                        'type' => 'edit',
                        'class' => 'btn-edit',
                        'id' => $row->id,
                        'title' => 'Edit',
                        'i18n' => 'common.edit',
                    ];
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
        $auth = Auth::user();
        if ($auth->role !== 'admin') {
            abort(403, 'Role Anda hanya memiliki akses baca pada User Management.');
        }

        $breadcrumb = [
            'main' => 'User Management',
            'sub'  => 'Create User',
        ];

        $managers = User::where('role', 'manager')->get();
        $clients = Client::active()->get();

        return view('pages.user-management.create', compact('breadcrumb', 'clients', 'managers'));
    }

    public function store(Request $request)
    {
        $currentUser = Auth::user();
        if ($currentUser->role !== 'admin') {
            return $this->denyAccess($request, 'Role Anda hanya memiliki akses baca pada User Management.');
        }

        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $rules = [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => $request->has('password_confirmation') ? 'required|min:8|confirmed' : 'required|min:8',
            'photo'    => 'nullable|image|mimes:' . MediaStorage::IMAGE_EXTENSIONS . '|max:5120',
            'pic_user' => 'nullable|string|max:255',
            'role'     => 'required|in:admin,manager,staff',
            'manager_id' => 'nullable|exists:users,id',
        ];

        $validated = $request->validate($rules);

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $filename = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());

            if (!MediaStorage::storeUploaded($file, 'users', $filename)) {
                $message = MediaStorage::uploadFailureMessage('Foto user gagal diunggah ke storage, jadi user tidak disimpan');

                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['status' => 'error', 'message' => $message], 422);
                }

                return back()->withErrors(['photo' => $message])->withInput();
            }

            $validated['photo'] = $filename;
        }

        $validated['role'] = $request->role;
        $validated['manager_id'] = $validated['role'] === 'staff' ? $request->manager_id : null;
        $validated['password'] = Hash::make($validated['password']);
        $validated['pic_user'] = $validated['pic_user'] ?? strtoupper(substr(preg_replace('/\s+/', '', $validated['name']), 0, 6));

        $newUser = User::create($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => 'success',
                'title'   => 'Berhasil',
                'message' => 'User ' . $newUser->name . ' berhasil ditambahkan ke sistem.',
                'data'    => $newUser,
            ]);
        }

        return redirect()->route('user-management')
            ->with('success', 'User ' . $newUser->name . ' berhasil ditambahkan ke sistem.');
    }

    public function releaseStaff($id)
    {
        $user = User::findOrFail($id);

        if (Auth::user()->role !== 'admin') {
            return response()->json(['message' => 'Tidak diizinkan'], 403);
        }

        $user->update(['manager_id' => null]);

        return response()->json(['message' => 'Staff berhasil dilepaskan dari tim Manager']);
    }

    public function destroy(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $currentUser = Auth::user();

        if ($currentUser->role !== 'admin') {
            return $this->denyAccess($request, 'Role Anda hanya memiliki akses baca pada User Management.');
        }

        if ($user->role === 'admin') {
            return $this->denyAccess($request, 'Sesama akun Admin tidak dapat dihapus.');
        }

        if ($user->id === $currentUser->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak bisa menghapus akun Anda sendiri.',
            ], 422);
        }

        $userName = $user->name;
        $photo = $user->photo;
        $banner = $user->banner;

        DB::transaction(function () use ($user) {
            $userId = $user->id;

            // Lepaskan/nullify referensi opsional agar penghapusan user tidak terhalang FK RESTRICT/NO ACTION
            $nullableRefs = [
                ['users', 'manager_id'],
                ['minutes_of_meetings', 'created_by'],
                ['projects', 'created_by'],
                ['projects', 'updated_by'],
                ['project_tasks', 'updated_by'],
                ['notifications', 'actor_id'],
                ['audio_tracks', 'uploaded_by'],
                ['app_settings', 'updated_by'],
            ];

            foreach ($nullableRefs as [$table, $column]) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                    DB::table($table)->where($column, $userId)->update([$column => null]);
                }
            }

            // Hapus baris milik user yang memiliki FK wajib/cascade
            $ownedRows = [
                ['project_tasks', 'user_id'],
                ['notifications', 'user_id'],
                ['user_settings', 'user_id'],
                ['chatbot_messages', 'user_id'],
                ['chatbot_conversations', 'user_id'],
                ['sessions', 'user_id'],
            ];

            foreach ($ownedRows as [$table, $column]) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                    DB::table($table)->where($column, $userId)->delete();
                }
            }

            $user->delete();
        });

        MediaStorage::deleteStored($photo, 'users');
        MediaStorage::deleteStored($banner, 'banners');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => 'success',
                'title'   => 'Berhasil',
                'message' => 'User ' . $userName . ' telah dihapus dari sistem.',
            ]);
        }

        return redirect()->route('user-management')
            ->with('success', 'User ' . $userName . ' telah dihapus dari sistem.');
    }

    public function show(Request $request, $id)
    {
        // Detail user kini berupa halaman profil (baca-saja), bukan modal.
        if (! $request->ajax() && ! $request->expectsJson()) {
            return redirect()->route('profile.show', $id);
        }

        $user = User::with(['manager', 'assignedTasks.project', 'createdProjects'])->findOrFail($id);

        if ($request->ajax()) {
            return view('pages.user-management.partials.detail-content', compact('user'));
        }

        return response()->json(['status' => true, 'data' => $user]);
    }

    public function edit(Request $request, $id)
    {
        $auth = Auth::user();
        $user = User::findOrFail($id);

        if ($auth->role !== 'admin') {
            return $this->denyAccess($request, 'Role Anda hanya memiliki akses baca pada User Management.');
        }

        if ($user->role === 'admin') {
            return $this->denyAccess($request, 'Sesama akun Admin tidak dapat diedit.');
        }

        $managers = User::where('role', 'manager')->get();

        return view('pages.user-management.edit', compact('user', 'managers'));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $currentUser = Auth::user();

        if ($currentUser->role !== 'admin') {
            return $this->denyAccess($request, 'Role Anda hanya memiliki akses baca pada User Management.');
        }

        if ($user->role === 'admin') {
            return $this->denyAccess($request, 'Sesama akun Admin tidak dapat diedit.');
        }

        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $rules = [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email,' . $user->id,
            'password' => 'nullable|min:8',
            'photo'    => 'nullable|image|mimes:' . MediaStorage::IMAGE_EXTENSIONS . '|max:5120',
            'pic_user' => 'nullable|string|max:255',
            'role'     => 'required|in:admin,manager,staff',
            'manager_id' => 'nullable|exists:users,id',
        ];

        $validated = $request->validate($rules);

        if ($request->hasFile('photo')) {
            // Unggah dulu, baru hapus foto lama: kalau unggah gagal, foto lama tetap utuh.
            $stored = MediaStorage::storeUploaded($request->file('photo'), 'users');

            if (!$stored) {
                $message = MediaStorage::uploadFailureMessage('Foto user gagal diunggah ke storage, jadi perubahan tidak disimpan');

                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['status' => 'error', 'message' => $message], 422);
                }

                return back()->withErrors(['photo' => $message])->withInput();
            }

            MediaStorage::deleteStored($user->photo, 'users');
            $validated['photo'] = basename($stored);
        }

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        if ($validated['role'] !== 'staff') {
            $validated['manager_id'] = null;
        }

        $user->update($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'User ' . $user->name . ' berhasil diperbarui',
                'data'    => $user->fresh(),
            ]);
        }

        return redirect()->route('user-management')
            ->with('success', 'User ' . $user->name . ' berhasil diperbarui');
    }

    private function denyAccess(Request $request, string $message)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => 'error',
                'message' => $message,
            ], 403);
        }

        abort(403, $message);
    }
}
