<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KomponenHpp;
use App\Models\LogProgresSpk;
use App\Models\LogRevisiSpk;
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
                'pesanan:id,pelanggan_id,kode_nota,deadline_selesai,status_pesanan',
                'pesanan.pelanggan:id,nama_pelanggan',
                'detail:id,pesanan_id,katalog_id,nama_artikel,warna_kain,qty,qty_bayar,qty_free,qty_produksi,jumlah_warna,jumlah_sisi,jenis_tinta,posisi_sablon,jumlah_screen,file_mockup_desain,status_desain,catatan_sablon',
                'detail.katalog:id,kategori_id,nama_paket,jenis_kain,model_lengan,ukuran',
                'detail.katalog.kategori:id,nama_kategori,butuh_kain_ukuran',
                'tahapanLog.tahapan:id,nama_tahapan,bobot_persen,status_publik_label',
                'tahapanLog.operator:id,name',
                'logBaca:id,spk_id,user_id,versi_spk,dibaca_pada',
                'logBaca.user:id,name,role',
                'logRevisi.user:id,name',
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

            $previousStatus = $log->status;
            $log->status = $validated['status'];
            $log->operator_id = $request->user()->id;
            $log->catatan_operator = $validated['catatan_operator'] ?? null;

            if ($validated['status'] === 'proses' && !$log->waktu_mulai) {
                $log->waktu_mulai = now();
            }
            $log->waktu_selesai = $validated['status'] === 'selesai' ? now() : null;
            $log->save();
            LogProgresSpk::create([
                'spk_id' => $spk->id,
                'tahapan_id' => $log->tahapan_id,
                'user_id' => $request->user()->id,
                'status_sebelum' => $previousStatus,
                'status_sesudah' => $validated['status'],
                'catatan' => $validated['catatan_operator'] ?? null,
            ]);

            $tahapan = $spk->tahapanLog()->with('tahapan')->get();
            $totalBobot = $tahapan->sum(fn ($item) => (int) ($item->tahapan?->bobot_persen ?? 0));
            $seluruhTahapanSelesai = $tahapan->isNotEmpty()
                && $tahapan->every(fn ($item) => $item->status === 'selesai');

            if ($seluruhTahapanSelesai) {
                $spk->update([
                    'status_spk' => 'selesai',
                    'progres_persen' => 100,
                    'selesai_pada' => now(),
                ]);
                if (!$spk->pesanan->spk()->where('status_spk', '!=', 'selesai')->exists()) {
                    $spk->pesanan->update(['status_pesanan' => 'siap_diambil']);
                }
            } else {
                $bobotSelesai = $tahapan
                    ->where('status', 'selesai')
                    ->sum(fn ($item) => (int) ($item->tahapan?->bobot_persen ?? 0));
                $progres = $totalBobot > 0 ? (int) round(($bobotSelesai / $totalBobot) * 100) : 0;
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

    public function markRead(Request $request, int $id)
    {
        $spk = SpkProduksi::findOrFail($id);
        $spk->logBaca()->updateOrCreate(
            ['user_id' => $request->user()->id, 'versi_spk' => $spk->versi_spk],
            ['dibaca_pada' => now()]
        );

        return response()->json(['message' => 'SPK ditandai sudah dibaca.']);
    }

    public function revise(Request $request, int $id)
    {
        $data = $request->validate([
            'catatan' => 'required|string|max:255',
            'status_desain' => 'sometimes|required|in:menunggu_desain,siap_produksi,revisi',
            'instruksi_khusus' => 'sometimes|nullable|string|max:5000',
            'warna_kain' => 'sometimes|nullable|string|max:80',
            'jenis_tinta' => 'sometimes|nullable|string|max:80',
            'posisi_sablon' => 'sometimes|nullable|string|max:255',
            'jumlah_warna_screen' => 'sometimes|nullable|string|max:80',
            'mockup_url' => 'sometimes|nullable|url|max:2048',
        ]);

        return DB::transaction(function () use ($data, $id, $request) {
            $spk = SpkProduksi::with('detail')->lockForUpdate()->findOrFail($id);
            $snapshot = $spk->getAttributes();
            $snapshot['detail'] = $spk->detail?->getAttributes();
            $nextVersion = $spk->versi_spk + 1;
            LogRevisiSpk::create([
                'spk_id' => $spk->id,
                'user_id' => $request->user()->id,
                'versi_spk' => $nextVersion,
                'snapshot_spk' => $snapshot,
                'catatan' => $data['catatan'],
            ]);
            unset($data['catatan']);
            $spk->update($data + ['versi_spk' => $nextVersion]);
            if ($spk->detail) {
                $detailUpdates = [];
                foreach ([
                    'status_desain' => 'status_desain',
                    'warna_kain' => 'warna_kain',
                    'jenis_tinta' => 'jenis_tinta',
                    'posisi_sablon' => 'posisi_sablon',
                    'instruksi_khusus' => 'catatan_sablon',
                    'mockup_url' => 'file_mockup_desain',
                ] as $spkField => $detailField) {
                    if (array_key_exists($spkField, $data)) {
                        $detailUpdates[$detailField] = $data[$spkField];
                    }
                }
                if ($detailUpdates) {
                    $spk->detail->update($detailUpdates);
                }
            }

            return response()->json(['data' => $spk->fresh()->load('detail', 'logRevisi')]);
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
