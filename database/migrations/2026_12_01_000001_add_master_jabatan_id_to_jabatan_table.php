<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jabatan', function (Blueprint $table) {
            $table->foreignId('master_jabatan_id')
                ->nullable()
                ->after('jenis_jabatan')
                ->constrained('master_jabatan')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('jabatan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('master_jabatan_id');
        });
    }
};
