<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_jabatan', function (Blueprint $table) {
            // Sub jabatan diidentifikasi oleh parent + nama sub, bukan oleh
            // nama_jabatan yang memang sama dengan root.
            $table->unique(['parent_id', 'sub_jabatan'], 'master_jabatan_parent_sub_unique');
        });
    }

    public function down(): void
    {
        Schema::table('master_jabatan', function (Blueprint $table) {
            $table->dropUnique('master_jabatan_parent_sub_unique');
        });
    }
};
