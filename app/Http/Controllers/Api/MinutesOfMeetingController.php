<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MinutesOfMeeting\StoreMinutesOfMeetingRequest;
use App\Http\Requests\MinutesOfMeeting\UpdateMinutesOfMeetingRequest;
use App\Models\MinutesOfMeeting;
use App\Services\MinutesOfMeetingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MinutesOfMeetingController extends Controller
{
    public function __construct(
        private readonly MinutesOfMeetingService $momService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $moms = MinutesOfMeeting::with('project.client')
            ->visibleTo($request->user())
            ->latest('meeting_date')
            ->paginate(15);

        return response()->json([
            'status' => true,
            'data' => $moms,
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $mom = MinutesOfMeeting::with('project.client')->findOrFail($id);

        return response()->json([
            'status' => true,
            'data' => $this->momService->buildDetailPayload($mom),
        ]);
    }

    public function store(StoreMinutesOfMeetingRequest $request): JsonResponse
    {
        $mom = $this->momService->createMom($request, $request->user()->id);

        return response()->json([
            'status' => true,
            'message' => 'Minutes of Meeting berhasil dibuat.',
            'data' => $mom,
        ], 201);
    }

    public function update(UpdateMinutesOfMeetingRequest $request, int $id): JsonResponse
    {
        $mom = MinutesOfMeeting::findOrFail($id);
        $updated = $this->momService->updateMom($request, $mom, $request->user()->id);

        return response()->json([
            'status' => true,
            'message' => 'Minutes of Meeting berhasil diperbarui.',
            'data' => $updated,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $mom = MinutesOfMeeting::findOrFail($id);
        $mom->delete();

        return response()->json([
            'status' => true,
            'message' => 'Minutes of Meeting berhasil dihapus.',
        ]);
    }
}
