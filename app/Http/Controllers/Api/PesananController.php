<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AturanTarifTambahan;
use App\Models\KatalogHarga;
use App\Models\MasterTahapanProduksi;
use App\Models\Pesanan;
use App\Models\PesananDetail;
use App\Models\PesananDetailTarif;
use App\Models\SpkProduksi;
use App\Models\SpkTahapanLog;
use App\Services\PesananPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PesananController extends Controller
{
    public function index()
    {
        return response()->json([
            'data' => Pesanan::with([
                'pelanggan',
                'spk.tahapanLog.tahapan',
                'detail.katalog.kategori',
                'pembayaran',
            ])->latest()->get(),
        ]);
    }

    public function store(Request $request, PesananPaymentService $paymentService)
    {
        $validated = $request->validate([
            'pelanggan_id' => 'required|exists:pelanggan,id',
            'tanggal_masuk' => 'required|date',
            'deadline_selesai' => 'required|date|after_or_equal:tanggal_masuk',
            'diskon_manual' => 'nullable|numeric|min:0',
            'catatan_order' => 'nullable|string',
            'nominal_dp' => 'nullable|numeric|min:0',
            'metode_bayar' => 'required_with:nominal_dp|nullable|in:tunai,transfer_bca,transfer_bri,qris',
            'items' => 'required|array|min:1',
            'items.*.katalog_id' => 'required|exists:katalog_harga,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.jumlah_warna' => 'nullable|integer|min:1',
            'items.*.jumlah_sisi' => 'nullable|integer|min:1',
            'items.*.catatan_sablon' => 'nullable|string',
            'items.*.efek_khusus' => 'nullable|boolean',
        ]);

        return DB::transaction(function () use ($validated, $request, $paymentService) {
            $items = [];
            $subtotal = 0;
            $isMaklun = true;

            foreach ($validated['items'] as $item) {
                $katalog = KatalogHarga::with('kategori')
                    ->where('is_active', true)
                    ->findOrFail($item['katalog_id']);
                $qty = (int) $item['qty'];
                $warna = (int) ($item['jumlah_warna'] ?? 1);
                $sisi = (int) ($item['jumlah_sisi'] ?? 1);
                $biayaTambahan = 0;
                $tarifSnapshots = [];

                foreach (AturanTarifTambahan::where('is_active', true)->get() as $aturan) {
                    $jumlahKenaTarif = 0;

                    if ($aturan->tipe_aturan === 'melebihi_batas'
                        && str_contains(mb_strtolower($aturan->nama_aturan), 'warna')) {
                        $jumlahKenaTarif = max(0, $warna - $aturan->batas_gratis) * $qty;
                    } elseif ($aturan->tipe_aturan === 'melebihi_batas'
                        && str_contains(mb_strtolower($aturan->nama_aturan), 'sisi')) {
                        $jumlahKenaTarif = max(0, $sisi - $aturan->batas_gratis) * $qty;
                    } elseif ($aturan->tipe_aturan === 'pilihan_opsional'
                        && !empty($item['efek_khusus'])) {
                        $jumlahKenaTarif = $qty;
                    }

                    if ($jumlahKenaTarif > 0) {
                        $totalTarif = $jumlahKenaTarif * (float) $aturan->tarif_per_pcs;
                        $biayaTambahan += $totalTarif;
                        $tarifSnapshots[] = [
                            'aturan' => $aturan,
                            'jumlah' => $jumlahKenaTarif,
                            'total' => $totalTarif,
                        ];
                    }
                }

                $hargaDasar = (float) $katalog->harga_jual;
                $hargaAkhir = $hargaDasar + ($biayaTambahan / $qty);
                $subtotalItem = $hargaAkhir * $qty;
                $namaArtikel = $katalog->nama_paket
                    ?: trim(implode(' ', array_filter([
                        $katalog->kategori?->nama_kategori,
                        $katalog->jenis_kain,
                        $katalog->model_lengan ? 'lengan ' . $katalog->model_lengan : null,
                        $katalog->ukuran,
                    ])));

                $detail = new PesananDetail([
                    'katalog_id' => $katalog->id,
                    'nama_artikel' => $namaArtikel,
                    'qty' => $qty,
                    'jumlah_warna' => $warna,
                    'jumlah_sisi' => $sisi,
                    'harga_dasar_satuan' => $hargaDasar,
                    'biaya_tambahan_satuan' => $biayaTambahan / $qty,
                    'harga_akhir_satuan' => $hargaAkhir,
                    'subtotal_item' => $subtotalItem,
                    'hpp_kain_snapshot' => $katalog->hpp_kain,
                    'catatan_sablon' => $item['catatan_sablon'] ?? null,
                ]);
                $items[] = [$detail, $tarifSnapshots];
                $subtotal += $subtotalItem;
                $isMaklun = $isMaklun && !($katalog->kategori?->butuh_kain_ukuran ?? true);
            }

            $diskon = (float) ($validated['diskon_manual'] ?? 0);
            if ($diskon > $subtotal) {
                abort(422, 'Diskon tidak boleh melebihi subtotal pesanan.');
            }

            $totalTagihan = max(0, $subtotal - $diskon);
            $nominalDp = (float) ($validated['nominal_dp'] ?? 0);
            if ($nominalDp > $totalTagihan) {
                abort(422, 'Nominal pembayaran awal tidak boleh melebihi total tagihan.');
            }

            $pesanan = Pesanan::create([
                'token_lacak' => Str::random(48),
                'pelanggan_id' => $validated['pelanggan_id'],
                'user_id' => $request->user()->id,
                'tanggal_masuk' => $validated['tanggal_masuk'],
                'deadline_selesai' => $validated['deadline_selesai'],
                'subtotal_harga' => $subtotal,
                'diskon_manual' => $diskon,
                'total_tagihan' => $totalTagihan,
                'total_terbayar' => 0,
                'sisa_tagihan' => $totalTagihan,
                'status_pembayaran' => 'belum_bayar',
                'status_pesanan' => 'menunggu_dp',
                'catatan_order' => $validated['catatan_order'] ?? null,
            ]);

            foreach ($items as [$detail, $tarifSnapshots]) {
                $detail->pesanan_id = $pesanan->id;
                $detail->save();

                foreach ($tarifSnapshots as $snapshot) {
                    PesananDetailTarif::create([
                        'pesanan_detail_id' => $detail->id,
                        'aturan_tarif_id' => $snapshot['aturan']->id,
                        'jumlah_kena_tarif' => $snapshot['jumlah'],
                        'tarif_satuan_snapshot' => $snapshot['aturan']->tarif_per_pcs,
                        'total_biaya_tambahan' => $snapshot['total'],
                    ]);
                }
            }

            $spk = SpkProduksi::create([
                'nomor_spk' => 'SPK-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4)),
                'pesanan_id' => $pesanan->id,
                'status_spk' => 'antrean',
            ]);

            MasterTahapanProduksi::where('is_active', true)
                ->when($isMaklun, fn ($query) => $query->where('berlaku_maklun', true))
                ->orderBy('urutan')
                ->get()
                ->each(fn ($tahapan) => SpkTahapanLog::create([
                    'spk_id' => $spk->id,
                    'tahapan_id' => $tahapan->id,
                ]));

            if ($nominalDp > 0) {
                $paymentService->catat($pesanan, $request->user(), [
                    'jenis_bayar' => $nominalDp >= $totalTagihan ? 'pelunasan' : 'dp',
                    'metode_bayar' => $validated['metode_bayar'] ?? 'tunai',
                    'nominal' => $nominalDp,
                ]);
            }

            return response()->json([
                'message' => 'Pesanan dan SPK berhasil dibuat.',
                'data' => $pesanan->load([
                    'pelanggan',
                    'detail.katalog.kategori',
                    'spk.tahapanLog.tahapan',
                    'pembayaran',
                ]),
            ], 201);
        });
    }
}
