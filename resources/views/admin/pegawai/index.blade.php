@extends('layouts.admin')

{{-- Notifikasi flash mengikuti lebar tabel halaman ini. --}}
@section('container_class', 'max-w-full')

@section('content')
<div class="py-6">
    <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Daftar Pegawai</h1>
                <p class="text-sm text-gray-500 mt-1">Kelola Data Pegawai ASN</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('admin.laporan.pensiun-terlewat') }}"
                   class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-md hover:bg-gray-50 text-sm font-medium">
                    Pegawai Melewati BUP
                </a>
                <a href="{{ route('admin.pegawai.create') }}" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 text-sm font-medium">+ Tambah Pegawai</a>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="p-4 border-b">
                <form method="GET" class="flex flex-wrap gap-4">
                    <input type="text" name="search" placeholder="Cari Nama atau NIP" value="{{ request('search') }}" class="flex-1 min-w-[200px] rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    @if($opdList->isNotEmpty())
                    <select name="unor_id" class="w-72 rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">-- Semua Perangkat Daerah --</option>
                        @foreach($opdList as $id => $nama)<option value="{{ $id }}" {{ request('unor_id') == $id ? 'selected' : '' }}>{{ $nama }}</option>@endforeach
                    </select>
                    @endif
                    <button type="submit" class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700 text-sm">Cari</button>
                    @if(request('search') || request('unor_id'))<a href="{{ route('admin.pegawai.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300 text-sm">Reset</a>@endif
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">No</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">NIP</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Perangkat Daerah</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jabatan</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Unit Organisasi</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jenjang</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($pegawaiList as $key => $p)
                        @php
                            $unorPegawai = $p->penempatanAktif->unor ?? null;

                            // OPD = anak langsung Pemerintah Kota. Dihitung dari
                            // penempatan, bukan dari jabatan, sehingga berlaku sama
                            // untuk semua jabatan — termasuk pimpinan OPD.
                            $opdPegawai = $unorPegawai;
                            $kedalaman = 0;
                            while ($opdPegawai && $pemkot
                                && (int) $opdPegawai->parent_id !== (int) $pemkot->id
                                && $kedalaman < 100) {
                                $opdPegawai = $allUnor->get($opdPegawai->parent_id);
                                $kedalaman++;
                            }
                            if (!$pemkot || $kedalaman >= 100) {
                                $opdPegawai = null;
                            }

                            // Jalur relatif terhadap OPD supaya unit bernama sama di
                            // cabang berbeda (mis. dua "Sekretariat") tetap berbeda.
                            $jalurUnit = null;
                            $jalurPenuh = null;
                            if ($unorPegawai) {
                                $jalurUnit = $opdPegawai
                                    ? $unorPegawai->pathLabel($allUnor, (int) $opdPegawai->id)
                                    : $unorPegawai->nama_unor;
                                $jalurPenuh = $unorPegawai->pathLabel($allUnor);
                            }
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm text-gray-500">{{ $pegawaiList->firstItem() + $key }}</td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ $p->nip }}</td>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">
                                {{ $p->namaLengkap() }}
                                @php
                                    $today = now()->toDateString();
                                    $aktifTugas = $p->tugasTambahan->filter(function($tt) use ($today) {
                                        return $tt->is_active && ($tt->tanggal_selesai === null || $tt->tanggal_selesai->format('Y-m-d') >= $today);
                                    });
                                @endphp
                                @foreach($aktifTugas as $tt)
                                <span class="inline-block ml-1 px-1 py-0 text-[10px] leading-tight rounded-full bg-purple-100 text-purple-700 font-normal">
                                    {{ $tt->tugasTambahan->nama_tugas ?? '' }}
                                </span>
                                @endforeach
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ $opdPegawai->nama_unor ?? '-' }}</td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ $p->jabatan?->namaTampil() ?? '-' }}</td>
                            <td class="px-6 py-4 text-sm text-gray-500" @if($jalurPenuh) title="{{ $jalurPenuh }}" @endif>
                                {{ $jalurUnit ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ $p->jabatan->jenjang ?? '-' }}</td>
                            <td class="px-6 py-4 text-sm text-center"><span class="px-2 py-1 text-xs rounded-full {{ $p->jenis_kepegawaian === 'PNS' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800' }}">{{ $p->jenis_kepegawaian }}</span></td>
                            <td class="px-6 py-4 text-sm text-center">
                                <a href="{{ route('admin.pegawai.edit', $p) }}" class="text-yellow-600 hover:text-yellow-900 mr-2">Edit</a>
                                <form action="{{ route('admin.pegawai.destroy', $p) }}" method="POST" class="inline" onsubmit="return confirm('Hapus pegawai ini?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 hover:text-red-900">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="px-6 py-10 text-center text-gray-500">Tidak ada data pegawai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($pegawaiList->hasPages())<div class="px-6 py-4 border-t">{{ $pegawaiList->links() }}</div>@endif
        </div>
    </div>
</div>
@endsection
