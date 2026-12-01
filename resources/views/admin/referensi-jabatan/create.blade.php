@extends('layouts.admin')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-gray-900">Tambah Referensi Jabatan</h1>
            <p class="text-sm text-gray-500 mt-1"><a href="{{ route('admin.referensi-jabatan.index') }}" class="hover:text-gray-700">Referensi Jabatan</a> / Tambah</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6"
             x-data="{ jenis: $el.dataset.jenis, parentId: $el.dataset.jenis === 'Fungsional' ? $el.dataset.parentId : '' }"
             data-jenis="{{ old('jenis_jabatan', '') }}"
             data-parent-id="{{ old('parent_id') }}">
            <form action="{{ route('admin.referensi-jabatan.store') }}" method="POST">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- Nama jabatan utama — hanya untuk root --}}
                    <div x-show="!parentId" x-cloak>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Jabatan <span class="text-red-500">*</span></label>
                        <input type="text" name="nama_jabatan" value="{{ old('nama_jabatan') }}"
                               x-bind:required="!parentId"
                               x-bind:disabled="!!parentId"
                               class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('nama_jabatan') border-red-500 @enderror">
                        @error('nama_jabatan')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    {{-- Jenis Jabatan --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Jabatan <span class="text-red-500">*</span></label>
                        <select name="jenis_jabatan" x-model="jenis" x-on:change="if ($el.value !== 'Fungsional') parentId = ''" required
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('jenis_jabatan') border-red-500 @enderror">
                            <option value="">-- Pilih --</option>
                            @foreach($jenisJabatanList as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('jenis_jabatan')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    {{-- Jabatan Induk — hanya Fungsional --}}
                    <div x-show="jenis === 'Fungsional'" x-cloak>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Jabatan Induk</label>
                        <select name="parent_id" x-model="parentId"
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('parent_id') border-red-500 @enderror">
                            <option value="">-- Tidak Ada (Jabatan Utama) --</option>
                            @foreach($parentList as $id => $nama)
                                <option value="{{ $id }}">{{ $nama }}</option>
                            @endforeach
                        </select>
                        @error('parent_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    {{-- Nama Sub Jabatan — hanya jika induk dipilih --}}
                    <div x-show="jenis === 'Fungsional' && parentId" x-cloak>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Sub Jabatan <span class="text-red-500">*</span></label>
                        <input type="text" name="sub_jabatan" value="{{ old('sub_jabatan') }}"
                               x-bind:required="!!parentId"
                               class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('sub_jabatan') border-red-500 @enderror">
                        @error('sub_jabatan')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        <p class="mt-1 text-xs text-gray-500">Nama jabatan induk otomatis dipakai sebagai nama jabatan.</p>
                    </div>

                    {{-- Kelompok --}}
                    <div x-show="jenis === 'Fungsional'" x-cloak>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Kelompok</label>
                        <select name="kelompok"
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('kelompok') border-red-500 @enderror">
                            <option value="">-- Tidak Ada --</option>
                            @foreach($kelompokList as $kelompok)
                                <option value="{{ $kelompok }}" {{ old('kelompok') == $kelompok ? 'selected' : '' }}>{{ $kelompok }}</option>
                            @endforeach
                        </select>
                        @error('kelompok')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="flex gap-3 mt-6">
                    <a href="{{ route('admin.referensi-jabatan.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300 text-sm">Kembali</a>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 text-sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
