<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class VerifikasiCutiController extends Controller
{
    public function show(string $token, ?string $pejabat = null)
    {
        [$level, $jabatan] = $pejabat === 'kasubag'
            ? [3, 'Kepala Subbagian Tata Usaha']
            : [4, 'Kepala Biro Perencanaan'];

        $data = null;

        // Cari di tabel utama dulu, lalu di arsip
        foreach (['', '_arsip'] as $akhiran) {
            $cuti = DB::table("pengajuan_cutis{$akhiran}")
                ->where('token_verifikasi', $token)
                ->where('status', 'disetujui')
                ->first();

            if (!$cuti) {
                continue;
            }

            $log = DB::table("approval_logs{$akhiran}")
                ->where('pengajuan_id', $cuti->id)
                ->where('level_approval', $level)
                ->where('keputusan', 'setuju')
                ->orderByDesc('tanggal_keputusan')
                ->first();

            $pegawai = DB::table('pegawais')->where('id', $cuti->pegawai_id)->first();

            if ($log && $pegawai) {
                $data = [
                    'pejabat' => $jabatan,
                    'nama' => $pegawai->nama,
                    'nip' => $pegawai->nip ?? '-',
                    'tanggal' => Carbon::parse($log->tanggal_keputusan)
                        ->timezone('Asia/Jakarta')
                        ->locale('id')
                        ->translatedFormat('d F Y, H:i') . ' WIB',
                ];
            }

            break;
        }

        return Inertia::render('Public/VerifikasiCuti', ['data' => $data]);
    }
}
