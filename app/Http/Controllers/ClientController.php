<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Yajra\DataTables\DataTables;

class ClientController extends Controller
{
    public function index()
    {
        $breadcrumb = [
            'main' => 'Client',
            'sub'  => 'Index'
        ];

        $clients = Client::latest()->get();

        return view('pages.client.index', compact('breadcrumb', 'clients'));
    }

    public function datatable(Request $request)
    {
        $query = Client::query();

        $search = $this->resolveSearchQuery($request);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('client_code', 'like', "%{$search}%")
                    ->orWhere('client_name', 'like', "%{$search}%")
                    ->orWhere('client_type', 'like', "%{$search}%")
                    ->orWhere('pic_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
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
                return '
                    <div class="d-flex justify-content-center gap-2">
                        <button class="btn btn-icon btn-sm btn-light-info btn-show"
                            data-id="' . $row->id . '">
                            <i class="ki-solid ki-eye fs-5"></i>
                        </button>
                        <button 
                            class="btn btn-icon btn-sm btn-primary btn-edit"
                            data-id="'.$row->id.'"
                            data-bs-toggle="tooltip"
                            title="Edit">
                            <i class="ki-solid ki-pencil fs-5"></i>
                        </button>

                        <button 
                            class="btn btn-icon btn-sm btn-danger btn-delete"
                            data-id="'.$row->id.'"
                            data-bs-toggle="tooltip"
                            title="Hapus">
                            <i class="ki-solid ki-trash fs-5"></i>
                        </button>
                    </div>
                ';
            })
            ->rawColumns(['action'])


            ->rawColumns(['status', 'action'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $request->validate([
            'client_name' => 'required|string|max:255',
        ]);

        // Ambil client_code terakhir
        $lastClient = Client::orderBy('id', 'desc')->first();

        if ($lastClient && $lastClient->client_code) {
            // Ambil angka dari CL-XXX
            $lastNumber = (int) str_replace('CL-', '', $lastClient->client_code);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        $clientCode = 'CL-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

        Client::create([
            'client_code' => $clientCode,
            'client_name' => $request->client_name,
            'client_type' => $request->client_type,
            'pic_name'    => $request->pic_name,
            'email'       => $request->email,
            'phone'       => $request->phone,
            'address'     => $request->address,
            'status'      => 'active',
        ]);

        return redirect()->back();
    }

    public function edit($id)
    {
        $client = Client::findOrFail($id);
    
        return response()->json([
            'status' => true,
            'data' => $client
        ]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'client_name' => 'required'
        ]);

        Client::findOrFail($id)->update($request->all());

        return response()->json([
            'message' => 'Client berhasil diperbarui'
        ]);
    }

    public function show($id) {
        $client = Client::findOrFail($id);

        return response()->json([
            'status' => true,
            'data' => $client
        ]);
    }

    public function destroy($id)
    {
        $client = Client::findOrFail($id);
        $client->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Client berhasil dihapus'
        ]);
    }
}
