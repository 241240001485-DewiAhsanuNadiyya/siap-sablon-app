<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AturanLoyalty;
use App\Models\MutasiPoin;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\TransaksiKas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PembayaranController extends Controller
{
public function store(Request $request, int $pesananId)    {
        $validated = $request->validate([
            'jenis_pembayaran' => 'required|in:dp,termin,pelunasan',
            'metode_pembayaran' => 'required|in:tunai,transfer_bank,qris',
            'nominal_bayar' => 'required|numeric|min:1000',
            'keterangan' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($validated, $pesananId, $request) {
            $pesanan = Pesanan::with('pelanggan')->findOrFail($pesananId);

            $pembayaran = Pembayaran::create([
                'pesanan_id' => $pesanan->id,
                'user_id' => $request->user()->id,
                'jenis_pembayaran' => $validated['jenis_pembayaran'],
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'nominal_bayar' => $validated['nominal_bayar'],
                'tanggal_bayar' => now(),
                'keterangan' => $validated['keterangan'] ?? null,
            ]);

            // Catat otomatis ke buku Transaksi Kas (Pemasukan)
            TransaksiKas::create([
                'user_id' => $request->user()->id,
                'pembayaran_id' => $pembayaran->id,
                'jenis_transaksi' => 'pemasukan',
                'kategori' => 'Pembayaran Pesanan ' . $pesanan->nomor_invoice,
                'nominal' => $validated['nominal_bayar'],
                'metode' => $validated['metode_pembayaran'],
                'tanggal_transaksi' => now(),
                'keterangan' => 'Pembayaran ' . strtoupper($validated['jenis_pembayaran']),
            ]);

            // Update status pembayaran pesanan
            $totalTerbayarBaru = $pesanan->total_terbayar + $validated['nominal_bayar'];
            $statusPembayaran = $totalTerbayarBaru >= $pesanan->total_tagihan ? 'lunas' : 'dp_masuk';

            $pesanan->update([
                'total_terbayar' => $totalTerbayarBaru,
                'status_pembayaran' => $statusPembayaran,
            ]);

            // Jika lunas, hitung & tambahkan Poin Loyalty pelanggan
            if ($statusPembayaran === 'lunas') {
                $aturanLoyalty = AturanLoyalty::where('is_active', true)->first();
                if ($aturanLoyalty && $aturanLoyalty->nominal_per_poin > 0) {
                    $poinDidapat = (int) floor($pesanan->total_tagihan / $aturanLoyalty->nominal_per_poin);
                    if ($poinDidapat > 0) {
                        $pelanggan = $pesanan->pelanggan;
                        $pelanggan->increment('saldo_poin', $poinDidapat);

                        MutasiPoin::create([
                            'pelanggan_id' => $pelanggan->id,
                            'pesanan_id' => $pesanan->id,
                            'jenis_mutasi' => 'masuk',
                            'jumlah_poin' => $poinDidapat,
                            'keterangan' => 'Reward pelunasan ' . $pesanan->nomor_invoice,
                        ]);
                    }
                }
            }

            return response()->json([
                'message' => 'Pembayaran berhasil dicatat ke kas.',
                'data' => $pembayaran,
                'status_pembayaran' => $statusPembayaran,
            ], 201);
        });
    }
}