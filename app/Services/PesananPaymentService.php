<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\TransaksiKas;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class PesananPaymentService
{
    public function catat(Pesanan $pesanan, User $user, array $data): Pembayaran
    {
        $nominal = (float) $data['nominal'];
        $sisaTagihan = max(
            0,
            (float) $pesanan->total_tagihan - (float) $pesanan->total_terbayar
        );

        if ($nominal <= 0 || $nominal > $sisaTagihan) {
            throw ValidationException::withMessages([
                'nominal' => 'Nominal pembayaran harus lebih dari 0 dan tidak boleh melebihi sisa tagihan.',
            ]);
        }

        $pembayaran = Pembayaran::create([
            'pesanan_id' => $pesanan->id,
            'user_id' => $user->id,
            'jenis_bayar' => $data['jenis_bayar'],
            'metode_bayar' => $data['metode_bayar'],
            'nominal' => $nominal,
            'tanggal_bayar' => now(),
        ]);

        TransaksiKas::create([
            'user_id' => $user->id,
            'pesanan_id' => $pesanan->id,
            'pembayaran_id' => $pembayaran->id,
            'jenis_kas' => 'masuk',
            'metode_pembayaran' => $data['metode_bayar'],
            'status_verifikasi' => 'approved',
            'kategori_kas' => 'Pembayaran ' . $pesanan->kode_nota,
            'nominal' => $nominal,
            'tanggal_transaksi' => now()->toDateString(),
            'keterangan' => 'Pembayaran ' . strtoupper($data['jenis_bayar']),
        ]);

        $totalTerbayar = (float) $pesanan->total_terbayar + $nominal;
        $sisaBaru = max(0, (float) $pesanan->total_tagihan - $totalTerbayar);
        $lunas = $sisaBaru <= 0;
        $statusPembayaran = $lunas ? 'lunas' : 'dp';

        $pesanan->update([
            'total_terbayar' => $totalTerbayar,
            'sisa_tagihan' => $sisaBaru,
            'status_pembayaran' => $statusPembayaran,
            'status_pesanan' => $lunas && in_array($pesanan->status_pesanan, ['menunggu_dp', 'antrean_produksi'], true)
                ? 'antrean_produksi'
                : $pesanan->status_pesanan,
        ]);

        return $pembayaran;
    }
}
