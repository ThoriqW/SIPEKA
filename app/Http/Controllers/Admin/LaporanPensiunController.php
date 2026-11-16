<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ProjectionService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class LaporanPensiunController extends Controller
{
    private const PER_HALAMAN = 25;

    public function __construct(
        private ProjectionService $projectionService,
    ) {}

    /**
     * Laporan pegawai dengan penempatan aktif yang sudah melewati BUP.
     *
     * Laporan ini hanya untuk membaca — tidak mengubah Bezetting, selisih,
     * maupun penempatan. Deteksi otomatis atas status pensiun belum
     * dimodelkan di sistem, jadi daftar ini menjadi bahan rekonsiliasi.
     */
    public function index(Request $request)
    {
        $daftar = $this->projectionService->pegawaiMelewatiBup();

        $total = $daftar->count();
        $halamanMaks = max(1, (int) ceil($total / self::PER_HALAMAN));
        $halaman = min(max(1, (int) $request->input('page', 1)), $halamanMaks);

        $paginasi = (new LengthAwarePaginator(
            $daftar->forPage($halaman, self::PER_HALAMAN)->values(),
            $total,
            self::PER_HALAMAN,
            $halaman,
        ))->withQueryString();

        return view('admin.laporan.pensiun-terlewat', [
            'daftar' => $paginasi,
        ]);
    }
}
