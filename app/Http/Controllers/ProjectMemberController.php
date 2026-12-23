<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectMember;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectMemberController extends Controller
{
    public function store(Request $request, $project)
    {
        $projectModel = Project::findOrFail($project);

        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role' => ['required', 'string', Rule::in(array_keys(ProjectMember::PROJECT_ROLES))],
        ]);

        $exists = ProjectMember::query()
            ->where('project_id', $projectModel->id)
            ->where('user_id', $data['user_id'])
            ->exists();

        if ($exists) {
            return response()->json([
                'status' => false,
                'message' => 'User ini sudah menjadi anggota project.',
                'errors' => ['user_id' => ['User ini sudah menjadi anggota project.']],
            ], 422);
        }

        $member = ProjectMember::create([
            'project_id' => $projectModel->id,
            'user_id' => $data['user_id'],
            'role' => $data['role'],
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Anggota project berhasil ditambahkan.',
            'data' => $member->load('user:id,name,role,category,photo,photo_pos_x,photo_pos_y,photo_zoom'),
        ]);
    }

    public function update(Request $request, ProjectMember $member)
    {
        $data = $request->validate([
            'role' => ['required', 'string', Rule::in(array_keys(ProjectMember::PROJECT_ROLES))],
        ]);

        $member->update(['role' => $data['role']]);

        return response()->json([
            'status' => true,
            'message' => 'Role anggota project berhasil diperbarui.',
            'data' => $member->fresh('user:id,name,role,category'),
        ]);
    }

    public function destroy(ProjectMember $member)
    {
        $member->delete();

        return response()->json([
            'status' => true,
            'message' => 'Anggota project berhasil dihapus.',
        ]);
    }
}
