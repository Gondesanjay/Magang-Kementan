<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('pengajuan_cutis_arsip', 'token_verifikasi')) {
            Schema::table('pengajuan_cutis_arsip', function (Blueprint $table) {
                $table->string('token_verifikasi', 40)->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::table('pengajuan_cutis_arsip', function (Blueprint $table) {
            $table->dropColumn('token_verifikasi');
        });
    }
};
