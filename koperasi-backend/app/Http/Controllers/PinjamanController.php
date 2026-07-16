<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PinjamanController extends Controller
{
    /**
     * Get pinjaman by user_id dengan filter tahun
     */
    public function getByUser(Request $request, $userId)
    {
        try {
            $year = $request->input('year', date('Y'));

            $pinjaman = DB::table('pinjaman')
                ->where('user_id', $userId)
                ->whereYear('tanggal_pinjam', $year)
                ->orderBy('tanggal_pinjam', 'desc')
                ->get()
                ->map(function ($item, $index) {
                    return [
                        'no'      => $index + 1,
                        'jumlah'  => 'Rp ' . number_format($item->jumlah_pinjaman, 0, ',', '.'),
                        'tanggal' => \Carbon\Carbon::parse($item->tanggal_pinjam)
                            ->locale('id')
                            ->isoFormat('D MMMM YYYY'),
                        'status'  => $item->status,
                        'tenor'   => $item->tenor ?? 0,
                        'bunga'   => $item->bunga ?? 0,
                    ];
                });

            // Hitung statistik
            $total = DB::table('pinjaman')
                ->where('user_id', $userId)
                ->whereYear('tanggal_pinjam', $year)
                ->sum('jumlah_pinjaman');

            $totalDisetujui = DB::table('pinjaman')
                ->where('user_id', $userId)
                ->where('status', 'disetujui')
                ->whereYear('tanggal_pinjam', $year)
                ->sum('jumlah_pinjaman');

            return response()->json([
                'success' => true,
                'data' => $pinjaman,
                'total_disetujui' => 'Rp ' . number_format($totalDisetujui, 0, ',', '.'),
                'summary' => [
                    'total_items' => count($pinjaman),
                    'year' => $year,
                    'total' => 'Rp ' . number_format($total, 0, ',', '.'),
                    'menunggu' => collect($pinjaman)->where('status', 'menunggu_konfirmasi')->count(),
                    'disetujui' => collect($pinjaman)->where('status', 'disetujui')->count(),
                    'berjalan' => collect($pinjaman)->where('status', 'berjalan')->count(),
                    'lunas' => collect($pinjaman)->where('status', 'lunas')->count(),
                    'ditolak' => collect($pinjaman)->where('status', 'ditolak')->count(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('PinjamanController@getByUser error: ' . $e->getMessage());

            return response()->json([
                'message' => 'Error fetching pinjaman',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Rekap pinjaman untuk anggota yang sedang login
     */
    public function rekapByAnggota(Request $request)
    {
        try {
            $user = $request->user();
            $year = $request->input('year', date('Y'));

            $pinjaman = DB::table('pinjaman')
                ->where('user_id', $user->id)
                ->whereYear('tanggal_pinjam', $year)
                ->orderBy('tanggal_pinjam', 'desc')
                ->get()
                ->map(function ($item, $index) {
                    return [
                        'no' => $index + 1,
                        'jumlah' => 'Rp ' . number_format($item->jumlah_pinjaman, 0, ',', '.'),
                        'tanggal' => \Carbon\Carbon::parse($item->tanggal_pinjam)
                            ->locale('id')
                            ->isoFormat('D MMMM YYYY'),
                        'status' => $item->status,
                        'tenor' => $item->tenor ?? 0,
                        'bunga' => $item->bunga ?? 0,
                    ];
                });

            // Hitung statistik
            $total = DB::table('pinjaman')
                ->where('user_id', $user->id)
                ->whereYear('tanggal_pinjam', $year)
                ->sum('jumlah_pinjaman');

            $totalDisetujui = DB::table('pinjaman')
                ->where('user_id', $user->id)
                ->where('status', 'disetujui')
                ->whereYear('tanggal_pinjam', $year)
                ->sum('jumlah_pinjaman');

            return response()->json([
                'success' => true,
                'data' => $pinjaman,
                'total_disetujui' => 'Rp ' . number_format($totalDisetujui, 0, ',', '.'),
                'summary' => [
                    'total_items' => count($pinjaman),
                    'year' => $year,
                    'total' => 'Rp ' . number_format($total, 0, ',', '.'),
                    'menunggu' => collect($pinjaman)->where('status', 'menunggu_konfirmasi')->count(),
                    'disetujui' => collect($pinjaman)->where('status', 'disetujui')->count(),
                    'berjalan' => collect($pinjaman)->where('status', 'berjalan')->count(),
                    'lunas' => collect($pinjaman)->where('status', 'lunas')->count(),
                    'ditolak' => collect($pinjaman)->where('status', 'ditolak')->count(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('PinjamanController@rekapByAnggota: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error mengambil data pinjaman'
            ], 500);
        }
    }

    /**
     * Store new pinjaman
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'user_id'         => 'required|integer|exists:users,id',
                'jumlah_pinjaman' => 'required|numeric|min:0',
                'tanggal_pinjam'  => 'required|date',
                'tenor'           => 'required|integer|min:1',
                'bunga'           => 'required|numeric|min:0',
                'tujuan_pinjaman' => 'nullable|string|max:255',
                'status'          => 'required|string|in:menunggu_konfirmasi,disetujui,ditolak,berjalan,lunas',
            ]);

            $id = DB::table('pinjaman')->insertGetId([
                'user_id'         => $validated['user_id'],
                'jumlah_pinjaman' => $validated['jumlah_pinjaman'],
                'tanggal_pinjam'  => $validated['tanggal_pinjam'],
                'tenor'           => $validated['tenor'],
                'bunga'           => $validated['bunga'],
                'tujuan_pinjaman' => $validated['tujuan_pinjaman'] ?? null,
                'status'          => $validated['status'],
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            return response()->json([
                'message' => 'Pinjaman berhasil disimpan',
                'id'      => $id,
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation error',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('PinjamanController@store error: ' . $e->getMessage());

            return response()->json([
                'message' => 'Error saving pinjaman',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}