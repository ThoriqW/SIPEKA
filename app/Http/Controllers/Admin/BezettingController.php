<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Unor;
use App\Services\FlattenedTreeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class BezettingController extends Controller
{
    public function __construct(
        private FlattenedTreeService $flattenedTreeService,
    ) {}

    /**
     * Tampilkan tabel pohon Bezetting — tanpa proyeksi, data saat ini.
     *
     * Hanya root dan anak langsungnya yang dikirim; baris lebih dalam dimuat
     * lewat children() saat node-nya dibuka.
     */
    public function index(Request $request)
    {
        $opdId = $request->filled('unor_id') ? (int) $request->unor_id : null;
        $tree = $this->flattenedTreeService->buildInitialRows(
            unorId: $opdId,
            withProjections: false,
        );
        $opdList = Unor::perangkatDaerah()->pluck('nama_unor', 'id');

        return view('admin.bezetting.index', [
            'tree' => $tree,
            'opdList' => $opdList,
            'childrenRoute' => 'admin.bezetting.children',
            'childrenRouteParams' => array_filter(['root_unor_id' => $opdId]),
            'colspan' => 7,
        ]);
    }

    /**
     * Baris anak langsung satu UNOR — dipanggil saat node dibuka di klien.
     *
     * root_unor_id adalah OPD yang sedang menjadi filter halaman; dipakai
     * hanya untuk menghitung level/indentasi baris.
     */
    public function children(Request $request, Unor $unor)
    {
        $rootUnorId = $request->filled('root_unor_id') ? (int) $request->root_unor_id : null;

        $rows = $this->flattenedTreeService->buildChildrenRows(
            unorId: $unor->id,
            withProjections: false,
            pageRootUnorId: $rootUnorId,
        );

        return response()->json([
            'html' => view('admin.bezetting._rows', [
                'tree' => $rows,
                'childrenRoute' => 'admin.bezetting.children',
                'childrenRouteParams' => array_filter(['root_unor_id' => $rootUnorId]),
            ])->render(),
            'count' => count($rows),
        ]);
    }

    /**
     * Export Bezetting ke PDF untuk satu Perangkat Daerah.
     *
     * Memakai seluruh pohon cabang OPD tersebut (buildFlatTree), bukan baris
     * lazy-load halaman. Export seluruh OPD sekaligus sengaja ditolak:
     * dengan data saat ini hasilnya ±2.300 baris, dan dompdf membutuhkan
     * ±1,9 GB memori serta sekitar 4 menit untuk merendernya.
     */
    public function export(Request $request)
    {
        $opdId = $request->filled('unor_id') ? (int) $request->unor_id : null;
        $opd = $opdId ? Unor::find($opdId) : null;

        if (!$opd) {
            return redirect()->route('admin.bezetting.index')->with(
                'error',
                'Pilih Perangkat Daerah terlebih dahulu sebelum mengunduh PDF. Ekspor seluruh OPD sekaligus terlalu besar untuk satu file.'
            );
        }

        $tree = $this->flattenedTreeService->buildFlatTree(
            unorId: $opd->id,
            withProjections: false,
        );

        // F4 (210 × 330 mm) landscape. Diberikan dalam ukuran portrait;
        // dompdf menukar lebar/tinggi karena orientasinya landscape.
        $pdf = Pdf::loadView('admin.bezetting.pdf', [
            'tree' => $tree,
            'opdName' => $opd->nama_unor,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper([0, 0, 595.28, 935.43], 'landscape');

        return $pdf->download('bezetting-' . date('Y-m-d') . '.pdf');
    }
}
