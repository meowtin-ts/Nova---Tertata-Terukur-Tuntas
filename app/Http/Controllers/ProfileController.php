<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * Display the authenticated user's profile
     */
    public function index()
    {
        $breadcrumb = [
                    'main'  => 'Profil',
                    'sub'   => 'Index'
                ];
        $user = Auth::user();

        if ($user->role === 'manager') {
            $projectCount = Project::where('created_by', $user->id)->count();
            $completedCount = Project::where('created_by', $user->id)->where('status', 'completed')->count();
            $runningCount = Project::where('created_by', $user->id)->where('status', 'running')->count();
        } elseif ($user->role === 'admin') {
            $projectCount = Project::count();
            $completedCount = Project::where('status', 'completed')->count();
            $runningCount = Project::where('status', 'running')->count();
        } else {
           $projectCount = Project::where('created_by', $user->manager_id)->count();
           $completedCount = Project::where('created_by', $user->manager_id)->where('status', 'completed')->count();
           $runningCount = Project::where('created_by', $user->manager_id)->where('status', 'running')->count();
        }

        return view('pages.profile.index', compact('user', 'projectCount', 'completedCount', 'runningCount', 'breadcrumb'));
    }

    /**
     * Show the form for editing the authenticated user's profile
     */
    public function edit()
    {
        $breadcrumb = [
                    'main'  => 'Profil',
                    'sub' => 'Edit Profil'
                ];
        $user = Auth::user();
        
        return view('pages.profile.edit', compact('user', 'breadcrumb'));
    }

    /**
     * Update the authenticated user's profile
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id)
            ],
            'current_password' => ['nullable', 'required_with:password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'], // max 2MB
            'pic_user' => ['nullable', 'string', 'max:255']
        ]);

        $dataToUpdate = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'pic_user' => $validated['pic_user'] ?? null,
        ];

        if (!empty($validated['password'])) {
            if (!Hash::check($request->current_password, $user->password)) {
                return back()->withErrors([
                    'current_password' => 'Current password is incorrect.'
                ])->withInput();
            }

            $dataToUpdate['password'] = Hash::make($validated['password']);
        }

        if ($request->hasFile('photo')) {
            if ($user->photo) {
                if (Storage::disk('public')->exists('users/' . basename($user->photo))) {
                    Storage::disk('public')->delete('users/' . basename($user->photo));
                } elseif (Storage::disk('public')->exists($user->photo)) {
                    Storage::disk('public')->delete($user->photo);
                }
            }

            $file = $request->file('photo');
            $filename = time() . '_' . $user->id . '.' . $file->getClientOriginalExtension();
            $file->storeAs('users', $filename, 'public');
            
            $dataToUpdate['photo'] = $filename;
        }

        $user->update($dataToUpdate);

        return redirect()->route('profile.index')
            ->with('success', 'Profile berhasil diperbarui!');
    }

    /**
     * Delete user's profile photo
     * Method opsional untuk hapus foto
     */
    public function deletePhoto()
    {
        $user = Auth::user();

        if ($user->photo) {
            if (Storage::disk('public')->exists('users/' . basename($user->photo))) {
                Storage::disk('public')->delete('users/' . basename($user->photo));
            } elseif (Storage::disk('public')->exists($user->photo)) {
                Storage::disk('public')->delete($user->photo);
            }
            
            $user->update(['photo' => null]);

            return back()->with('success', 'Foto profil berhasil dihapus!');
        }

        return back()->with('error', 'Foto profil tidak ditemukan!');
    }
}