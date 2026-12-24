<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AturanLoyalty;
use App\Models\MutasiPoin;
use App\Models\Pesanan;
use App\Services\LoyaltyService;

class PublikController extends Controller
{
    public function lacakPesanan(string $token, LoyaltyService $loyaltyService)
    {
        $pesanan = Pesanan::with([
            'pelanggan:id,nama_pelanggan',
            'detail.katalog',
            'spk.detail',
            'spk.tahapanLog.tahapan',
        ])->where('token_lacak', $token)->first();

        if (!$pesanan) {
            return response()->json(['message' => 'Token pelacakan pesanan tidak ditemukan.'], 404);
        }
        $availablePoints = $loyaltyService->availablePoints($pesanan->pelanggan);
        $loyaltyRule = AturanLoyalty::where('is_active', true)->first();
        $earnedPoints = MutasiPoin::where('pesanan_id', $pesanan->id)
            ->where('jenis_mutasi', 'dapat')
            ->first();

        return response()->json([
            'kode_nota' => $pesanan->kode_nota,
            'pelanggan' => $pesanan->pelanggan?->nama_pelanggan,
            'status_pesanan' => $pesanan->status_pesanan,
            'status_pembayaran' => $pesanan->status_pembayaran,
            'total_tagihan' => $pesanan->total_tagihan,
            'total_terbayar' => $pesanan->total_terbayar,
            'sisa_tagihan' => $pesanan->sisa_tagihan,
            'poin_pesanan' => $earnedPoints?->jumlah_poin ?? 0,
            'poin_kadaluarsa_pada' => $earnedPoints?->kadaluarsa_pada,
            'saldo_poin_aktif' => $availablePoints,
            'nilai_tukar_saldo_poin' => $loyaltyRule?->isConfigured()
                ? $availablePoints * (float) $loyaltyRule->nilai_tukar_per_poin
                : 0,
            'items' => $pesanan->detail->map(fn ($detail) => [
                'nama_artikel' => $detail->nama_artikel,
                'qty_bayar' => $detail->qty_bayar,
                'qty_free' => $detail->qty_free,
                'qty_produksi' => $detail->qty_produksi,
            ]),
            'produksi' => $pesanan->spk->map(fn ($spk) => [
                'nomor_spk' => $spk->nomor_spk,
                'nama_artikel' => $spk->detail?->nama_artikel,
                'status_spk' => $spk->status_spk,
                'progres_persen' => $spk->progres_persen,
                'tahapan' => $spk->tahapanLog->map(fn ($log) => [
                    'label' => $log->tahapan?->status_publik_label ?? $log->tahapan?->nama_tahapan,
                    'status' => $log->status,
                ]),
            ]),
        ]);
    }
}
