<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class NomorDokumenService
{
    public function next(string $jenis, ?int $tahun = null): int
    {
        $tahun ??= (int) now()->format('Y');
        DB::table('nomor_dokumen')->insertOrIgnore([
            'jenis' => $jenis,
            'tahun' => $tahun,
            'urutan' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = DB::table('nomor_dokumen')
            ->where('jenis', $jenis)
            ->where('tahun', $tahun)
            ->lockForUpdate()
            ->first();
        $next = (int) $sequence->urutan + 1;

        DB::table('nomor_dokumen')
            ->where('jenis', $jenis)
            ->where('tahun', $tahun)
            ->update(['urutan' => $next, 'updated_at' => now()]);

        return $next;
    }
}
