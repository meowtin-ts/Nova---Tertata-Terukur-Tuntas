<?php

namespace App\Http\Controllers;

use App\Http\Requests\Client\StoreClientRequest;
use App\Http\Requests\Client\UpdateClientRequest;
use App\Models\Client;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $breadcrumb = [
            'main' => 'Client',
            'sub'  => 'Index'
        ];

        $clientFilters = [
            [
                'type' => 'select',
                'id' => 'filterClientType',
                'name' => 'client_type',
                'placeholder' => 'Semua Tipe',
                'placeholderI18n' => 'client.all_type',
                'searchPlaceholder' => 'Cari tipe client...',
                'value' => $request->input('client_type', ''),
                'options' => [
                    ['value' => 'Pemerintah', 'label' => 'Pemerintah', 'i18n' => 'client.type_gov'],
                    ['value' => 'Swasta', 'label' => 'Swasta', 'i18n' => 'client.type_private'],
                ],
            ],
            [
                'type' => 'select',
                'id' => 'filterClientStatus',
                'name' => 'status',
                'placeholder' => 'Semua Status',
                'placeholderI18n' => 'client.all_status',
                'searchPlaceholder' => 'Cari status...',
                'value' => $request->input('status', ''),
                'options' => [
                    ['value' => 'active', 'label' => 'Aktif', 'i18n' => 'common.active'],
                    ['value' => 'inactive', 'label' => 'Nonaktif', 'i18n' => 'common.inactive'],
                ],
            ],
            [
                'type' => 'date-range',
                'id' => 'filterClientDateRange',
                'name' => 'date_range',
                'placeholder' => 'Rentang tanggal...',
                'placeholderI18n' => 'common.date_range_placeholder',
                'value' => $request->input('date_range', ''),
            ],
        ];

        $searchValue = (string) $request->input('search', '');
        $sortDir = $this->resolveSortDir($request, 'sort', 'asc');

        return view('pages.client.index', compact('breadcrumb', 'clientFilters', 'searchValue', 'sortDir'));
    }

    public function datatable(Request $request)
    {
        $query = Client::query();

        $search = $this->resolveSearchQuery($request);
        if ($search !== '') {
            $like = $this->likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('client_code', $like, "%{$search}%")
                    ->orWhere('client_name', $like, "%{$search}%")
                    ->orWhere('client_type', $like, "%{$search}%")
                    ->orWhere('pic_name', $like, "%{$search}%")
                    ->orWhere('email', $like, "%{$search}%")
                    ->orWhere('phone', $like, "%{$search}%")
                    ->orWhere('address', $like, "%{$search}%");
            });
        }

        if ($request->filled('client_type')) {
            $query->where('client_type', $request->input('client_type'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $this->applyDateRangeFilter($query, 'created_at', $request->input('date_range'));

        $sortDir = $this->resolveSortDir($request);
        if (empty($request->input('order'))) {
            $query->orderBy('created_at', $sortDir)->orderBy('id', $sortDir);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->editColumn('status', function ($row) {
                $isActive = ($row->status ?? 'active') === 'active';
                $badgeClass = $isActive ? 'badge-light-success' : 'badge-light-danger';
                $label = $isActive ? 'Active' : 'Inactive';
                return '<span class="badge ' . $badgeClass . '">' . $label . '</span>';
            })
            ->addColumn('action', function ($row) {
                $user = Auth::user();
                $canManage = $user && in_array($user->role, ['admin', 'manager'], true);

                $buttons = [
                    [
                        'type' => 'view',
                        'class' => 'btn-show',
                        'id' => $row->id,
                        'title' => 'Lihat Detail',
                        'i18n' => 'common.view',
                    ],
                ];

                if ($canManage) {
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
            ->rawColumns(['status', 'action'])
            ->make(true);
    }

    public function store(StoreClientRequest $request)
    {
        $validated = $request->validated();

        if (!empty($validated['client_code'])) {
            $clientCode = $validated['client_code'];
        } else {
            $lastClient = Client::orderBy('id', 'desc')->first();
            $lastNumber = $lastClient && preg_match('/(\d+)$/', (string) $lastClient->client_code, $m)
                ? (int) $m[1]
                : 0;
            $nextNumber = $lastNumber + 1;
            $clientCode = 'CL-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
        }

        $client = Client::create([
            'client_code' => $clientCode,
            'client_name' => $validated['client_name'],
            'client_type' => $validated['client_type'] ?? null,
            'pic_name'    => $validated['pic_name'] ?? null,
            'email'       => $validated['email'] ?? null,
            'phone'       => $validated['phone'] ?? null,
            'address'     => $validated['address'] ?? null,
            'status'      => $validated['status'] ?? 'active',
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => true,
                'message' => 'Client berhasil ditambahkan',
                'data'    => $client,
            ]);
        }

        return redirect()->back()->with('success', 'Client berhasil ditambahkan');
    }

    public function edit($id)
    {
        $client = Client::findOrFail($id);
    
        return response()->json([
            'status' => true,
            'data' => $client
        ]);
    }

    public function update(UpdateClientRequest $request, $id)
    {
        $validated = $request->validated();

        $client = Client::findOrFail($id);
        $client->update([
            'client_name' => $validated['client_name'],
            'client_type' => $validated['client_type'] ?? null,
            'pic_name'    => $validated['pic_name'] ?? null,
            'email'       => $validated['email'] ?? null,
            'phone'       => $validated['phone'] ?? null,
            'address'     => $validated['address'] ?? null,
            'status'      => $validated['status'] ?? $client->status,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => true,
                'message' => 'Client berhasil diperbarui',
                'data'    => $client->fresh(),
            ]);
        }

        return redirect()->back()->with('success', 'Client berhasil diperbarui');
    }

    public function show($id)
    {
        $client = Client::with([
            'projects' => fn ($q) => $q
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->select(['id', 'client_id', 'project_code', 'project_name', 'status', 'phase', 'progress', 'start_date', 'end_date']),
        ])->findOrFail($id);

        return response()->json([
            'status' => true,
            'data' => $client,
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $client = Client::findOrFail($id);

        // Check only non-soft-deleted projects
        $projectCount = Project::where('client_id', $client->id)->count();
        if ($projectCount > 0) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Client masih memiliki proyek aktif. Silakan hapus semua proyek terlebih dahulu.'
                ], 422);
            }
            return redirect()->back()->with('error', 'Client masih memiliki proyek aktif.');
        }

        // Hard-delete soft-deleted projects related to this client
        // Ini perlu karena constraint cascadeOnDelete masih enforce pada soft-deleted rows
        Project::onlyTrashed()->where('client_id', $client->id)->forceDelete();

        $client->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => true,
                'message' => 'Client berhasil dihapus'
            ]);
        }

        return redirect()->back()->with('success', 'Client berhasil dihapus');
    }
}
