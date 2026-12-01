<?php

namespace App\Http\Controllers;

use App\Models\KebutuhanPegawai;
use App\Models\Pegawai;
use App\Models\Unor;

class DashboardController extends Controller
{
    public function index()
    {
        $totalPns = Pegawai::where('jenis_kepegawaian', 'PNS')->count();
        $totalPppk = Pegawai::where('jenis_kepegawaian', 'PPPK')->count();
        $totalPegawai = Pegawai::count();

        // Total Perangkat Daerah = UNOR level 1 (anak langsung Pemkot)
        $pemkot = Unor::whereNull('parent_id')->first();
        $totalOpd = $pemkot
            ? Unor::where('parent_id', $pemkot->id)->count()
            : Unor::count();

        // Total kebutuhan seluruh jabatan dari tabel kebutuhan_pegawai
        $totalKebutuhan = KebutuhanPegawai::whereNull('tahun')->sum('jumlah');

        // Pegawai per jenis_jabatan dirinci per jenjang
        $pegawaiPerJenisJenjang = Pegawai::join('jabatan', 'pegawai.jabatan_id', '=', 'jabatan.id')
            ->selectRaw("jabatan.jenis_jabatan, jabatan.jenjang, COUNT(*) as total")
            ->groupBy('jabatan.jenis_jabatan', 'jabatan.jenjang')
            ->orderBy('jabatan.jenis_jabatan')
            ->orderByRaw("CASE jabatan.jenjang
                WHEN 'Pimpinan Tinggi Pratama' THEN 1
                WHEN 'Administrator' THEN 2
                WHEN 'Pengawas' THEN 3
                WHEN 'Ahli Utama' THEN 4
                WHEN 'Ahli Madya' THEN 5
                WHEN 'Ahli Muda' THEN 6
                WHEN 'Ahli Pertama' THEN 7
                WHEN 'Penyelia' THEN 8
                WHEN 'Mahir' THEN 9
                WHEN 'Terampil' THEN 10
                WHEN 'Pemula' THEN 11
                WHEN 'Pelaksana' THEN 12
                ELSE 0 END")
            ->get()
            ->groupBy('jenis_jabatan');

        // Pegawai Fungsional per kategori — memakai relasi jabatan → master_jabatan.
        $counts = [
            'Tenaga Guru'               => 0,
            'Tenaga Kesehatan'           => 0,
            'Non Guru & Non Kesehatan'   => 0,
        ];

        $fungsionalPerKelompok = Pegawai::join('jabatan', 'pegawai.jabatan_id', '=', 'jabatan.id')
            ->leftJoin('master_jabatan', 'jabatan.master_jabatan_id', '=', 'master_jabatan.id')
            ->where('jabatan.jenis_jabatan', 'Fungsional')
            ->selectRaw('master_jabatan.kelompok, COUNT(*) as total')
            ->groupBy('master_jabatan.kelompok')
            ->get();

        foreach ($fungsionalPerKelompok as $row) {
            $label = match ($row->kelompok) {
                'Tenaga Guru'       => 'Tenaga Guru',
                'Tenaga Kesehatan'   => 'Tenaga Kesehatan',
                default             => 'Non Guru & Non Kesehatan',
            };

            $counts[$label] += (int) $row->total;
        }

        return view('dashboard', compact(
            'totalPns', 'totalPppk', 'totalOpd', 'totalPegawai',
            'totalKebutuhan', 'pegawaiPerJenisJenjang',
            'counts'
        ));
    }
}
