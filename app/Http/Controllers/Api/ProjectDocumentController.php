<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Services\ProjectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dokumen project untuk API: unduh (langsung / signed URL) dan hapus.
 *
 * Aturan akses mengikuti web (semua role untuk baca, pengelola project
 * untuk hapus) ditambah cek kepemilikan lewat Project::visibleTo() supaya user
 * hanya bisa mengambil file dari project yang memang boleh ia lihat.
 */
class ProjectDocumentController extends Controller
{
    private const SIGNED_URL_TTL_MINUTES = 5;

    public function __construct(
        private readonly ProjectService $projectService
    ) {}

    /**
     * GET /api/v1/projects/documents
     * Daftar dokumen project yang dapat diakses user (untuk lampiran chatbot).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $projects = Project::query()
            ->visibleTo($user)
            ->with('documents')
            ->get();

        $documents = [];
        foreach ($projects as $project) {
            foreach ($project->documents as $doc) {
                $documents[] = [
                    'id' => $doc->id,
                    'name' => $doc->name,
                    'project_id' => $project->id,
                    'project_name' => $project->project_name,
                    'file_path' => $doc->file_path,
                    'download_url' => route('api.project-documents.file', ['document' => $doc->id]),
                ];
            }
        }

        return response()->json([
            'status' => true,
            'data' => $documents,
        ]);
    }

    /**
     * GET /api/v1/projects/{project}/documents/{document}/download
     * Kirim file langsung; cocok untuk Flutter yang bisa mengirim header Bearer.
     */
    public function download(Request $request, int $project, int $document): Response|JsonResponse
    {
        $documentModel = $this->resolveDocument($request, $project, $document);

        $response = $this->projectService->downloadDocument($documentModel);

        if (! $response) {
            return response()->json([
                'status' => false,
                'message' => 'File fisik tidak ditemukan.',
            ], 404);
        }

        return $response;
    }

    /**
     * GET /api/v1/projects/{project}/documents/{document}/download-url
     * Tautan sementara (5 menit) untuk diunduh tanpa header Authorization.
     */
    public function downloadUrl(Request $request, int $project, int $document): JsonResponse
    {
        $documentModel = $this->resolveDocument($request, $project, $document);

        $expiresAt = now()->addMinutes(self::SIGNED_URL_TTL_MINUTES);
        $url = URL::temporarySignedRoute(
            'api.project-documents.file',
            $expiresAt,
            ['document' => $documentModel->id]
        );

        return response()->json([
            'status' => true,
            'message' => 'Tautan unduhan berhasil dibuat.',
            'data' => [
                'url' => $url,
                'expires_at' => $expiresAt->toIso8601String(),
            ],
        ]);
    }

    /**
     * DELETE /api/v1/projects/{project}/documents/{document}
     * Hapus permanen baris DB; file fisik dihapus setelah commit oleh StorageCleanupService.
     */
    public function destroy(Request $request, int $project, int $document): JsonResponse
    {
        $documentModel = $this->resolveDocument($request, $project, $document);

        $this->projectService->deleteDocument($documentModel);

        return response()->json([
            'status' => true,
            'message' => 'Dokumen berhasil dihapus.',
        ]);
    }

    /**
     * GET /api/v1/media/project-documents/{document} (middleware signed)
     * Tujuan signed URL; tanpa Bearer, keabsahan cukup dari signature + masa berlaku.
     */
    public function serveSigned(int $document): Response|JsonResponse
    {
        $documentModel = ProjectDocument::findOrFail($document);

        $response = $this->projectService->downloadDocument($documentModel);

        if (! $response) {
            return response()->json([
                'status' => false,
                'message' => 'File fisik tidak ditemukan.',
            ], 404);
        }

        return $response;
    }

    /**
     * Ambil dokumen yang boleh diakses user untuk project tertentu.
     * Tidak ada / tidak boleh diakses -> 404 supaya keberadaan data tidak bocor.
     */
    private function resolveDocument(Request $request, int $projectId, int $documentId): ProjectDocument
    {
        $project = Project::query()
            ->visibleTo($request->user())
            ->whereKey($projectId)
            ->firstOrFail();

        return $project->documents()->findOrFail($documentId);
    }
}
