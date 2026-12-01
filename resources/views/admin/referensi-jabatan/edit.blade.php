@extends('layouts.admin')

@section('content')
@php $isSubJabatan = $referensiJabatan->parent_id !== null; @endphp
<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-gray-900">Edit Referensi Jabatan</h1>
            <p class="text-sm text-gray-500 mt-1"><a href="{{ route('admin.referensi-jabatan.index') }}" class="hover:text-gray-700">Referensi Jabatan</a> / Edit</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6"
             x-data="{ jenis: $el.dataset.jenis }"
             data-jenis="{{ old('jenis_jabatan', $referensiJabatan->jenis_jabatan) }}">
            <form action="{{ route('admin.referensi-jabatan.update', $referensiJabatan) }}" method="POST">
                @csrf @method('PUT')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @if($isSubJabatan)
                        {{-- Sub jabatan: induk terkunci --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Jabatan Induk</label>
                            <input type="text" value="{{ $referensiJabatan->parent?->nama_jabatan ?? '-' }}" disabled
                                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:bg-gray-100 disabled:text-gray-600 disabled:cursor-not-allowed">
                            <input type="hidden" name="jenis_jabatan" value="Fungsional">
                            @error('parent_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            @error('jenis_jabatan')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Sub Jabatan <span class="text-red-500">*</span></label>
                            <input type="text" name="sub_jabatan"
                                   value="{{ old('sub_jabatan', $referensiJabatan->sub_jabatan) }}"
                                   @if($dipakaiSotk) disabled @else required @endif
                                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:bg-gray-100 @error('sub_jabatan') border-red-500 @enderror">
                            @error('sub_jabatan')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @else
                        @php $rootTerkunci = $hasChildren || $dipakaiSotk; @endphp
                        {{-- Jabatan utama --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Jabatan <span class="text-red-500">*</span></label>
                            @if($rootTerkunci)
                                <input type="text" value="{{ $referensiJabatan->nama_jabatan }}" disabled
                                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:bg-gray-100 disabled:text-gray-600 disabled:cursor-not-allowed">
                                <input type="hidden" name="nama_jabatan" value="{{ $referensiJabatan->nama_jabatan }}">
                            @else
                                <input type="text" name="nama_jabatan" value="{{ old('nama_jabatan', $referensiJabatan->nama_jabatan) }}" required
                                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('nama_jabatan') border-red-500 @enderror">
                            @endif
                            @error('nama_jabatan')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Jabatan <span class="text-red-500">*</span></label>
                            @if($rootTerkunci)
                                <input type="text" value="{{ $referensiJabatan->jenis_jabatan }}" disabled
                                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:bg-gray-100 disabled:text-gray-600 disabled:cursor-not-allowed">
                                <input type="hidden" name="jenis_jabatan" value="{{ $referensiJabatan->jenis_jabatan }}">
                            @else
                                <select name="jenis_jabatan" x-model="jenis" required
                                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 @error('jenis_jabatan') border-red-500 @enderror">
                                    <option value="">-- Pilih --</option>
                                    @foreach($jenisJabatanList as $val => $label)
                                        <option value="{{ $val }}" {{ old('jenis_jabatan', $referensiJabatan->jenis_jabatan) == $val ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            @endif
                            @error('jenis_jabatan')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endif

                    {{-- Kelompok --}}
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
