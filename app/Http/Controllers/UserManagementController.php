<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserManagement\StoreUserRequest;
use App\Http\Requests\UserManagement\UpdateUserRequest;
use App\Models\Client;
use App\Models\User;
use App\Services\UserManagementService;
use App\Support\Csv;
use App\Support\Xlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class UserManagementController extends Controller
{
    public function index(Request $request)
    {
        $breadcrumb = [
            'main' => 'User Management',
            'sub' => 'Index',
        ];
        $auth = Auth::user();
        $managers = $auth->hasPermission('view_users')
            ? User::where('role', 'manager')->get()
            : collect();

        $userFilters = [
            [
                'type' => 'select',
                'id' => 'filterUserRole',
                'name' => 'role',
                'placeholder' => 'Semua Role',
                'placeholderI18n' => 'users.all_role',
                'searchPlaceholder' => 'Cari role...',
                'value' => $request->input('role', ''),
                'options' => [
                    ['value' => 'manager', 'label' => 'Manager'],
                    ['value' => 'staff', 'label' => 'Staff'],
                    ['value' => 'manager_staff', 'label' => 'Manager & Staff', 'i18n' => 'users.role_manager_staff'],
                ],
            ],
            [
                'type' => 'select',
                'id' => 'filterUserCategory',
                'name' => 'category',
                'placeholder' => 'Semua Kategori',
                'value' => $request->input('category', ''),
                'options' => [
                    ['value' => 'frontend', 'label' => 'Frontend'],
                    ['value' => 'backend', 'label' => 'Backend'],
                    ['value' => 'fullstack', 'label' => 'Fullstack'],
                ],
            ],
            [
                'type' => 'date-range',
                'id' => 'filterUserDateRange',
                'name' => 'date_range',
                'placeholder' => 'Rentang tanggal...',
                'placeholderI18n' => 'common.date_range_placeholder',
                'value' => $request->input('date_range', ''),
            ],
        ];

        $searchValue = (string) $request->input('search', '');
        $sortDir = $this->resolveSortDir($request, 'sort', 'asc');

        $userManagementConfigJson = json_encode([
            'datatableUrl' => route('user-management.datatable'),
            'baseUrl' => url('user-management'),
        ]);

        return view('pages.user-management.index', compact('breadcrumb', 'managers', 'userFilters', 'searchValue', 'sortDir', 'userManagementConfigJson'));
    }

    public function datatable(Request $request)
    {
        $user = Auth::user();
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
            } elseif (in_array($roleFilter, ['manager', 'staff'], true)) {
                $query->where('role', $roleFilter);
            }
        }

        if ($request->filled('category') && in_array($request->input('category'), User::STAFF_CATEGORIES, true)) {
            $query->where('category', $request->input('category'));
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
                    'manager' => 'badge-light-success',
                    'staff' => 'badge-light-primary',
                ][$row->role] ?? 'badge-light-dark';

                return '<span class="badge ' . $class . '">' . strtoupper((string) $row->role) . '</span>';
            })
            ->addColumn('category', function ($row) {
                if (! $row->category) {
                    return '<span class="text-muted">-</span>';
                }

                return '<span class="badge ' . e($row->category_badge_class) . '">' . e(strtoupper($row->category)) . '</span>';
            })
            ->addColumn('photo', function ($row) {
                $photoUrl = $row->photoUrl();

                return '<div style="width:40px;height:40px;border-radius:50%;overflow:hidden;border:1px solid #eee;display:inline-block;"><img src="' . e($photoUrl) . '" alt="' . e($row->name) . '" style="width:100%;height:100%;object-fit:cover;display:block;' . e($row->photoStyle()) . '"></div>';
            })
            ->addColumn('action', function ($row) use ($user) {
                $buttons = [
                    [
                        'type' => 'view',
                        'tag' => 'a',
                        'href' => route('profile.show', $row->id),
                        'title' => 'Lihat Profil',
                        'i18n' => 'users.view_profile',
                    ],
                ];

                if (Gate::forUser($user)->allows('update', $row)) {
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
            ->rawColumns(['action', 'photo', 'role', 'category'])
            ->make(true);
    }

    /**
     * Export the user list (with active filters) as CSV. Password is never exported.
     */
    public function export(Request $request)
    {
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
            } elseif (in_array($roleFilter, ['manager', 'staff'], true)) {
                $query->where('role', $roleFilter);
            }
        }

        if ($request->filled('category') && in_array($request->input('category'), User::STAFF_CATEGORIES, true)) {
            $query->where('category', $request->input('category'));
        }

        $this->applyDateRangeFilter($query, 'created_at', $request->input('date_range'));
        $sortDir = $this->resolveSortDir($request);
        $query->orderBy('created_at', $sortDir)->orderBy('id', $sortDir);

        $isTemplate = $request->boolean('template');
        $rows = [];
        if ($isTemplate) {
            // Template uses the same column keys that import() reads.
            $headers = ['name', 'email', 'role', 'category', 'pic_user', 'manager_email', 'password'];
        } else {
            $headers = ['No', 'Nama', 'Email', 'Role', 'Kategori', 'PIC', 'Dibuat'];
            $index = 0;
            foreach ($query->cursor() as $userRow) {
                $rows[] = [
                    ++$index,
                    $userRow->name,
                    $userRow->email,
                    $userRow->role,
                    $userRow->category ?? '',
                    $userRow->pic_user ?? '',
                    $userRow->created_at ? $userRow->created_at->format('Y-m-d') : '',
                ];
            }
        }

        if ($isTemplate) {
            return Csv::download('template-import-user.csv', $headers, $rows);
        }
        if ($request->input('format') === 'csv') {
            return Csv::download('user-' . now()->format('Ymd-His') . '.csv', $headers, $rows);
        }

        return Xlsx::download('user-' . now()->format('Ymd-His') . '.xlsx', $headers, $rows);
    }

    /**
     * Import users from an uploaded CSV.
     */
    public function import(Request $request)
    {
        $response = Gate::inspect('create', User::class);
        if ($response->denied()) {
            return response()->json(['status' => false, 'message' => $response->message()], 403);
        }

        $error = Csv::validateUpload($request->file('file'));
        if ($error) {
            return response()->json($error, 422);
        }

        $rows = Csv::read($request->file('file'));
        if ($rows === []) {
            return response()->json([
                'status' => false,
                'message' => 'File CSV kosong atau header tidak terbaca.',
            ], 422);
        }

        $managers = User::query()->where('role', 'manager')->get(['id', 'email'])
            ->mapWithKeys(fn ($m) => [mb_strtolower(trim((string) $m->email)) => $m->id]);

        $created = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $name = trim((string) ($row['name'] ?? $row['nama'] ?? ''));
            $email = mb_strtolower(trim((string) ($row['email'] ?? '')));

            if ($name === '' || $email === '') {
                $errors[] = "Baris {$line}: name dan email wajib diisi.";
                $skipped++;
                continue;
            }
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Baris {$line}: format email '{$email}' tidak valid.";
                $skipped++;
                continue;
            }
            if (User::where('email', $email)->exists()) {
                $errors[] = "Baris {$line}: email '{$email}' sudah terdaftar.";
                $skipped++;
                continue;
            }

            $role = strtolower(trim((string) ($row['role'] ?? 'staff')));
            if (! in_array($role, ['manager', 'staff'], true)) {
                $role = 'staff';
            }

            $category = strtolower(trim((string) ($row['category'] ?? $row['kategori'] ?? '')));
            if (! in_array($category, User::STAFF_CATEGORIES, true)) {
                $category = null;
            }

            $managerId = null;
            $managerEmail = mb_strtolower(trim((string) ($row['manager_email'] ?? '')));
            if ($role === 'staff' && $managerEmail !== '') {
                $managerId = $managers[$managerEmail] ?? null;
            }

            $password = trim((string) ($row['password'] ?? ''));
            if ($password === '') {
                $password = '12341234';
            }

            try {
                User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => $password,
                    'role' => $role,
                    'category' => $role === 'staff' ? $category : null,
                    'manager_id' => $managerId,
                    'pic_user' => $row['pic_user'] ?? $row['pic'] ?? null,
                ]);
                $created++;
            } catch (\Throwable $e) {
                $errors[] = "Baris {$line}: " . $e->getMessage();
                $skipped++;
            }
        }

        return response()->json([
            'status' => true,
            'message' => "Import user selesai: {$created} ditambahkan, {$skipped} dilewati.",
            'created' => $created,
            'skipped' => $skipped,
            'errors' => $errors,
        ]);
    }

    public function create()
    {
        $response = Gate::inspect('create', User::class);
        if ($response->denied()) {
            abort(403, $response->message());
        }

        $breadcrumb = [
            'main' => 'User Management',
            'sub' => 'Create User',
        ];

        $managers = User::where('role', 'manager')->get();
        $clients = Client::active()->get();

        return view('pages.user-management.create', compact('breadcrumb', 'clients', 'managers'));
    }

    public function store(StoreUserRequest $request, UserManagementService $userService)
    {
        $result = $userService->createUser($request->validated(), $request->file('photo'));

        if (!$result['ok']) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $result['error']], 422);
            }

            return back()->withErrors(['photo' => $result['error']])->withInput();
        }

        $newUser = $result['user'];

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'title' => 'Berhasil',
                'message' => 'User ' . $newUser->name . ' berhasil ditambahkan ke sistem.',
                'data' => $newUser,
            ]);
        }

        return redirect()->route('user-management')
            ->with('success', 'User ' . $newUser->name . ' berhasil ditambahkan ke sistem.');
    }

    public function releaseStaff($id)
    {
        $user = User::findOrFail($id);

        if (Gate::denies('releaseStaff', User::class)) {
            return response()->json(['message' => 'Tidak diizinkan'], 403);
        }

        $user->update(['manager_id' => null]);

        return response()->json(['message' => 'Staff berhasil dilepaskan dari tim Manager']);
    }

    public function destroy(Request $request, $id, UserManagementService $userService)
    {
        $user = User::findOrFail($id);
        $response = Gate::inspect('delete', $user);

        if ($response->denied()) {
            if ((int) $user->id === (int) Auth::id()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $response->message(),
                ], 422);
            }

            return $this->denyAccess($request, $response->message());
        }

        $userName = $user->name;
        $userService->deleteUser($user);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'title' => 'Berhasil',
                'message' => 'User ' . $userName . ' telah dihapus dari sistem.',
            ]);
        }

        return redirect()->route('user-management')
            ->with('success', 'User ' . $userName . ' telah dihapus dari sistem.');
    }

    public function show(Request $request, $id)
    {
        if (!$request->ajax() && !$request->expectsJson()) {
            return redirect()->route('profile.show', $id);
        }

        $user = User::with(['manager', 'assignedTasks.project', 'createdProjects'])->findOrFail($id);

        if ($request->ajax()) {
            $hasProjects = $user->createdProjects->isNotEmpty();
            $hasTasks = $user->assignedTasks->isNotEmpty();

            return view('pages.user-management.partials.detail-content', compact('user', 'hasProjects', 'hasTasks'));
        }

        return response()->json(['status' => true, 'data' => $user]);
    }

    public function edit(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $response = Gate::inspect('update', $user);

        if ($response->denied()) {
            return $this->denyAccess($request, $response->message());
        }

        $managers = User::where('role', 'manager')->get();

        return view('pages.user-management.edit', compact('user', 'managers'));
    }

    public function update(UpdateUserRequest $request, $id, UserManagementService $userService)
    {
        $result = $userService->updateUser(
            $request->targetUser(),
            $request->validated(),
            $request->file('photo')
        );

        if (!$result['ok']) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $result['error']], 422);
            }

            return back()->withErrors(['photo' => $result['error']])->withInput();
        }

        $updatedUser = $result['user'];

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'User ' . $updatedUser->name . ' berhasil diperbarui',
                'data' => $updatedUser,
            ]);
        }

        return redirect()->route('user-management')
            ->with('success', 'User ' . $updatedUser->name . ' berhasil diperbarui');
    }

    private function denyAccess(Request $request, string $message)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'error',
                'message' => $message,
            ], 403);
        }

        abort(403, $message);
    }
}
