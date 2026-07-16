<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AngsuranController extends Controller
{
    /**
     * Get angsuran by user_id dengan filter tahun
     */
    public function getByUser(Request $request, $userId)
    {
        try {
            $year = $request->input('year', date('Y'));

            // Ambil semua angsuran untuk user
            $angsuran = DB::table('angsuran')
                ->join('pinjaman', 'angsuran.pinjaman_id', '=', 'pinjaman.id')
                ->where('pinjaman.user_id', $userId)
                ->whereYear('angsuran.tanggal_bayar', $year)
                ->select(
                    'angsuran.id',
                    'angsuran.jumlah_bayar',
                    'angsuran.tanggal_bayar',
                    'angsuran.keterangan',
                    'pinjaman.jumlah_pinjaman',
                    'pinjaman.id as pinjaman_id'
                )
                ->orderBy('angsuran.tanggal_bayar', 'desc')
                ->get();

            // Hitung sisa pinjaman per angsuran
            $data = [];
            foreach ($angsuran as $index => $item) {
                // Hitung total angsuran untuk pinjaman ini sampai tanggal ini
                $totalAngsuranSampaiTanggal = DB::table('angsuran')
                    ->where('pinjaman_id', $item->pinjaman_id)
                    ->where('tanggal_bayar', '<=', $item->tanggal_bayar)
                    ->sum('jumlah_bayar');

                $sisaPinjaman = max(0, $item->jumlah_pinjaman - $totalAngsuranSampaiTanggal);

                $data[] = [
                    'no' => $index + 1,
                    'jumlah_bayar' => 'Rp ' . number_format($item->jumlah_bayar, 0, ',', '.'),
                    'sisa_pinjaman' => 'Rp ' . number_format($sisaPinjaman, 0, ',', '.'),
                    'tanggal' => \Carbon\Carbon::parse($item->tanggal_bayar)
                        ->locale('id')
                        ->isoFormat('D MMMM YYYY'),
                    'keterangan' => $item->keterangan ?? '-',
                ];
            }

            // Hitung total bayar
            $totalBayar = DB::table('angsuran')
                ->join('pinjaman', 'angsuran.pinjaman_id', '=', 'pinjaman.id')
                ->where('pinjaman.user_id', $userId)
                ->whereYear('angsuran.tanggal_bayar', $year)
                ->sum('angsuran.jumlah_bayar');

            return response()->json([
                'success' => true,
                'data' => $data,
                'total_bayar' => 'Rp ' . number_format($totalBayar, 0, ',', '.'),
                'summary' => [
                    'total_items' => count($data),
                    'year' => $year
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('AngsuranController@getByUser error: ' . $e->getMessage());

            return response()->json([
                'message' => 'Error fetching angsuran',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Rekap angsuran untuk anggota yang sedang login
     */
    public function rekapByAnggota(Request $request)
    {
        try {
            $user = $request->user();
            $year = $request->input('year', date('Y'));

            // Ambil semua angsuran untuk user
            $angsuran = DB::table('angsuran')
                ->join('pinjaman', 'angsuran.pinjaman_id', '=', 'pinjaman.id')
                ->where('pinjaman.user_id', $user->id)
                ->whereYear('angsuran.tanggal_bayar', $year)
                ->select(
                    'angsuran.id',
                    'angsuran.jumlah_bayar',
                    'angsuran.tanggal_bayar',
                    'angsuran.keterangan',
                    'pinjaman.jumlah_pinjaman',
                    'pinjaman.id as pinjaman_id'
                )
                ->orderBy('angsuran.tanggal_bayar', 'desc')
                ->get();

            // Hitung sisa pinjaman per angsuran
            $data = [];
            foreach ($angsuran as $index => $item) {
                // Hitung total angsuran untuk pinjaman ini sampai tanggal ini
                $totalAngsuranSampaiTanggal = DB::table('angsuran')
                    ->where('pinjaman_id', $item->pinjaman_id)
                    ->where('tanggal_bayar', '<=', $item->tanggal_bayar)
                    ->sum('jumlah_bayar');

                $sisaPinjaman = max(0, $item->jumlah_pinjaman - $totalAngsuranSampaiTanggal);

                $data[] = [
                    'no' => $index + 1,
                    'jumlah_bayar' => 'Rp ' . number_format($item->jumlah_bayar, 0, ',', '.'),
                    'sisa_pinjaman' => 'Rp ' . number_format($sisaPinjaman, 0, ',', '.'),
                    'tanggal' => \Carbon\Carbon::parse($item->tanggal_bayar)
                        ->locale('id')
                        ->isoFormat('D MMMM YYYY'),
                    'keterangan' => $item->keterangan ?? '-',
                ];
            }

            // Hitung total bayar
            $totalBayar = DB::table('angsuran')
                ->join('pinjaman', 'angsuran.pinjaman_id', '=', 'pinjaman.id')
                ->where('pinjaman.user_id', $user->id)
                ->whereYear('angsuran.tanggal_bayar', $year)
                ->sum('angsuran.jumlah_bayar');

            return response()->json([
                'success' => true,
                'data' => $data,
                'total_bayar' => 'Rp ' . number_format($totalBayar, 0, ',', '.'),
                'summary' => [
                    'total_items' => count($data),
                    'year' => $year
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('AngsuranController@rekapByAnggota: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error mengambil data angsuran'
            ], 500);
        }
    }

    /**
     * Store new angsuran
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'pinjaman_id'   => 'required|integer|exists:pinjaman,id',
                'jumlah_bayar'  => 'required|numeric|min:0',
                'tanggal_bayar' => 'required|date',
                'keterangan'    => 'nullable|string|max:255',
            ]);

            // Cek apakah pinjaman masih berjalan
            $pinjaman = DB::table('pinjaman')->find($validated['pinjaman_id']);
            if (!$pinjaman || $pinjaman->status !== 'berjalan') {
                return response()->json([
                    'message' => 'Pinjaman tidak ditemukan atau tidak dalam status berjalan'
                ], 400);
            }

            // Hitung total angsuran sebelumnya
            $totalAngsuranSebelumnya = DB::table('angsuran')
                ->where('pinjaman_id', $validated['pinjaman_id'])
                ->sum('jumlah_bayar');

            $totalSetelahAngsuran = $totalAngsuranSebelumnya + $validated['jumlah_bayar'];

            // Update status pinjaman jika sudah lunas
            if ($totalSetelahAngsuran >= $pinjaman->jumlah_pinjaman) {
                DB::table('pinjaman')
                    ->where('id', $validated['pinjaman_id'])
                    ->update(['status' => 'lunas', 'updated_at' => now()]);
            }

            $id = DB::table('angsuran')->insertGetId([
                'pinjaman_id'   => $validated['pinjaman_id'],
                'jumlah_bayar'  => $validated['jumlah_bayar'],
                'tanggal_bayar' => $validated['tanggal_bayar'],
                'keterangan'    => $validated['keterangan'] ?? null,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            return response()->json([
                'message' => 'Angsuran berhasil disimpan',
                'id'      => $id,
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation error',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('AngsuranController@store error: ' . $e->getMessage());

            return response()->json([
                'message' => 'Error saving angsuran',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}