<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AnggotaController extends Controller
{
    /**
     
     * GET ALL ANGGOTA (Supervisor Only)
     * Route: GET /api/anggota
     
     */
    public function index(Request $request)
    {
        try {
            $search = $request->input('search', '');
            $perPage = $request->input('per_page', 10);
            $role = $request->input('role', 'anggota');

            $query = User::query();

            // Filter role
            switch ($role) {
                case 'all':
                    $query->whereIn('role', ['anggota', 'supervisor', 'penanggung_jawab']);
                    break;
                case 'non-supervisor':
                    $query->whereIn('role', ['anggota', 'penanggung_jawab']);
                    break;
                default:
                    $query->where('role', $role);
                    break;
            }

            // Search
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%");
                });
            }

            $anggota = $query->orderBy('created_at', 'desc')
                ->paginate($perPage);

            return response()->json($anggota);
        } catch (\Exception $e) {
            Log::error('AnggotaController@index: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error fetching anggota',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     
     * GET DETAIL ANGGOTA BY ID (Supervisor Only)
     * Route: GET /api/anggota/{id}
     
     */
    public function show($id)
    {
        try {
            $anggota = User::findOrFail($id);

            // Hitung total simpanan
            $totalSimpanan = DB::table('simpanan')
                ->where('user_id', $id)
                ->sum('jumlah');

            // Hitung total pinjaman yang disetujui
            $totalPinjaman = DB::table('pinjaman')
                ->where('user_id', $id)
                ->where('status', 'disetujui')
                ->sum('jumlah_pinjaman');

            // Hitung total angsuran yang sudah dibayar
            $totalAngsuran = DB::table('angsuran')
                ->join('pinjaman', 'angsuran.pinjaman_id', '=', 'pinjaman.id')
                ->where('pinjaman.user_id', $id)
                ->sum('angsuran.jumlah_bayar');

            return response()->json([
                'id' => $anggota->id,
                'nama' => $anggota->nama,
                'username' => $anggota->username,
                'email' => $anggota->email,
                'role' => $anggota->role,
                'no_hp' => $anggota->no_hp,
                'alamat' => $anggota->alamat,
                'avatar' => $anggota->avatar,
                'status' => $anggota->status ?? 'active',
                'created_at' => $anggota->created_at->locale('id')->isoFormat('D MMMM YYYY'),
                'total_simpanan' => (float) $totalSimpanan,
                'total_pinjaman' => (float) $totalPinjaman,
                'total_angsuran' => (float) $totalAngsuran,
                'sisa_pinjaman' => (float) ($totalPinjaman - $totalAngsuran)
            ]);
        } catch (\Exception $e) {
            Log::error('AnggotaController@show: ' . $e->getMessage(), [
                'anggota_id' => $id
            ]);
            return response()->json([
                'message' => 'Error fetching user detail',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     
     * GET FINANCIAL SUMMARY (Anggota yang sedang login)
     * Route: GET /api/anggota/financial-summary
     
     */
    public function getFinancialSummary(Request $request)
    {
        try {
            // Ambil ID user yang sedang login
            $userId = $request->user()->id;

            // Total Simpanan
            $totalSimpanan = DB::table('simpanan')
                ->where('user_id', $userId)
                ->sum('jumlah');

            // Total Pinjaman (hanya yang sudah disetujui)
            $totalPinjaman = DB::table('pinjaman')
                ->where('user_id', $userId)
                ->where('status', 'disetujui')
                ->sum('jumlah_pinjaman');

            // Total Angsuran yang sudah dibayar
            $totalAngsuran = DB::table('angsuran')
                ->join('pinjaman', 'angsuran.pinjaman_id', '=', 'pinjaman.id')
                ->where('pinjaman.user_id', $userId)
                ->sum('angsuran.jumlah_bayar');

            // Hitung sisa pinjaman
            $sisaPinjaman = $totalPinjaman - $totalAngsuran;

            return response()->json([
                'success' => true,
                'data' => [
                    'totalSimpanan' => (float) $totalSimpanan,
                    'totalPinjaman' => (float) $totalPinjaman,
                    'totalAngsuran' => (float) $totalAngsuran,
                    'sisaPinjaman' => (float) $sisaPinjaman
                ]
            ], 200);

        } catch (\Exception $e) {
            Log::error('AnggotaController@getFinancialSummary: ' . $e->getMessage(), [
                'user_id' => $request->user()->id ?? null,
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error mengambil data financial summary',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     
     * CREATE NEW ANGGOTA (Supervisor Only)
     * Route: POST /api/anggota
     
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'nama' => 'required|string|max:255',
                'username' => 'required|string|max:255|unique:users,username',
                'email' => 'required|email|max:255|unique:users,email',
                'password' => 'required|string|min:6',
                'role' => 'required|in:penanggung_jawab,anggota',
                'no_hp' => 'required|string|max:20',
                'alamat' => 'required|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = User::create([
                'nama' => $request->nama,
                'username' => $request->username,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => $request->role,
                'no_hp' => $request->no_hp,
                'alamat' => $request->alamat,
                'status' => 'active' // Default status active
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Anggota berhasil ditambahkan',
                'data' => $user
            ], 201);

        } catch (\Exception $e) {
            Log::error('AnggotaController@store: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error creating anggota',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     
     * UPDATE ANGGOTA (Supervisor Only)
     * Route: PUT /api/anggota/{id}
     
     */
    public function update(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'username' => 'required|string|max:255|unique:users,username,' . $id,
                'no_hp' => 'required|string|max:20',
                'alamat' => 'nullable|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = User::findOrFail($id);
            $user->username = $request->username;
            $user->no_hp = $request->no_hp;
            
            if ($request->has('alamat')) {
                $user->alamat = $request->alamat;
            }

            $user->save();

            return response()->json([
                'success' => true,
                'message' => 'Data anggota berhasil diperbarui',
                'data' => $user
            ], 200);

        } catch (\Exception $e) {
            Log::error('AnggotaController@update: ' . $e->getMessage(), [
                'anggota_id' => $id
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error updating user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     
     * DELETE ANGGOTA (Supervisor Only)
     * Route: DELETE /api/anggota/{id}
     
     */
    public function destroy($id)
    {
        try {
            $user = User::findOrFail($id);
            
            // Cegah menghapus supervisor
            if ($user->role === 'supervisor') {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak dapat menghapus supervisor'
                ], 403);
            }

            // Cegah menghapus diri sendiri
            if ($user->id === auth()->user()->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak dapat menghapus akun Anda sendiri'
                ], 403);
            }

            $user->delete();

            return response()->json([
                'success' => true,
                'message' => 'Anggota berhasil dihapus'
            ], 200);

        } catch (\Exception $e) {
            Log::error('AnggotaController@destroy: ' . $e->getMessage(), [
                'anggota_id' => $id
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error deleting user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     
     * TOGGLE STATUS ANGGOTA (Supervisor Only)
     * Route: PUT /api/anggota/{id}/toggle-status
     
     */
    public function toggleStatus(Request $request, $id)
    {
        try {
            $supervisor = auth()->user();
            $user = User::findOrFail($id);

            // Cegah mengubah status supervisor lain
            if ($user->role === 'supervisor') {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak dapat mengubah status supervisor lain'
                ], 403);
            }

            // Cegah mengubah status diri sendiri
            if ($user->id === $supervisor->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak dapat mengubah status akun Anda sendiri'
                ], 403);
            }

            // Cek jika user sedang login saat akan dinonaktifkan
            if ($user->status === 'active') {
                $hasActiveSessions = DB::table('sessions')
                    ->where('user_id', $user->id)
                    ->exists();

                if ($hasActiveSessions) {
                    return response()->json([
                        'success' => false,
                        'message' => 'User sedang login, silakan logout user terlebih dahulu',
                        'has_active_session' => true
                    ], 422);
                }
            }

            // Toggle status
            $newStatus = $user->status === 'active' ? 'inactive' : 'active';
            $user->update(['status' => $newStatus]);

            return response()->json([
                'success' => true,
                'message' => "Status berhasil diubah menjadi {$newStatus}",
                'status' => $newStatus
            ], 200);

        } catch (\Exception $e) {
            Log::error('AnggotaController@toggleStatus: ' . $e->getMessage(), [
                'anggota_id' => $id
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error toggling status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     
     * FORCE LOGOUT USER (Supervisor Only)
     * Route: POST /api/anggota/{id}/force-logout
     */
    public function forceLogout(Request $request, $id)
    {
        try {
            $user = User::findOrFail($id);

            // Hapus semua session user
            DB::table('sessions')->where('user_id', $user->id)->delete();
            
            // Set status menjadi inactive
            $user->update(['status' => 'inactive']);

            return response()->json([
                'success' => true,
                'message' => 'User berhasil di-logout dan status diubah menjadi inactive',
                'status' => 'inactive'
            ], 200);

        } catch (\Exception $e) {
            Log::error('AnggotaController@forceLogout: ' . $e->getMessage(), [
                'anggota_id' => $id
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error force logout user',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
    