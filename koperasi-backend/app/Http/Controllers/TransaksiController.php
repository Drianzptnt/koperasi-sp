<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransaksiController extends Controller
{
    /**
     * Get riwayat transaksi terakhir (semua user)
     */
    public function getRecentTransactions(Request $request)
    {
        try {
            $limit = $request->input('limit', 4);

            // ✅ Langsung JOIN ke users (tanpa tabel anggota)
            $transactions = DB::table('simpanan')
                ->select(
                    'simpanan.id',
                    'users.nama as guru',
                    DB::raw("'Simpanan' as jenis"),
                    'simpanan.jumlah as nominal',
                    'simpanan.created_at as tanggal'
                )
                ->join('users', 'simpanan.user_id', '=', 'users.id')
                ->unionAll(
                    DB::table('pinjaman')
                        ->select(
                            'pinjaman.id',
                            'users.nama as guru',
                            DB::raw("'Pinjaman' as jenis"),
                            'pinjaman.jumlah_pinjaman as nominal',
                            'pinjaman.created_at as tanggal'
                        )
                        ->join('users', 'pinjaman.user_id', '=', 'users.id')
                        ->where('pinjaman.status', 'disetujui')
                )
                ->orderByDesc('tanggal')
                ->limit($limit)
                ->get();

            // Format response
            $formatted = $transactions->map(function ($item) {
                return [
                    'guru' => $item->guru,
                    'jenis' => $item->jenis,
                    'nominal' => 'Rp ' . number_format($item->nominal, 0, ',', '.'),
                    'tanggal' => \Carbon\Carbon::parse($item->tanggal)->locale('id')->isoFormat('DD MMMM YYYY')
                ];
            });

            return response()->json($formatted);
            
        } catch (\Exception $e) {
            \Log::error('TransaksiController@getRecentTransactions error: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'Error fetching transactions',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
