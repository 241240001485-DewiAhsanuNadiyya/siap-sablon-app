<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;

class PublikController extends Controller
{
    public function lacakPesanan(string $token)
    {
        $pesanan = Pesanan::with([
            'pelanggan:id,nama_pelanggan',
            'detail.katalog',
            'spk.tahapanLog.tahapan',
        ])->where('token_lacak', $token)->first();

        if (!$pesanan) {
            return response()->json(['message' => 'Token pelacakan pesanan tidak ditemukan.'], 404);
        }

        return response()->json([
            'kode_nota' => $pesanan->kode_nota,
            'pelanggan' => $pesanan->pelanggan->nama_pelanggan,
            'status_pesanan' => $pesanan->status_pesanan,
            'status_pembayaran' => $pesanan->status_pembayaran,
            'total_tagihan' => $pesanan->total_tagihan,
            'total_terbayar' => $pesanan->total_terbayar,
            'items' => $pesanan->detail,
            'produksi' => $pesanan->spk,
        ]);
    }
}
