<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KomponenHpp;
use App\Models\Pesanan;
use App\Models\PesananHppRealisasi;
use App\Models\SpkProduksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SpkController extends Controller
{
    public function index()
    {
        return response()->json([
            'data' => SpkProduksi::with([
                'pesanan.pelanggan',
                'pesanan.detail.katalog.kategori',
                'tahapanLog.tahapan',
                'tahapanLog.operator',
            ])->latest()->get(),
        ]);
    }

    public function updateTahapan(Request $request, int $id)
    {
        $validated = $request->validate([
            'tahapan_id' => 'required|exists:master_tahapan_produksi,id',
            'status' => 'required|in:belum,proses,selesai,kendala',
            'catatan_operator' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($validated, $id, $request) {
            $spk = SpkProduksi::with('pesanan')->lockForUpdate()->findOrFail($id);
            $log = $spk->tahapanLog()
                ->where('tahapan_id', $validated['tahapan_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $log->status = $validated['status'];
            $log->operator_id = $request->user()->id;
            $log->catatan_operator = $validated['catatan_operator'] ?? null;

            if ($validated['status'] === 'proses' && !$log->waktu_mulai) {
                $log->waktu_mulai = now();
            }
            $log->waktu_selesai = $validated['status'] === 'selesai' ? now() : null;
            $log->save();

            $jumlahTahapan = $spk->tahapanLog()->count();
            $seluruhTahapanSelesai = $jumlahTahapan > 0
                && !$spk->tahapanLog()->where('status', '!=', 'selesai')->exists();

            if ($seluruhTahapanSelesai) {
                $spk->update([
                    'status_spk' => 'selesai',
                    'progres_persen' => 100,
                    'selesai_pada' => now(),
                ]);
                $spk->pesanan->update(['status_pesanan' => 'siap_diambil']);
            } else {
                $selesai = $spk->tahapanLog()->where('status', 'selesai')->count();
                $progres = (int) round(($selesai / $jumlahTahapan) * 100);
                $spk->update([
                    'status_spk' => $validated['status'] === 'belum' ? 'antrean' : 'berjalan',
                    'progres_persen' => $progres,
                    'mulai_pada' => $spk->mulai_pada ?? now(),
                    'selesai_pada' => null,
                ]);

                if ($validated['status'] !== 'belum') {
                    $spk->pesanan->update(['status_pesanan' => 'diproses']);
                }
            }

            return response()->json([
                'message' => 'Tahapan produksi berhasil diperbarui.',
                'data' => $spk->fresh()->load([
                    'tahapanLog.tahapan',
                    'tahapanLog.operator',
                ]),
            ]);
        });
    }

    public function catatHppRealisasi(Request $request, int $id)
    {
        $validated = $request->validate([
            'komponen_hpp_id' => 'required|exists:komponen_hpp,id',
            'nominal_aktual' => 'required|numeric|min:0',
            'nominal_estimasi' => 'nullable|numeric|min:0',
            'keterangan' => 'nullable|string',
        ]);

        $pesanan = Pesanan::findOrFail($id);
        $komponen = KomponenHpp::findOrFail($validated['komponen_hpp_id']);
        $hpp = PesananHppRealisasi::create([
            'pesanan_id' => $pesanan->id,
            'komponen_hpp_id' => $komponen->id,
            'nama_komponen_snapshot' => $komponen->nama_komponen,
            'kelompok_biaya' => $komponen->kelompok_biaya,
            'nominal_estimasi' => $validated['nominal_estimasi'] ?? $komponen->nilai_biaya,
            'nominal_aktual' => $validated['nominal_aktual'],
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        return response()->json([
            'message' => 'Realisasi HPP berhasil dicatat.',
            'data' => $hpp,
        ], 201);
    }
}
