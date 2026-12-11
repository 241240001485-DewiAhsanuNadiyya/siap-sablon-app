<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AturanTarifTambahan;
use App\Models\KatalogHarga;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\PesananDetail;
use App\Models\PesananDetailTarif;
use App\Models\SpkProduksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PesananController extends Controller
{
    public function index()
    {
        $pesanan = Pesanan::with(['pelanggan', 'spkProduksi', 'details'])
            ->latest()
            ->get();

        return response()->json(['data' => $pesanan]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'pelanggan_id' => 'required|exists:pelanggan,id',
            'is_maklun' => 'boolean',
            'diskon_nominal' => 'numeric|min:0',
            'catatan_pesanan' => 'nullable|string',
            'jadwal_mulai' => 'required|date',
            'jadwal_target_selesai' => 'required|date|after_or_equal:jadwal_mulai',
            'items' => 'required|array|min:1',
            'items.*.katalog_harga_id' => 'required|exists:katalog_harga,id',
            'items.*.jumlah_pcs' => 'required|integer|min:1',
            'items.*.catatan_item' => 'nullable|string',
            'items.*.tarif_tambahan_ids' => 'nullable|array',
            'items.*.tarif_tambahan_ids.*' => 'exists:aturan_tarif_tambahan,id',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            $pelanggan = Pelanggan::findOrFail($validated['pelanggan_id']);
            $isMaklun = $validated['is_maklun'] ?? false;
            $diskon = $validated['diskon_nominal'] ?? 0;

            $nomorInvoice = 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
            $tokenLacak = Str::random(32);

            $pesanan = Pesanan::create([
                'nomor_invoice' => $nomorInvoice,
                'token_lacak' => $tokenLacak,
                'pelanggan_id' => $pelanggan->id,
                'user_id' => $request->user()->id,
                'is_maklun' => $isMaklun,
                'subtotal_harga' => 0,
                'diskon_nominal' => $diskon,
                'total_tagihan' => 0,
                'total_terbayar' => 0,
                'status_pembayaran' => $pelanggan->bebas_dp ? 'bebas_dp' : 'belum_bayar',
                'status_pesanan' => 'antrean',
                'catatan_pesanan' => $validated['catatan_pesanan'] ?? null,
            ]);

            $subtotalKeseluruhan = 0;

            foreach ($validated['items'] as $item) {
                $katalog = KatalogHarga::with('kategoriProduk')->findOrFail($item['katalog_harga_id']);
                $qty = $item['jumlah_pcs'];

                // Snapshot harga katalog saat transaksi
                $hargaDasar = $katalog->harga_jual_satuan;
                $subtotalItem = $hargaDasar * $qty;

                $detail = PesananDetail::create([
                    'pesanan_id' => $pesanan->id,
                    'katalog_harga_id' => $katalog->id,
                    'nama_item_snapshot' => $katalog->kategoriProduk->nama_kategori . ' - ' . $katalog->nama_varian,
                    'jumlah_pcs' => $qty,
                    'harga_satuan_snapshot' => $hargaDasar,
                    'subtotal_item' => $subtotalItem,
                    'catatan_item' => $item['catatan_item'] ?? null,
                ]);

                // Hitung aturan tarif tambahan (XL/XXL, lengan panjang, warna tambahan, dll.)
                $totalTarifTambahan = 0;
                if (!empty($item['tarif_tambahan_ids'])) {
                    $aturanList = AturanTarifTambahan::whereIn('id', $item['tarif_tambahan_ids'])->get();
                    foreach ($aturanList as $aturan) {
                        $nominalTambahan = $aturan->tipe_hitungan === 'per_pcs'
                            ? $aturan->nominal * $qty
                            : $aturan->nominal;

                        PesananDetailTarif::create([
                            'pesanan_detail_id' => $detail->id,
                            'aturan_tarif_id' => $aturan->id,
                            'nama_tarif_snapshot' => $aturan->nama_aturan,
                            'nominal_snapshot' => $nominalTambahan,
                        ]);

                        $totalTarifTambahan += $nominalTambahan;
                    }
                }

                $detail->update(['subtotal_item' => $subtotalItem + $totalTarifTambahan]);
                $subtotalKeseluruhan += ($subtotalItem + $totalTarifTambahan);
            }

            $totalTagihan = max(0, $subtotalKeseluruhan - $diskon);
            $pesanan->update([
                'subtotal_harga' => $subtotalKeseluruhan,
                'total_tagihan' => $totalTagihan,
            ]);

            // Terbitkan SPK Produksi otomatis
            $spk = SpkProduksi::create([
                'pesanan_id' => $pesanan->id,
                'nomor_spk' => 'SPK-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4)),
                'jadwal_mulai' => $validated['jadwal_mulai'],
                'jadwal_target_selesai' => $validated['jadwal_target_selesai'],
                'tahap_produksi' => 'persiapan_desain',
                'status_spk' => 'menunggu',
            ]);

            return response()->json([
                'message' => 'Pesanan dan SPK Produksi berhasil dibuat.',
                'data' => $pesanan->load(['pelanggan', 'details.tarifTambahan', 'spkProduksi']),
            ], 201);
        });
    }
}