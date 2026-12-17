<?php

namespace App\Http\Controllers;

use App\Http\Requests\Client\StoreClientRequest;
use App\Http\Requests\Client\UpdateClientRequest;
use App\Models\Client;
use App\Services\ClientService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class ClientController extends Controller
{
    public function __construct(
        private readonly ClientService $clientService
    ) {}

    public function index(Request $request)
    {
        $breadcrumb = [
            'main' => 'Client',
            'sub' => 'Index',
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

        $clientConfigJson = json_encode([
            'datatableUrl' => route('client.datatable'),
            'baseUrl' => url('client'),
            'projectBaseUrl' => url('project'),
        ]);

        return view('pages.client.index', compact('breadcrumb', 'clientFilters', 'searchValue', 'sortDir', 'clientConfigJson'));
    }

    public function datatable(Request $request)
    {
        $search = $this->resolveSearchQuery($request);

        $query = $this->clientService->filteredQuery([
            'search' => $search,
            'client_type' => $request->input('client_type'),
            'status' => $request->input('status'),
            'date_range' => $request->input('date_range'),
        ]);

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

                return '<span class="badge '.$badgeClass.'">'.$label.'</span>';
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
        $client = $this->clientService->createClient($request->validated());

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'message' => 'Client berhasil ditambahkan',
                'data' => $client,
            ]);
        }

        return redirect()->back()->with('success', 'Client berhasil ditambahkan');
    }

    public function edit($id)
    {
        $client = Client::findOrFail($id);

        return response()->json([
            'status' => true,
            'data' => $client,
        ]);
    }

    public function update(UpdateClientRequest $request, $id)
    {
        $client = Client::findOrFail($id);
        $client = $this->clientService->updateClient($client, $request->validated());

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'message' => 'Client berhasil diperbarui',
                'data' => $client,
            ]);
        }

        return redirect()->back()->with('success', 'Client berhasil diperbarui');
    }

    public function show($id)
    {
        $client = $this->clientService->findWithProjects($id);

        return response()->json([
            'status' => true,
            'data' => $client,
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $client = Client::findOrFail($id);

        try {
            $this->clientService->deleteClient($client);
        } catch (ValidationException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => false,
                    'message' => $e->validator->errors()->first('client'),
                ], 422);
            }

            return redirect()->back()->with('error', 'Client masih memiliki proyek aktif.');
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'message' => 'Client berhasil dihapus',
            ]);
        }

        return redirect()->back()->with('success', 'Client berhasil dihapus');
    }
}
