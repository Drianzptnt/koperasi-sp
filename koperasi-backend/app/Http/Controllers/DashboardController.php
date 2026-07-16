<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Simpanan;
use App\Models\Pinjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * ========================================
     * DASHBOARD SUPERVISOR - STATISTICS
     * Route: GET /api/supervisor/stats
     * ========================================
     */
    public function getStats(Request $request)
    {
        try {
            $now = Carbon::now();
            $user = $request->user();

            // Log user info (optional, untuk debugging)
            Log::info('Dashboard accessed by', [
                'id' => $user->id ?? null,
                'name' => $user->nama ?? null,
                'role' => $user->role ?? null,
                'status' => $user->status ?? null
            ]);

            // ========== SIMPANAN ==========
            $simpananBulanIni = Simpanan::whereMonth('created_at', $now->month)
                ->whereYear('created_at', $now->year)
                ->sum('jumlah');

            $simpananTahunIni = Simpanan::whereYear('created_at', $now->year)
                ->sum('jumlah');

            $simpananTotal = Simpanan::sum('jumlah');

            // ========== PINJAMAN ==========
            $pinjamanBulanIni = Pinjaman::where('status', 'disetujui')
                ->whereMonth('tgl_disetujui', $now->month)
                ->whereYear('tgl_disetujui', $now->year)
                ->sum('jumlah_pinjaman');

            $pinjamanTahunIni = Pinjaman::where('status', 'disetujui')
                ->whereYear('tgl_disetujui', $now->year)
                ->sum('jumlah_pinjaman');

            $pinjamanTotal = Pinjaman::where('status', 'disetujui')
                ->sum('jumlah_pinjaman');

            // ========== ANGGOTA ==========
            $anggotaAktif = User::where('role', 'anggota')
                ->where('status', 'active') // FIX: 'active' bukan 'aktif'
                ->count();

            $anggotaTidakAktif = User::where('role', 'anggota')
                ->where('status', '!=', 'active')
                ->count();

            $anggotaTotal = User::where('role', 'anggota')->count();

            return response()->json([
                'simpanan' => [
                    'bulan_ini' => (float) $simpananBulanIni,
                    'tahun_ini' => (float) $simpananTahunIni,
                    'keseluruhan' => (float) $simpananTotal,
                ],
                'pinjaman' => [
                    'bulan_ini' => (float) $pinjamanBulanIni,
                    'tahun_ini' => (float) $pinjamanTahunIni,
                    'keseluruhan' => (float) $pinjamanTotal,
                ],
                'anggota' => [
                    'aktif' => $anggotaAktif,
                    'tidak_aktif' => $anggotaTidakAktif,
                    'total' => $anggotaTotal,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Error pada getStats', [
                'error_message' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data statistik.',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * ========================================
     * DASHBOARD SUPERVISOR - LOAN CHART
     * Route: GET /api/supervisor/loan-chart
     * ========================================
     */
    public function getLoanChart(Request $request)
    {
        try {
            $year = $request->input('year', date('Y'));

            $loans = Pinjaman::select(
                    DB::raw('MONTH(tgl_disetujui) as month'),
                    DB::raw('SUM(jumlah_pinjaman) as total')
                )
                ->whereYear('tgl_disetujui', $year)
                ->where('status', 'disetujui')
                ->groupBy('month')
                ->orderBy('month')
                ->pluck('total', 'month');

            // Format data untuk 12 bulan (fill missing months dengan 0)
            $chartData = [];
            for ($i = 1; $i <= 12; $i++) {
                $chartData[] = (float) ($loans->get($i, 0));
            }

            return response()->json([
                'year' => (int) $year,
                'data' => $chartData,
            ]);

        } catch (\Exception $e) {
            Log::error('Error pada getLoanChart', [
                'error_message' => $e->getMessage(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data chart.',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * ========================================
     * DASHBOARD PENANGGUNG JAWAB - STATISTICS
     * Route: GET /api/pj/stats
     * ========================================
     */
    public function pjStats(Request $request)
    {
        // Penanggung Jawab menggunakan query yang sama dengan Supervisor
        return $this->getStats($request);
    }

    /**
     * ========================================
     * DASHBOARD PENANGGUNG JAWAB - LOAN CHART
     * Route: GET /api/pj/loan-chart
     * ========================================
     */
    public function pjLoanChart(Request $request)
    {
        // Penanggung Jawab menggunakan query yang sama dengan Supervisor
        return $this->getLoanChart($request);
    }
}
