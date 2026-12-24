<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\PesananHppRealisasi;
use App\Models\TransaksiKas;
use App\Models\TransaksiKasAlokasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransaksiKasController extends Controller
{
    public function storeExpense(Request $request)
    {
        $data = $request->validate([
            'kategori' => 'required|string|max:80',
            'nominal' => 'required|numeric|min:0.01',
            'tanggal_transaksi' => 'required|date',
            'keterangan' => 'required|string|max:255',
            'metode_pembayaran' => 'sometimes|in:tunai,transfer_bca,transfer_bri,qris',
            'kelompok_biaya' => 'sometimes|in:produksi,opex',
            'pesanan_ids' => 'nullable|array',
            'pesanan_ids.*' => 'integer|distinct|exists:pesanan,id',
        ]);

        return DB::transaction(function () use ($data, $request) {
            $orders = collect();
            if (!empty($data['pesanan_ids'])) {
                $orders = Pesanan::whereIn('id', $data['pesanan_ids'])->lockForUpdate()->get();
                if ($orders->count() !== count($data['pesanan_ids'])) {
                    throw ValidationException::withMessages(['pesanan_ids' => 'Satu atau lebih pesanan tidak ditemukan.']);
                }
            }
            $transaction = TransaksiKas::create([
                'user_id' => $request->user()->id,
                'jenis_kas' => 'keluar',
                'metode_pembayaran' => $data['metode_pembayaran'] ?? 'tunai',
                'status_verifikasi' => 'approved',
                'kelompok_biaya' => $data['kelompok_biaya'] ?? 'produksi',
                'kategori_kas' => $data['kategori'],
                'nominal' => $data['nominal'],
                'tanggal_transaksi' => $data['tanggal_transaksi'],
                'keterangan' => $data['keterangan'],
            ]);

            if ($orders->isNotEmpty()) {
                $weights = $orders->values()->map(fn (Pesanan $order) => max(1, (int) $order->total_qty_produksi));
                $totalWeight = $weights->sum();
                $totalCents = (int) round((float) $data['nominal'] * 100);
                $assigned = 0;
                foreach ($orders->values() as $index => $order) {
                    $cents = $index === $orders->count() - 1
                        ? $totalCents - $assigned
                        : (int) floor($totalCents * $weights[$index] / $totalWeight);
                    $assigned += $cents;
                    $amount = $cents / 100;
                    $group = $data['kelompok_biaya'] ?? 'produksi';
                    TransaksiKasAlokasi::create([
                        'transaksi_kas_id' => $transaction->id,
                        'pesanan_id' => $order->id,
                        'kelompok_biaya' => $group,
                        'qty_acuan' => $weights[$index],
                        'nominal_alokasi' => $amount,
                    ]);
                    PesananHppRealisasi::create([
                        'pesanan_id' => $order->id,
                        'nama_komponen_snapshot' => $data['kategori'],
                        'kelompok_biaya' => $group,
                        'sumber_data' => 'realisasi_kas',
                        'nominal_estimasi' => 0,
                        'nominal_aktual' => $amount,
                        'keterangan' => $data['keterangan'],
                    ]);
                }
            }

            return response()->json([
                'message' => 'Transaksi kas berhasil dicatat.',
                'data' => $transaction->load('alokasi'),
            ], 201);
        });
    }
}
