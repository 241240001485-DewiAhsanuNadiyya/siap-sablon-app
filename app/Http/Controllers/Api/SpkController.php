<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PesananHppRealisasi;
use App\Models\SpkProduksi;
use App\Models\SpkTahapanLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SpkController extends Controller
{
    // 1. Papan Antrean SPK Workshop
    public function index()
    {
        $antreanSpk = SpkProduksi::with(['pesanan.pelanggan', 'pesanan.details', 'logs.user'])
            ->orderByRaw('urutan_manual IS NULL, urutan_manual ASC')
            ->orderBy('jadwal_target_selesai', 'asc')
            ->get();

        return response()->json(['data' => $antreanSpk]);
    }

    // 2. Override Urutan Prioritas Antrean (Khusus Owner & Admin)
    public function aturPrioritas(Request $request, int $spkId)
    {
        $validated = $request->validate([
            'urutan_manual' => 'nullable|integer|min:1',
        ]);

        $spk = SpkProduksi::findOrFail($spkId);
        $spk->update(['urutan_manual' => $validated['urutan_manual']]);

        return response()->json([
            'message' => 'Prioritas antrean SPK berhasil diperbarui.',
            'data' => $spk,
        ]);
    }

    // 3. Update Tahapan Produksi & Catat Log (Kepala Produksi & Operator)
    public function updateTahapan(Request $request, int $spkId)
    {
        $validated = $request->validate([
            'tahap_produksi' => 'required|in:persiapan_desain,afdruk_screen,proses_sablon,curing_press,quality_control,packing_selesai',
            'status_spk' => 'required|in:menunggu,dikerjakan,terkendala,selesai',
            'catatan_log' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($validated, $spkId, $request) {
            $spk = SpkProduksi::with('pesanan')->findOrFail($spkId);

            $spk->update([
                'tahap_produksi' => $validated['tahap_produksi'],
                'status_spk' => $validated['status_spk'],
            ]);

            // Catat jejak pengerjaan staf produksi
            SpkTahapanLog::create([
                'spk_produksi_id' => $spk->id,
                'user_id' => $request->user()->id,
                'tahap' => $validated['tahap_produksi'],
                'status' => $validated['status_spk'],
                'waktu_mulai' => now(),
                'waktu_selesai' => $validated['status_spk'] === 'selesai' ? now() : null,
                'catatan' => $validated['catatan_log'] ?? null,
            ]);

            // Sinkronkan status pesanan utama secara otomatis
            if ($validated['status_spk'] === 'selesai' && $validated['tahap_produksi'] === 'packing_selesai') {
                $spk->pesanan->update(['status_pesanan' => 'siap_diambil']);
            } elseif ($validated['status_spk'] === 'dikerjakan') {
                $spk->pesanan->update(['status_pesanan' => 'diproses']);
            }

            return response()->json([
                'message' => 'Progres produksi SPK berhasil diperbarui.',
                'data' => $spk->load('logs.user'),
            ]);
        });
    }

    // 4. Catat Realisasi Biaya HPP Aktual per Pesanan
    public function catatHppRealisasi(Request $request, int $pesananId)
    {
        $validated = $request->validate([
            'komponen_hpp_id' => 'required|exists:komponen_hpp,id',
            'jumlah_terpakai' => 'required|numeric|min:0.01',
            'harga_satuan_aktual' => 'required|numeric|min:0',
            'catatan' => 'nullable|string',
        ]);

        $totalBiaya = $validated['jumlah_terpakai'] * $validated['harga_satuan_aktual'];

        $hpp = PesananHppRealisasi::create([
            'pesanan_id' => $pesananId,
            'komponen_hpp_id' => $validated['komponen_hpp_id'],
            'jumlah_terpakai' => $validated['jumlah_terpakai'],
            'harga_satuan_aktual' => $validated['harga_satuan_aktual'],
            'total_biaya_aktual' => $totalBiaya,
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return response()->json([
            'message' => 'Realisasi biaya HPP berhasil dicatat.',
            'data' => $hpp,
        ], 201);
    }
}