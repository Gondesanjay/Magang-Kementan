<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_cutis', function (Blueprint $table) {
            $table->string('token_verifikasi', 40)->nullable()->unique();
        });

        // Isi token untuk cuti yang sudah disetujui sebelumnya
        DB::table('pengajuan_cutis')->where('status', 'disetujui')->pluck('id')
            ->each(fn($id) => DB::table('pengajuan_cutis')->where('id', $id)
                ->update(['token_verifikasi' => Str::random(40)]));
    }

    public function down(): void
    {
        Schema::table('pengajuan_cutis', function (Blueprint $table) {
            $table->dropUnique(['token_verifikasi']);
            $table->dropColumn('token_verifikasi');
        });
    }
};
