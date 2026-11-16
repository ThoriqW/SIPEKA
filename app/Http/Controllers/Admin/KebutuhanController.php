<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Unor;
use App\Services\FlattenedTreeService;
use App\Services\ProjectionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class KebutuhanController extends Controller
{
    public function __construct(
        private FlattenedTreeService $flattenedTreeService,
        private ProjectionService $projectionService,
    ) {}

    /**
     * Tampilkan tabel pohon Kebutuhan — dengan proyeksi pensiun & kebutuhan 5 tahun.
     *
     * Hanya root dan anak langsungnya yang dikirim; baris lebih dalam dimuat
     * lewat children() saat node-nya dibuka.
     */
    public function index(Request $request)
    {
        $opdId = $request->filled('unor_id') ? (int) $request->unor_id : null;

        $tree = $this->flattenedTreeService->buildInitialRows(
            unorId: $opdId,
            withProjections: true,
        );

        $tahunLabels = $this->projectionService->getTahunLabels();

        return view('admin.kebutuhan.index', [
            'tree' => $tree,
            'tahunLabels' => $tahunLabels,
            'opdList' => Unor::perangkatDaerah()->pluck('nama_unor', 'id'),
            'childrenRoute' => 'admin.kebutuhan.children',
            'childrenRouteParams' => array_filter(['root_unor_id' => $opdId]),
            'colspan' => 16,
        ]);
    }

    /**
     * Baris anak langsung satu UNOR — dipanggil saat node dibuka di klien.
     *
     * root_unor_id adalah Perangkat Daerah yang sedang menjadi filter halaman;
     * dipakai hanya untuk menghitung level/indentasi baris.
     */
    public function children(Request $request, Unor $unor)
    {
        $rootUnorId = $request->filled('root_unor_id') ? (int) $request->root_unor_id : null;

        $rows = $this->flattenedTreeService->buildChildrenRows(
            unorId: $unor->id,
            withProjections: true,
            pageRootUnorId: $rootUnorId,
        );

        return response()->json([
            'html' => view('admin.kebutuhan._rows', [
                'tree' => $rows,
                'childrenRoute' => 'admin.kebutuhan.children',
                'childrenRouteParams' => array_filter(['root_unor_id' => $rootUnorId]),
            ])->render(),
            'count' => count($rows),
        ]);
    }

    /**
     * Export Kebutuhan ke PDF untuk satu Perangkat Daerah.
     *
     * Memakai seluruh pohon cabang OPD tersebut (buildFlatTree) beserta
     * proyeksi 5 tahun, bukan baris lazy-load halaman. Export seluruh OPD
     * sekaligus sengaja ditolak: 16 kolom × ±2.300 baris terlalu berat
     * untuk dirender sebagai satu PDF.
     */
    public function export(Request $request)
    {
        $opdId = $request->filled('unor_id') ? (int) $request->unor_id : null;
        $opd = $opdId ? Unor::find($opdId) : null;

        if (!$opd) {
            return redirect()->route('admin.kebutuhan.index')->with(
                'error',
                'Pilih Perangkat Daerah terlebih dahulu sebelum mengunduh PDF. Ekspor seluruh OPD sekaligus terlalu besar untuk satu file.'
            );
        }

        $tree = $this->flattenedTreeService->buildFlatTree(
            unorId: $opd->id,
            withProjections: true,
        );

        // F4 (210 × 330 mm) landscape. Diberikan dalam ukuran portrait;
        // dompdf menukar lebar/tinggi karena orientasinya landscape.
        $pdf = Pdf::loadView('admin.kebutuhan.pdf', [
            'tree' => $tree,
            'tahunLabels' => $this->projectionService->getTahunLabels(),
            'opdName' => $opd->nama_unor,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper([0, 0, 595.28, 935.43], 'landscape');

        return $pdf->download('kebutuhan-' . date('Y-m-d') . '.pdf');
    }
}
