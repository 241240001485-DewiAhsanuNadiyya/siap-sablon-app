<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;

class PublikController extends Controller
{
    public function lacakPesanan(string $tokenLacak)
    {
        $pesanan = Pesanan::with(['pelanggan:id,nama_pelanggan', 'details', 'spkProduksi.logs'])
            ->where('token_lacak', $tokenLacak)
            ->first();

        if (!$pesanan) {
            return response()->json(['message' => 'Token pelacakan pesanan tidak ditemukan.'], 404);
        }

        return response()->json([
            'nomor_invoice' => $pesanan->nomor_invoice,
            'pelanggan' => $pesanan->pelanggan->nama_pelanggan,
            'status_pesanan' => $pesanan->status_pesanan,
            'status_pembayaran' => $pesanan->status_pembayaran,
            'total_tagihan' => $pesanan->total_tagihan,
            'total_terbayar' => $pesanan->total_terbayar,
            'items' => $pesanan->details,
            'produksi' => $pesanan->spkProduksi,
        ]);
    }
}