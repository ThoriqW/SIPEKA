@extends('layouts.admin')

{{-- Notifikasi flash mengikuti lebar tabel halaman ini. --}}
@section('container_class', 'max-w-full')

@section('content')
<div class="py-6">
    <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">
        <div class="sm:flex sm:items-center sm:justify-between mb-6">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Kebutuhan</h1>
                <p class="text-sm text-gray-500 mt-1">Unit Organisasi & Jabatan</p>
            </div>
            @if(request('unor_id'))
            <a href="{{ route('admin.kebutuhan.export', request()->query()) }}"
               class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 text-sm font-medium">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                Unduh PDF
            </a>
            @else
            <span class="inline-flex items-center gap-2 px-4 py-2 bg-gray-300 text-gray-500 rounded-md text-sm font-medium cursor-not-allowed"
                  title="Pilih Perangkat Daerah terlebih dahulu untuk mengunduh PDF">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                Unduh PDF
            </span>
            @endif
        </div>

        @if($opdList->isNotEmpty())
        <form method="GET" class="mb-4" x-data>
            <div class="flex items-center gap-3">
                <label for="unor_id" class="text-sm font-medium text-gray-700">Perangkat Daerah:</label>
                <select id="unor_id" name="unor_id" x-on:change="$el.form.submit()"
                        class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm w-72">
                    <option value="">-- Semua Perangkat Daerah --</option>
                    @foreach($opdList as $id => $nama)
                    <option value="{{ $id }}" {{ request('unor_id') == $id ? 'selected' : '' }}>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
        </form>
        @endif

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-2 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-10">No</th>
                        <th class="px-2 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                        <th class="px-2 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider w-14">Kelas</th>
                        <th class="px-2 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider w-16">Keb.</th>
                        <th class="px-2 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider w-16">Bezetting</th>
                        <th class="px-2 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider bg-red-50" colspan="5">Proyeksi Pensiun</th>
                        <th class="px-2 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider bg-amber-50" colspan="5">Proyeksi Kebutuhan</th>
                        <th class="px-2 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-48">NIP / Nama</th>
                    </tr>
                    <tr>
                        <th></th><th></th><th></th><th></th><th></th>
                        @foreach($tahunLabels as $n => $tahun)
                        <th class="px-2 py-2 text-center text-xs text-gray-400 bg-red-50">{{ $tahun }}</th>
                        @endforeach
                        @foreach($tahunLabels as $n => $tahun)
                        <th class="px-2 py-2 text-center text-xs text-gray-400 bg-amber-50">{{ $tahun }}</th>
                        @endforeach
                        <th></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200"
                       data-colspan="{{ $colspan }}"
                       x-data="treeData()">
                    @include('admin.kebutuhan._rows', ['tree' => $tree])
                    @if(empty($tree))
                    <tr><td colspan="16" class="px-6 py-10 text-center text-gray-500">Tidak ada data.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@section('scripts')
@include('admin.partials._tree-script')
@endsection
