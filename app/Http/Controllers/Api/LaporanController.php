<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\PesananHppRealisasi;
use App\Models\TransaksiKas;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    // 1. Catat Pengeluaran Operasional Bengkel ke Kas
    public function catatPengeluaran(Request $request)
    {
        $validated = $request->validate([
            'kategori' => 'required|string|max:100',
            'nominal' => 'required|numeric|min:100',
            'metode' => 'required|in:tunai,transfer_bank,qris',
            'tanggal_transaksi' => 'required|date',
            'keterangan' => 'nullable|string',
        ]);

        $kas = TransaksiKas::create([
            'user_id' => $request->user()->id,
            'pembayaran_id' => null,
            'jenis_transaksi' => 'pengeluaran',
            'kategori' => $validated['kategori'],
            'nominal' => $validated['nominal'],
            'metode' => $validated['metode'],
            'tanggal_transaksi' => $validated['tanggal_transaksi'],
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        return response()->json([
            'message' => 'Pengeluaran kas berhasil dicatat.',
            'data' => $kas,
        ], 201);
    }

    // 2. Ringkasan Arus Kas & Laba Rugi (Owner & Admin)
    public function ringkasanKeuangan(Request $request)
    {
        $bulan = $request->query('bulan', now()->format('Y-m'));

        $mutasiKas = TransaksiKas::with('user:id,name')
            ->where('tanggal_transaksi', 'like', $bulan . '%')
            ->latest('tanggal_transaksi')
            ->get();

        $totalPemasukan = $mutasiKas->where('jenis_transaksi', 'pemasukan')->sum('nominal');
        $totalPengeluaran = $mutasiKas->where('jenis_transaksi', 'pengeluaran')->sum('nominal');
        $saldoKasBersih = $totalPemasukan - $totalPengeluaran;

        $totalOmzetTagihan = Pesanan::where('created_at', 'like', $bulan . '%')->sum('total_tagihan');
        $totalHppAktual = PesananHppRealisasi::where('created_at', 'like', $bulan . '%')->sum('total_biaya_aktual');

        return response()->json([
            'periode' => $bulan,
            'ringkasan' => [
                'total_pemasukan_kas' => $totalPemasukan,
                'total_pengeluaran_kas' => $totalPengeluaran,
                'saldo_kas_bersih' => $saldoKasBersih,
                'total_omzet_pesanan' => $totalOmzetTagihan,
                'total_hpp_aktual' => $totalHppAktual,
                'estimasi_laba_kotor' => $totalOmzetTagihan - $totalHppAktual,
            ],
            'riwayat_kas' => $mutasiKas,
        ]);
    }
}