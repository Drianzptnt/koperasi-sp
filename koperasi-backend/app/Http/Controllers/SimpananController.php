<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SimpananController extends Controller
{
    /**
     * Get simpanan by user_id dengan filter tahun
     */
    public function getByUser(Request $request, $userId)
    {
        try {
            $year = $request->input('year', date('Y'));

            $simpanan = DB::table('simpanan')
                ->where('user_id', $userId)
                ->whereYear('tanggal_simpan', $year)
                ->orderBy('tanggal_simpan', 'desc')
                ->get()
                ->map(function ($item, $index) {
                    return [
                        'no'      => $index + 1,
                        'jenis'   => ucfirst($item->jenis_simpanan ?? 'Pokok'),
                        'jumlah'  => 'Rp ' . number_format($item->jumlah, 0, ',', '.'),
                        'tanggal' => \Carbon\Carbon::parse($item->tanggal_simpan)
                            ->locale('id')
                            ->isoFormat('D MMMM YYYY'),
                        'jenis_simpanan' => $item->jenis_simpanan,
                        'keterangan' => $item->keterangan ?? '-'
                    ];
                });

            // Hitung total
            $total = DB::table('simpanan')
                ->where('user_id', $userId)
                ->whereYear('tanggal_simpan', $year)
                ->sum('jumlah');

            return response()->json([
                'success' => true,
                'data' => $simpanan,
                'total' => 'Rp ' . number_format($total, 0, ',', '.'),
                'summary' => [
                    'total_items' => count($simpanan),
                    'year' => $year
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('SimpananController@getByUser error: ' . $e->getMessage());

            return response()->json([
                'message' => 'Error fetching simpanan',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Rekap simpanan untuk anggota yang sedang login
     */
    public function rekapByAnggota(Request $request)
    {
        try {
            $user = $request->user();
            $year = $request->input('year', date('Y'));

            $simpanan = DB::table('simpanan')
                ->where('user_id', $user->id)
                ->whereYear('tanggal_simpan', $year)
                ->orderBy('tanggal_simpan', 'desc')
                ->get()
                ->map(function ($item, $index) {
                    return [
                        'no' => $index + 1,
                        'jumlah' => 'Rp ' . number_format($item->jumlah, 0, ',', '.'),
                        'tanggal' => \Carbon\Carbon::parse($item->tanggal_simpan)
                            ->locale('id')
                            ->isoFormat('D MMMM YYYY'),
                        'jenis_simpanan' => $item->jenis_simpanan,
                        'keterangan' => $item->keterangan ?? '-'
                    ];
                });

            // Hitung total
            $total = DB::table('simpanan')
                ->where('user_id', $user->id)
                ->whereYear('tanggal_simpan', $year)
                ->sum('jumlah');

            return response()->json([
                'success' => true,
                'data' => $simpanan,
                'total' => 'Rp ' . number_format($total, 0, ',', '.'),
                'summary' => [
                    'total_items' => count($simpanan),
                    'year' => $year
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('SimpananController@rekapByAnggota: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error mengambil data simpanan'
            ], 500);
        }
    }

    /**
     * Store new simpanan
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'user_id'        => 'required|integer|exists:users,id',
                'jenis_simpanan' => 'required|string|in:pokok,wajib,sukarela',
                'jumlah'         => 'required|numeric|min:0',
                'tanggal_simpan' => 'required|date',
                'keterangan'     => 'nullable|string|max:255',
            ]);

            $id = DB::table('simpanan')->insertGetId([
                'user_id'        => $validated['user_id'],
                'jenis_simpanan' => $validated['jenis_simpanan'],
                'jumlah'         => $validated['jumlah'],
                'tanggal_simpan' => $validated['tanggal_simpan'],
                'keterangan'     => $validated['keterangan'] ?? null,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);

            return response()->json([
                'message' => 'Simpanan berhasil disimpan',
                'id'      => $id,
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation error',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('SimpananController@store error: ' . $e->getMessage());

            return response()->json([
                'message' => 'Error saving simpanan',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}