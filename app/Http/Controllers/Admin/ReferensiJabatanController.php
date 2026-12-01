<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReferensiJabatan;
use App\Enums\JenisJabatan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReferensiJabatanController extends Controller
{
    public function index(Request $request)
    {
        $query = ReferensiJabatan::with('parent')
            ->orderBy('jenis_jabatan')
            ->orderBy('parent_id')
            ->orderBy('nama_jabatan');

        if ($request->filled('search')) {
            $query->where('nama_jabatan', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('jenis_jabatan')) {
            $query->where('jenis_jabatan', $request->jenis_jabatan);
        }

        $masterList = $query->whereNull('parent_id')->get();

        // Ambil semua children
        $parentIds = $masterList->pluck('id');
        $children = ReferensiJabatan::whereIn('parent_id', $parentIds)
            ->orderBy('sub_jabatan')
            ->orderBy('id')
            ->get()
            ->groupBy('parent_id');
        $jenisJabatanList = JenisJabatan::labels();

        return view('admin.referensi-jabatan.index', compact('masterList', 'children', 'jenisJabatanList'));
    }

    public function create()
    {
        // Hanya root-level (parent_id = null) yang bisa jadi induk
        $parentList = ReferensiJabatan::whereNull('parent_id')
            ->where('jenis_jabatan', 'Fungsional')
            ->orderBy('nama_jabatan')
            ->get()
            ->mapWithKeys(fn($m) => [$m->id => $m->nama_jabatan . ' (' . $m->jenis_jabatan . ')']);

        return view('admin.referensi-jabatan.create', [
            'jenisJabatanList' => JenisJabatan::labels(),
            'parentList' => $parentList,
            'kelompokList' => ReferensiJabatan::KELOMPOK_OPTIONS,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->payloadReferensi($request);

        ReferensiJabatan::create($validated);

        return redirect()->route('admin.referensi-jabatan.index')
            ->with('success', 'Referensi jabatan berhasil ditambahkan.');
    }

    public function edit(ReferensiJabatan $referensiJabatan)
    {
        $referensiJabatan->load('parent');

        return view('admin.referensi-jabatan.edit', [
            'referensiJabatan' => $referensiJabatan,
            'jenisJabatanList' => JenisJabatan::labels(),
            'kelompokList' => ReferensiJabatan::KELOMPOK_OPTIONS,
            'dipakaiSotk' => $referensiJabatan->jabatan()->exists(),
            'hasChildren' => $referensiJabatan->children()->exists(),
        ]);
    }

    public function update(Request $request, ReferensiJabatan $referensiJabatan)
    {
        $validated = $this->payloadReferensi($request, $referensiJabatan);

        $referensiJabatan->update($validated);

        return redirect()->route('admin.referensi-jabatan.index')
            ->with('success', 'Referensi jabatan berhasil diperbarui.');
    }

    /**
     * Validasi dan normalisasi payload referensi jabatan.
     *
     * Root diidentifikasi oleh nama + jenis, sedangkan sub jabatan oleh
     * kombinasi induk + nama sub. Nama jabatan child selalu mengikuti nama
     * induknya agar format "Parent - Sub" pada SOTK tetap konsisten.
     */
    private function payloadReferensi(Request $request, ?ReferensiJabatan $existing = null): array
    {
        $validated = $request->validate([
            'nama_jabatan' => ['nullable', 'string', 'max:255'],
            'jenis_jabatan' => ['required', 'in:Struktural,Fungsional,Pelaksana'],
            'parent_id' => ['nullable', 'exists:master_jabatan,id'],
            'sub_jabatan' => ['nullable', 'string', 'max:100'],
            'kelompok' => ['nullable', Rule::in(ReferensiJabatan::KELOMPOK_OPTIONS)],
        ]);

        $jenis = $validated['jenis_jabatan'];
        $nama = trim((string) ($validated['nama_jabatan'] ?? ''));
        $sub = trim((string) ($validated['sub_jabatan'] ?? ''));
        $parentId = !empty($validated['parent_id']) ? (int) $validated['parent_id'] : null;
        $kelompok = $validated['kelompok'] ?? null;

        if ($existing) {
            if ($existing->parent_id !== null) {
                if ($parentId !== null && $parentId !== (int) $existing->parent_id) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'Jabatan induk sub jabatan tidak dapat diubah.',
                    ]);
                }

                $parentId = (int) $existing->parent_id;

                if ($jenis !== $existing->jenis_jabatan) {
                    throw ValidationException::withMessages([
                        'jenis_jabatan' => 'Jenis jabatan sub tidak dapat diubah.',
                    ]);
                }
            } else {
                if ($parentId !== null) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'Jabatan utama tidak dapat dijadikan sub jabatan.',
                    ]);
                }

                $namaLama = trim((string) $existing->nama_jabatan);
                $namaBerubah = $nama !== '' && $nama !== $namaLama;
                $jenisBerubah = $jenis !== $existing->jenis_jabatan;

                // Nama/jenis root yang sudah dipakai tidak boleh berubah:
                // baris SOTK menyimpan nama gabungan dan jenis sendiri,
                // sehingga perubahan master akan membuat data lama tidak
                // konsisten dan tidak dapat diedit dengan benar.
                if ($namaBerubah || $jenisBerubah) {
                    if ($existing->children()->exists()) {
                        $key = $jenisBerubah ? 'jenis_jabatan' : 'nama_jabatan';
                        $pesan = $jenisBerubah
                            ? 'Jenis jabatan tidak dapat diubah karena masih memiliki sub jabatan.'
                            : 'Nama jabatan tidak dapat diubah karena masih memiliki sub jabatan.';

                        throw ValidationException::withMessages([$key => $pesan]);
                    }

                    if ($existing->jabatan()->exists()) {
                        $key = $jenisBerubah ? 'jenis_jabatan' : 'nama_jabatan';
                        $pesan = $jenisBerubah
                            ? 'Jenis jabatan tidak dapat diubah karena sudah dipakai pada SOTK.'
                            : 'Nama jabatan tidak dapat diubah karena sudah dipakai pada SOTK.';

                        throw ValidationException::withMessages([$key => $pesan]);
                    }
                }
            }
        }

        if ($jenis !== 'Fungsional') {
            if ($parentId !== null) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Sub jabatan hanya tersedia untuk jabatan Fungsional.',
                ]);
            }

            if ($nama === '') {
                throw ValidationException::withMessages([
                    'nama_jabatan' => 'Nama jabatan wajib diisi.',
                ]);
            }

            $this->pastikanNamaRootUnik($nama, $jenis, $existing);

            return [
                'nama_jabatan' => $nama,
                'jenis_jabatan' => $jenis,
                'parent_id' => null,
                'sub_jabatan' => null,
                'kelompok' => null,
            ];
        }

        if ($parentId !== null) {
            $parent = ReferensiJabatan::find($parentId);

            if (!$parent || $parent->parent_id !== null || $parent->jenis_jabatan !== 'Fungsional') {
                throw ValidationException::withMessages([
                    'parent_id' => 'Jabatan induk harus berupa jabatan Fungsional utama.',
                ]);
            }

            if ($existing && $existing->children()->exists()) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Jabatan ini masih memiliki sub jabatan sehingga tidak dapat dijadikan sub.',
                ]);
            }

            // Pada edit, input sub dapat tidak terkirim karena dinonaktifkan
            // saat sub sudah dipakai SOTK. Gunakan nilai lama hanya untuk
            // child yang memang dipakai SOTK; child lain wajib mengisi sub.
            if (
                $sub === ''
                && $existing
                && $existing->parent_id !== null
                && $existing->jabatan()->exists()
            ) {
                $sub = trim((string) $existing->sub_jabatan);
            }

            if ($sub === '') {
                throw ValidationException::withMessages([
                    'sub_jabatan' => 'Nama sub jabatan wajib diisi.',
                ]);
            }

            if (
                $existing
                && $existing->parent_id !== null
                && $existing->jabatan()->exists()
                && $sub !== trim((string) $existing->sub_jabatan)
            ) {
                throw ValidationException::withMessages([
                    'sub_jabatan' => 'Sub jabatan sudah dipakai pada SOTK sehingga namanya tidak dapat diubah.',
                ]);
            }

            $duplicate = ReferensiJabatan::query()
                ->where('parent_id', $parent->id)
                ->whereRaw('LOWER(TRIM(sub_jabatan)) = ?', [mb_strtolower($sub)])
                ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'sub_jabatan' => 'Sub jabatan "' . $sub . '" sudah ada pada jabatan induk ini.',
                ]);
            }

            // Sub jabatan baru mewarisi kelompok induk bila pengguna tidak
            // memilih kelompok sendiri.
            if (!$existing && ($kelompok === null || $kelompok === '')) {
                $kelompok = $parent->kelompok;
            }

            return [
                'nama_jabatan' => $parent->nama_jabatan,
                'jenis_jabatan' => 'Fungsional',
                'parent_id' => $parent->id,
                'sub_jabatan' => $sub,
                'kelompok' => $kelompok ?: null,
            ];
        }

        if ($nama === '') {
            throw ValidationException::withMessages([
                'nama_jabatan' => 'Nama jabatan wajib diisi.',
            ]);
        }

        $this->pastikanNamaRootUnik($nama, $jenis, $existing);

        return [
            'nama_jabatan' => $nama,
            'jenis_jabatan' => $jenis,
            'parent_id' => null,
            'sub_jabatan' => null,
            'kelompok' => $kelompok ?: null,
        ];
    }

    /**
     * Pastikan nama root unik per jenis jabatan (case-insensitive).
     */
    private function pastikanNamaRootUnik(string $nama, string $jenis, ?ReferensiJabatan $existing): void
    {
        $duplicate = ReferensiJabatan::query()
            ->whereNull('parent_id')
            ->whereRaw('LOWER(TRIM(nama_jabatan)) = ?', [mb_strtolower($nama)])
            ->where('jenis_jabatan', $jenis)
            ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'nama_jabatan' => 'Referensi jabatan "' . $nama . '" sudah ada untuk jenis yang sama.',
            ]);
        }
    }

    public function destroy(ReferensiJabatan $referensiJabatan)
    {
        if ($referensiJabatan->children()->exists()) {
            return back()->with('error', 'Referensi jabatan tidak dapat dihapus karena masih memiliki sub jabatan.');
        }

        if ($referensiJabatan->jabatan()->exists()) {
            return back()->with('error', 'Referensi jabatan tidak dapat dihapus karena masih digunakan oleh jabatan pada SOTK.');
        }

        $referensiJabatan->delete();

        return redirect()->route('admin.referensi-jabatan.index')
            ->with('success', 'Referensi jabatan berhasil dihapus.');
    }
}
