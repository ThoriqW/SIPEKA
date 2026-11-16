@extends('layouts.admin')

{{-- Notifikasi flash mengikuti lebar tabel halaman ini. --}}
@section('container_class', 'max-w-full')

@section('content')
<div class="py-6">
    <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-6">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Pegawai Melewati BUP</h1>
                <p class="text-sm text-gray-500 mt-1">
                    Pegawai dengan penempatan aktif yang tanggal pensiunnya sudah mencapai atau melewati BUP.
                </p>
            </div>
            <a href="{{ route('admin.pegawai.index') }}"
               class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300 text-sm font-medium">
                Kembali
            </a>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="p-4 border-b flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-gray-600">
                    Total: <span class="font-semibold text-gray-900">{{ number_format($daftar->total()) }}</span> pegawai
                </p>
                @if($daftar->total() > 0)
                <p class="text-xs text-gray-500">Diurutkan dari tanggal pensiun paling lama.</p>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-12">No</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">NIP</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jabatan</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jenjang</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Unit Organisasi</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal Pensiun</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Terlewat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($daftar as $row)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm text-gray-500">
                                {{ $daftar->firstItem() + $loop->index }}
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-500 font-mono whitespace-nowrap">{{ $row['nip'] }}</td>
                            <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $row['nama'] }}</td>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ $row['jabatan'] }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $row['jenjang'] ?? '-' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500" title="{{ $row['unor_jalur'] }}">
                                {{ $row['unor_jalur'] }}
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700 whitespace-nowrap">
                                {{ $row['tanggal_pensiun']->format('d/m/Y') }}
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                @if($row['hari_terlewat'] === 0)
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                                    Hari ini
                                </span>
                                @else
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-700">
                                    {{ number_format($row['hari_terlewat'], 0, ',', '.') }} hari
                                </span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="px-6 py-10 text-center text-gray-500">
                                Tidak ada pegawai yang melewati BUP.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($daftar->hasPages())
            <div class="px-4 py-3 border-t">
                {{ $daftar->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
