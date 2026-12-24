<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected $fillable = [
        'kode_nota', 'token_lacak', 'pelanggan_id', 'user_id',
        'tanggal_masuk', 'deadline_selesai', 'subtotal_harga',
        'poin_ditukar', 'nominal_diskon_poin', 'diskon_manual',
        'tipe_diskon_nota', 'nilai_diskon_nota',
        'total_qty_bayar', 'total_qty_free', 'total_qty_produksi',
        'referral_no_whatsapp', 'poin_rewarded_at', 'selesai_pada',
        'total_tagihan', 'total_terbayar', 'sisa_tagihan',
        'status_pembayaran', 'status_pesanan', 'catatan_order',
    ];

    protected $casts = [
        'tanggal_masuk' => 'date',
        'deadline_selesai' => 'date',
        'subtotal_harga' => 'decimal:2',
        'nilai_diskon_nota' => 'decimal:2',
        'nominal_diskon_poin' => 'decimal:2',
        'diskon_manual' => 'decimal:2',
        'total_tagihan' => 'decimal:2',
        'total_terbayar' => 'decimal:2',
        'sisa_tagihan' => 'decimal:2',
        'poin_rewarded_at' => 'datetime',
        'selesai_pada' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function ($pesanan) {
            if (empty($pesanan->kode_nota)) {
                $tanggal = now()->format('Ymd');
                $prefix = 'NOTA-' . $tanggal . '-';

                $lastPesanan = static::where('kode_nota', 'like', $prefix . '%')
                    ->orderByDesc('kode_nota')
                    ->first();

                $urutan = $lastPesanan
                    ? ((int) substr($lastPesanan->kode_nota, -3)) + 1
                    : 1;

                $pesanan->kode_nota = $prefix . str_pad($urutan, 3, '0', STR_PAD_LEFT);
            }
        });
    }

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id');
    }

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function detail()
    {
        return $this->hasMany(PesananDetail::class, 'pesanan_id');
    }

    public function hppRealisasi()
    {
        return $this->hasMany(PesananHppRealisasi::class, 'pesanan_id');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'pesanan_id');
    }

    public function spk()
    {
        return $this->hasMany(SpkProduksi::class, 'pesanan_id');
    }

    public function transaksiKas()
    {
        return $this->hasMany(TransaksiKas::class, 'pesanan_id');
    }

    public function mutasiPoin()
    {
        return $this->hasMany(MutasiPoin::class, 'pesanan_id');
    }
}