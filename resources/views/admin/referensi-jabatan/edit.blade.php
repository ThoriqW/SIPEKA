@extends('layouts.admin')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-gray-900">Edit Referensi Jabatan</h1>
            <p class="text-sm text-gray-500 mt-1"><a href="{{ route('admin.referensi-jabatan.index') }}" class="hover:text-gray-700">Referensi Jabatan</a> / Edit</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6"
             x-data="{ jenis: $el.dataset.jenis }" data-jenis="{{ old('jenis_jabatan', $referensiJabatan->jenis_jabatan) }}">
            <form action="{{ route('admin.referensi-jabatan.update', $referensiJabatan) }}" method="POST">
                @csrf @method('PUT')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Jabatan <span class="text-red-500">*</span></label>
                        <input type="text" name="nama_jabatan" value="{{ old('nama_jabatan', $referensiJabatan->nama_jabatan) }}" required
                               class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('nama_jabatan') border-red-500 @enderror">
                        @error('nama_jabatan')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Jabatan <span class="text-red-500">*</span></label>
                        <select name="jenis_jabatan" x-model="jenis" required
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('jenis_jabatan') border-red-500 @enderror">
                            <option value="">-- Pilih --</option>
                            @foreach($jenisJabatanList as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('jenis_jabatan')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div x-show="jenis === 'Fungsional'" x-cloak>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Sub Jabatan</label>
                        <select name="parent_id"
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('parent_id') border-red-500 @enderror">
                            <option value="">-- Tidak Ada (Jabatan Utama) --</option>
                            @foreach($parentList as $id => $nama)
                                <option value="{{ $id }}" {{ old('parent_id', $referensiJabatan->parent_id) == $id ? 'selected' : '' }}>{{ $nama }}</option>
                            @endforeach
                        </select>
                        @error('parent_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div x-show="jenis === 'Fungsional'" x-cloak>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Kelompok</label>
                        <select name="kelompok"
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('kelompok') border-red-500 @enderror">
                            <option value="">-- Tidak Ada --</option>
                            @foreach($kelompokList as $kelompok)
                                <option value="{{ $kelompok }}" {{ old('kelompok', $referensiJabatan->kelompok) == $kelompok ? 'selected' : '' }}>{{ $kelompok }}</option>
                            @endforeach
                        </select>
                        @error('kelompok')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="flex gap-3 mt-6">
                    <a href="{{ route('admin.referensi-jabatan.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300 text-sm">Kembali</a>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 text-sm">Perbarui</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
