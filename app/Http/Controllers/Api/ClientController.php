<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StoreClientRequest;
use App\Http\Requests\Client\UpdateClientRequest;
use App\Models\Client;
use App\Services\ClientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ClientController extends Controller
{
    public function __construct(
        private readonly ClientService $clientService
    ) {}

    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->denyUnlessCanManage($request)) {
            return $denied;
        }

        $clients = $this->clientService->paginate([
            'search' => $request->input('search', ''),
            'client_type' => $request->input('client_type'),
            'status' => $request->input('status'),
            'date_range' => $request->input('date_range'),
            'sort_by' => $request->input('sort_by', 'created_at'),
            'sort_dir' => $request->input('sort_dir', 'desc'),
            'per_page' => $request->input('per_page', 15),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Daftar client berhasil diambil.',
            'data' => $clients,
        ]);
    }

    public function show(int $id, Request $request): JsonResponse
    {
        if ($denied = $this->denyUnlessCanManage($request)) {
            return $denied;
        }
        
        $client = $this->clientService->findWithProjects($id);

        return response()->json([
            'status' => true,
            'message' => 'Detail client berhasil diambil.',
            'data' => $client,
        ]);
    }

    public function store(StoreClientRequest $request): JsonResponse
    {
        if ($denied = $this->denyUnlessCanManage($request)) {
            return $denied;
        }

        $client = $this->clientService->createClient($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Client berhasil ditambahkan.',
            'data' => $client,
        ], 201);
    }

    public function update(UpdateClientRequest $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnlessCanManage($request)) {
            return $denied;
        }

        $client = Client::findOrFail($id);
        $updated = $this->clientService->updateClient($client, $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Client berhasil diperbarui.',
            'data' => $updated,
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        if ($denied = $this->denyUnlessCanManage($request)) {
            return $denied;
        }

        $client = Client::findOrFail($id);

        try {
            $this->clientService->deleteClient($client);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => false,
                'message' => $e->validator->errors()->first('client'),
            ], 422);
        }

        return response()->json([
            'status' => true,
            'message' => 'Client berhasil dihapus.',
        ]);
    }

    /**
     * Same rule as the web module: only admin/manager may write (gate ``manage-clients``).
     */
    private function denyUnlessCanManage(Request $request): ?JsonResponse
    {
        if (Gate::forUser($request->user())->allows('manage-clients')) {
            return null;
        }

        return response()->json([
            'status' => false,
            'message' => 'Role Anda tidak memiliki akses untuk mengelola client.',
        ], 403);
    }
}
