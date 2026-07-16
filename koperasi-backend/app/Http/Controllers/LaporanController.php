<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    /**
     * Ringkasan total simpanan / pinjaman / angsuran dari seluruh user.
     */
    public function summary()
    {
        // Semua user tanpa kecuali (supervisor + anggota)
        $userIds = User::pluck('id');

        $totalSimpanan = DB::table('simpanan')
            ->whereIn('user_id', $userIds)
            ->sum('jumlah');

        $totalPinjaman = DB::table('pinjaman')
            ->whereIn('user_id', $userIds)
            ->sum('jumlah_pinjaman');

        $totalAngsuran = DB::table('angsuran')
            ->join('pinjaman', 'angsuran.pinjaman_id', '=', 'pinjaman.id')
            ->whereIn('pinjaman.user_id', $userIds)
            ->sum('angsuran.jumlah_bayar');

        return response()->json([
            'total_simpanan' => $totalSimpanan,
            'total_pinjaman' => $totalPinjaman,
            'total_angsuran' => $totalAngsuran,
        ]);
    }

    /**
     * Data tabel anggota (semua user dengan total keuangan).
     * Response: Laravel pagination JSON (data + current_page + last_page, dll).
     */
    public function anggota(Request $request)
    {
        $perPage = (int) $request->input('per_page', 10);
        $search  = $request->input('search', '');

        // Semua user (supervisor, penanggung_jawab, anggota, dll) + total keuangan per user
        $users = User::query()
            ->select([
                'users.id',
                'users.nama',
                'users.username',
                'users.email',
                'users.role',
                'users.created_at',
                // total simpanan
                DB::raw('(SELECT COALESCE(SUM(jumlah), 0)
                          FROM simpanan
                          WHERE simpanan.user_id = users.id) AS total_simpanan'),
                // total pinjaman
                DB::raw('(SELECT COALESCE(SUM(jumlah_pinjaman), 0)
                          FROM pinjaman
                          WHERE pinjaman.user_id = users.id) AS total_pinjaman'),
                // total angsuran
                DB::raw('(
                    SELECT COALESCE(SUM(angsuran.jumlah_bayar), 0)
                    FROM angsuran
                    JOIN pinjaman ON angsuran.pinjaman_id = pinjaman.id
                    WHERE pinjaman.user_id = users.id
                ) AS total_angsuran'),
            ])
            ->when($search, function ($q, $search) {
                $q->where(function ($q2) use ($search) {
                    $q2->where('nama', 'like', "%{$search}%")
                       ->orWhere('email', 'like', "%{$search}%")
                       ->orWhere('username', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama')
            ->paginate($perPage);   
        return response()->json($users);
    }
}
