<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class ProfileController extends Controller
{
    /**
     * Ambil data user yang sedang login
     */
    public function show(Request $request)
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json(['message' => 'User not authenticated'], 401);
            }

            // Cek apakah kolom avatar dan banner ada di table
            $hasAvatarColumn = \Schema::hasColumn('users', 'avatar');
            $hasBannerColumn = \Schema::hasColumn('users', 'banner');
            
            // Generate URL gambar dengan url() bukan asset()
            $avatarUrl = null;
            $bannerUrl = null;
            
            if ($hasAvatarColumn && $user->avatar) {
                $avatarUrl = url('storage/' . $user->avatar);
            }
            
            if ($hasBannerColumn && $user->banner) {
                $bannerUrl = url('storage/' . $user->banner);
            }
            
            return response()->json([
                'id' => $user->id,
                'nama' => $user->nama ?? 'User',
                'email' => $user->email ?? '',
                'username' => $user->nama ?? 'User', // Sama dengan nama
                'phone' => $user->no_hp ?? '',
                'role' => $user->role ? ucfirst($user->role) : 'User',
                'avatar' => $avatarUrl, // URL lengkap
                'banner' => $bannerUrl, // URL lengkap
                'created_at' => $user->created_at ? $user->created_at->locale('id')->isoFormat('D MMMM YYYY') : date('d F Y')
            ]);

        } catch (\Exception $e) {
            Log::error('Profile show error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error loading profile',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update profile - TIDAK WAJIB ISI SEMUA
     */
    public function updateProfile(Request $request)
    {
        try {
            // Validasi: field optional (tidak wajib diisi semua)
            $validator = Validator::make($request->all(), [
                'username' => 'nullable|string|max:255',
                'phone' => 'nullable|string|max:20',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $user = $request->user();
            
            // Update hanya field yang dikirim (partial update)
            $updated = false;
            
            if ($request->has('username') && $request->username) {
                $user->nama = $request->username;
                $updated = true;
            }
            
            if ($request->has('phone')) {
                $user->no_hp = $request->phone;
                $updated = true;
            }
            
            if ($updated) {
                $user->save();
            }

            return response()->json([
                'message' => 'Profil berhasil diperbarui',
                'user' => [
                    'id' => $user->id,
                    'nama' => $user->nama,
                    'username' => $user->nama,
                    'phone' => $user->no_hp,
                    'role' => ucfirst($user->role),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Profile update error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal memperbarui profil',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update password
     */
    public function updatePassword(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'newPassword' => 'required|string|min:8|max:12|regex:/^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*#?&])[A-Za-z\d@$!%*#?&]{8,12}$/',
                'confirmPassword' => 'required|same:newPassword',
            ], [
                'newPassword.regex' => 'Password harus mengandung huruf, angka, dan simbol.',
                'confirmPassword.same' => 'Konfirmasi password tidak cocok.'
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $user = $request->user();
            $user->password = Hash::make($request->newPassword);
            $user->save();

            return response()->json(['message' => 'Password berhasil diubah']);

        } catch (\Exception $e) {
            Log::error('Password update error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal mengubah password',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Upload avatar
     */
    public function uploadAvatar(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'avatar' => 'required|image|mimes:jpeg,png,jpg|max:2048',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $user = $request->user();

            // Hapus avatar lama jika ada
            if (isset($user->avatar) && $user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }

            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = $path;
            $user->save();

            return response()->json([
                'message' => 'Foto profil berhasil diperbarui',
                'avatar_url' => url('storage/' . $path)
            ]);

        } catch (\Exception $e) {
            Log::error('Avatar upload error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal upload foto profil',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Upload banner
     */
    public function uploadBanner(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'banner' => 'required|image|mimes:jpeg,png,jpg|max:5120',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $user = $request->user();

            // Hapus banner lama jika ada
            if (isset($user->banner) && $user->banner) {
                Storage::disk('public')->delete($user->banner);
            }

            $path = $request->file('banner')->store('banners', 'public');
            $user->banner = $path;
            $user->save();

            return response()->json([
                'message' => 'Latar berhasil diperbarui',
                'banner_url' => url('storage/' . $path)
            ]);

        } catch (\Exception $e) {
            Log::error('Banner upload error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal upload latar',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}