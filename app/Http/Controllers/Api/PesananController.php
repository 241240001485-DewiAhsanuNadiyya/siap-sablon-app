<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AturanTarifTambahan;
use App\Models\KatalogHarga;
use App\Models\KomponenHpp;
use App\Models\MasterTahapanProduksi;
use App\Models\Pesanan;
use App\Models\PesananDetail;
use App\Models\PesananDetailTarif;
use App\Models\PesananHppRealisasi;
use App\Models\Pelanggan;
use App\Models\SpkProduksi;
use App\Models\SpkTahapanLog;
use App\Services\LoyaltyService;
use App\Services\NomorDokumenService;
use App\Services\PesananPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PesananController extends Controller
{
    public function index()
    {
        return response()->json([
            'data' => Pesanan::with([
                'pelanggan', 'spk.detail', 'spk.tahapanLog.tahapan', 'spk.logBaca.user',
                'detail.katalog.kategori', 'pembayaran', 'hppRealisasi', 'mutasiPoin',
            ])->latest()->get(),
        ]);
    }

    public function store(
        Request $request,
        PesananPaymentService $paymentService,
        NomorDokumenService $nomorService,
        LoyaltyService $loyaltyService
    ) {
        $validated = $request->validate([
            'pelanggan_id' => 'required|exists:pelanggan,id',
            'tanggal_masuk' => 'required|date',
            'deadline_selesai' => 'required|date|after_or_equal:tanggal_masuk',
            'diskon_manual' => 'nullable|numeric|min:0',
            'tipe_diskon_nota' => 'nullable|in:nominal,persentase',
            'nilai_diskon_nota' => 'nullable|numeric|min:0',
            'poin_ditukar' => 'nullable|integer|min:0',
            'referral_no_whatsapp' => 'nullable|string|max:20',
            'catatan_order' => 'nullable|string',
            'nominal_dp' => 'nullable|numeric|min:0',
            'metode_bayar' => 'required_with:nominal_dp|nullable|in:tunai,transfer_bca,transfer_bri,qris',
            'items' => 'required|array|min:1',
            'items.*.katalog_id' => 'required|exists:katalog_harga,id',
            'items.*.qty' => 'nullable|integer|min:1',
            'items.*.qty_bayar' => 'nullable|integer|min:1',
            'items.*.qty_free' => 'nullable|integer|min:0',
            'items.*.diskon_per_pcs' => 'nullable|numeric|min:0',
            'items.*.nama_artikel' => 'nullable|string|max:120',
            'items.*.jumlah_warna' => 'nullable|integer|min:1',
            'items.*.jumlah_sisi' => 'nullable|integer|min:1',
            'items.*.jumlah_screen' => 'nullable|integer|min:0',
            'items.*.jenis_tinta' => 'nullable|string|max:80',
            'items.*.posisi_sablon' => 'nullable|string|max:255',
            'items.*.warna_kain' => 'nullable|string|max:80',
            'items.*.catatan_sablon' => 'nullable|string',
            'items.*.efek_khusus' => 'nullable|boolean',
            'items.*.tarif_opsional_ids' => 'nullable|array',
            'items.*.tarif_opsional_ids.*' => 'integer|exists:aturan_tarif_tambahan,id',
            'items.*.mockup' => 'nullable|image|max:10240',
            'items.*.mockup_url' => 'nullable|url|max:2048',
        ]);

        return DB::transaction(function () use ($validated, $request, $paymentService, $nomorService, $loyaltyService) {
            $customer = Pelanggan::whereKey($validated['pelanggan_id'])->lockForUpdate()->firstOrFail();
            $tariffs = AturanTarifTambahan::where('is_active', true)->get();
            $items = [];
            $grossSubtotal = 0.0;
            $itemDiscountTotal = 0.0;
            $totalQtyBayar = 0;
            $totalQtyFree = 0;
            $totalQtyProduksi = 0;

            foreach ($validated['items'] as $index => $input) {
                $catalog = KatalogHarga::with('kategori')->where('is_active', true)->findOrFail($input['katalog_id']);
                $qtyBayar = (int) ($input['qty_bayar'] ?? $input['qty'] ?? 0);
                if ($qtyBayar < 1) {
                    throw ValidationException::withMessages(["items.$index.qty_bayar" => 'Jumlah berbayar minimal satu.']);
                }
                $qtyFree = (int) ($input['qty_free'] ?? 0);
                $qtyProduction = $qtyBayar + $qtyFree;
                $colorCount = (int) ($input['jumlah_warna'] ?? 1);
                $sideCount = (int) ($input['jumlah_sisi'] ?? 1);
                $optionalIds = collect($input['tarif_opsional_ids'] ?? [])->map(fn ($id) => (int) $id);
                $applyAllOptional = (bool) ($input['efek_khusus'] ?? false) && $optionalIds->isEmpty();
                $extra = 0.0;
                $tariffSnapshots = [];

                foreach ($tariffs as $tariff) {
                    $name = mb_strtolower($tariff->nama_aturan);
                    $charged = 0;
                    if ($tariff->tipe_aturan === 'melebihi_batas' && str_contains($name, 'warna')) {
                        $charged = max(0, $colorCount - $tariff->batas_gratis) * $qtyBayar;
                    } elseif ($tariff->tipe_aturan === 'melebihi_batas' && str_contains($name, 'sisi')) {
                        $charged = max(0, $sideCount - $tariff->batas_gratis) * $qtyBayar;
                    } elseif ($tariff->tipe_aturan === 'pilihan_opsional'
                        && ($optionalIds->contains($tariff->id) || $applyAllOptional)) {
                        $charged = $qtyBayar;
                    }

                    if ($charged > 0) {
                        $amount = $charged * (float) $tariff->tarif_per_pcs;
                        $extra += $amount;
                        $tariffSnapshots[] = ['aturan' => $tariff, 'jumlah' => $charged, 'total' => $amount];
                    }
                }

                $basePrice = (float) $catalog->harga_jual;
                $lineGross = $basePrice * $qtyBayar + $extra;
                $discountPerPiece = (float) ($input['diskon_per_pcs'] ?? 0);
                if ($discountPerPiece > $basePrice + $extra / $qtyBayar) {
                    throw ValidationException::withMessages(["items.$index.diskon_per_pcs" => 'Diskon per pcs melebihi harga satuan.']);
                }
                $lineDiscount = $discountPerPiece * $qtyBayar;
                $articleName = trim((string) ($input['nama_artikel'] ?? ''));
                if ($articleName === '') {
                    $articleName = $catalog->nama_paket ?: trim(implode(' ', array_filter([
                        $catalog->kategori?->nama_kategori,
                        $catalog->jenis_kain,
                        $catalog->model_lengan ? 'lengan ' . $catalog->model_lengan : null,
                        $catalog->ukuran,
                    ])));
                }

                $isMaklun = !($catalog->kategori?->butuh_kain_ukuran ?? true);
                $items[] = compact(
                    'input', 'catalog', 'qtyBayar', 'qtyFree', 'qtyProduction',
                    'colorCount', 'sideCount', 'basePrice', 'lineGross', 'lineDiscount',
                    'discountPerPiece', 'extra', 'tariffSnapshots', 'articleName', 'isMaklun'
                );
                $grossSubtotal += $lineGross;
                $itemDiscountTotal += $lineDiscount;
                $totalQtyBayar += $qtyBayar;
                $totalQtyFree += $qtyFree;
                $totalQtyProduksi += $qtyProduction;
            }

            $discountType = $validated['tipe_diskon_nota'] ?? 'nominal';
            $discountValue = (float) ($validated['nilai_diskon_nota'] ?? $validated['diskon_manual'] ?? 0);
            if ($discountType === 'persentase' && $discountValue > 100) {
                throw ValidationException::withMessages(['nilai_diskon_nota' => 'Persentase diskon maksimal 100%.']);
            }
            $afterItemDiscount = max(0, $grossSubtotal - $itemDiscountTotal);
            $orderDiscount = $discountType === 'persentase'
                ? $afterItemDiscount * $discountValue / 100
                : $discountValue;
            if ($orderDiscount > $afterItemDiscount) {
                throw ValidationException::withMessages(['nilai_diskon_nota' => 'Diskon nota melebihi subtotal.']);
            }
            $net = max(0, $afterItemDiscount - $orderDiscount);

            $year = (int) now()->format('Y');
            $number = $nomorService->next('nota', $year);
            $order = Pesanan::create([
                'kode_nota' => 'DSP-' . $year . '-' . str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                'token_lacak' => (string) Str::uuid(),
                'pelanggan_id' => $customer->id,
                'user_id' => $request->user()->id,
                'tanggal_masuk' => $validated['tanggal_masuk'],
                'deadline_selesai' => $validated['deadline_selesai'],
                'subtotal_harga' => $grossSubtotal,
                'diskon_manual' => $orderDiscount,
                'tipe_diskon_nota' => $discountType,
                'nilai_diskon_nota' => $discountValue,
                'total_qty_bayar' => $totalQtyBayar,
                'total_qty_free' => $totalQtyFree,
                'total_qty_produksi' => $totalQtyProduksi,
                'referral_no_whatsapp' => $validated['referral_no_whatsapp'] ?? null,
                'total_tagihan' => $net,
                'total_terbayar' => 0,
                'sisa_tagihan' => $net,
                'status_pembayaran' => $net === 0.0 ? 'lunas' : 'belum_bayar',
                'status_pesanan' => 'menunggu_dp',
                'catatan_order' => $validated['catatan_order'] ?? null,
            ]);

            $spkNumber = $nomorService->next('spk', $year);
            foreach ($items as $index => $entry) {
                $input = $entry['input'];
                $detail = new PesananDetail([
                    'katalog_id' => $entry['catalog']->id,
                    'nama_artikel' => $entry['articleName'],
                    'warna_kain' => $input['warna_kain'] ?? null,
                    'jenis_tinta' => $input['jenis_tinta'] ?? null,
                    'posisi_sablon' => $input['posisi_sablon'] ?? null,
                    'qty' => $entry['qtyProduction'],
                    'qty_bayar' => $entry['qtyBayar'],
                    'qty_free' => $entry['qtyFree'],
                    'qty_produksi' => $entry['qtyProduction'],
                    'jumlah_warna' => $entry['colorCount'],
                    'jumlah_sisi' => $entry['sideCount'],
                    'jumlah_screen' => $input['jumlah_screen'] ?? 0,
                    'diskon_per_pcs' => $entry['discountPerPiece'],
                    'harga_dasar_satuan' => $entry['basePrice'],
                    'biaya_tambahan_satuan' => $entry['extra'] / $entry['qtyBayar'],
                    'harga_akhir_satuan' => $entry['basePrice'] + $entry['extra'] / $entry['qtyBayar'],
                    'subtotal_item' => $entry['lineGross'] - $entry['lineDiscount'],
                    'hpp_kain_snapshot' => $entry['catalog']->hpp_kain,
                    'status_desain' => !empty($input['mockup']) || !empty($input['mockup_url'])
                        ? 'siap_produksi' : 'menunggu_desain',
                    'catatan_sablon' => $input['catatan_sablon'] ?? null,
                ]);
                $detail->pesanan_id = $order->id;
                if (!empty($input['mockup'])) {
                    $detail->file_mockup_desain = $input['mockup']->store('mockup', 'public');
                } elseif (!empty($input['mockup_url'])) {
                    $detail->file_mockup_desain = $input['mockup_url'];
                }
                $detail->save();

                foreach ($entry['tariffSnapshots'] as $snapshot) {
                    PesananDetailTarif::create([
                        'pesanan_detail_id' => $detail->id,
                        'aturan_tarif_id' => $snapshot['aturan']->id,
                        'jumlah_kena_tarif' => $snapshot['jumlah'],
                        'tarif_satuan_snapshot' => $snapshot['aturan']->tarif_per_pcs,
                        'total_biaya_tambahan' => $snapshot['total'],
                    ]);
                }

                $spk = SpkProduksi::create([
                    'nomor_spk' => 'SPK-' . $year . '-' . str_pad((string) $spkNumber, 3, '0', STR_PAD_LEFT) . '-' . $this->articleSuffix($index),
                    'pesanan_id' => $order->id,
                    'pesanan_detail_id' => $detail->id,
                    'status_spk' => 'antrean',
                    'versi_spk' => 1,
                    'status_desain' => $detail->status_desain,
                    'warna_kain' => $detail->warna_kain,
                    'jenis_tinta' => $detail->jenis_tinta,
                    'posisi_sablon' => $detail->posisi_sablon,
                    'jumlah_warna_screen' => $detail->jumlah_screen ?: null,
                    'mockup_url' => $detail->file_mockup_desain,
                    'instruksi_khusus' => $detail->catatan_sablon,
                ]);
                MasterTahapanProduksi::where('is_active', true)
                    ->when($entry['isMaklun'], fn ($query) => $query->where('berlaku_maklun', true))
                    ->orderBy('urutan')
                    ->get()
                    ->each(fn ($stage) => SpkTahapanLog::create([
                        'spk_id' => $spk->id,
                        'tahapan_id' => $stage->id,
                    ]));
            }

            $redeemedPoints = (int) ($validated['poin_ditukar'] ?? 0);
            if ($redeemedPoints > 0) {
                $pointCustomer = $customer;
                if (!empty($validated['referral_no_whatsapp'])) {
                    $pointCustomer = Pelanggan::where('no_whatsapp', trim($validated['referral_no_whatsapp']))
                        ->lockForUpdate()
                        ->first();
                    if (!$pointCustomer) {
                        throw ValidationException::withMessages([
                            'referral_no_whatsapp' => 'Nomor WhatsApp referral belum terdaftar sebagai pelanggan.',
                        ]);
                    }
                }
                $pointDiscount = $loyaltyService->redeem($pointCustomer, $order, $redeemedPoints);
                if ($pointDiscount > (float) $order->total_tagihan) {
                    throw ValidationException::withMessages(['poin_ditukar' => 'Potongan poin melebihi total pesanan.']);
                }
                $order->update([
                    'total_tagihan' => max(0, (float) $order->total_tagihan - $pointDiscount),
                    'sisa_tagihan' => max(0, (float) $order->total_tagihan - $pointDiscount),
                    'status_pembayaran' => (float) $order->total_tagihan - $pointDiscount <= 0
                        ? 'lunas'
                        : $order->status_pembayaran,
                    'status_pesanan' => (float) $order->total_tagihan - $pointDiscount <= 0
                        && in_array($order->status_pesanan, ['menunggu_dp', 'antrean_produksi'], true)
                            ? 'antrean_produksi'
                            : $order->status_pesanan,
                ]);
            }

            $nominalDp = (float) ($validated['nominal_dp'] ?? 0);
            if ($nominalDp > (float) $order->total_tagihan) {
                throw ValidationException::withMessages(['nominal_dp' => 'DP tidak boleh melebihi total tagihan.']);
            }
            if ($nominalDp > 0) {
                $paymentService->catat($order, $request->user(), [
                    'jenis_bayar' => $nominalDp >= (float) $order->total_tagihan ? 'pelunasan' : 'dp',
                    'metode_bayar' => $validated['metode_bayar'] ?? 'tunai',
                    'nominal' => $nominalDp,
                ]);
            }

            $this->snapshotHpp($order->fresh(), $items);

            return response()->json([
                'message' => 'Pesanan, SPK, dan estimasi biaya berhasil dibuat.',
                'data' => $order->fresh()->load([
                    'pelanggan', 'detail.katalog.kategori', 'spk.tahapanLog.tahapan',
                    'pembayaran', 'hppRealisasi', 'mutasiPoin',
                ]),
            ], 201);
        });
    }

    public function markCompleted(int $id, LoyaltyService $loyaltyService)
    {
        return DB::transaction(function () use ($id, $loyaltyService) {
            $order = Pesanan::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($order->status_pesanan !== 'siap_diambil') {
                throw ValidationException::withMessages(['status_pesanan' => 'Pesanan belum siap diambil.']);
            }
            $order->update(['status_pesanan' => 'selesai', 'selesai_pada' => now()]);
            $loyaltyService->awardIfEligible($order);

            return response()->json(['data' => $order->fresh()]);
        });
    }

    private function snapshotHpp(Pesanan $order, array $items): void
    {
        $garmentCost = 0.0;
        foreach ($items as $entry) {
            if (!$entry['isMaklun']) {
                $garmentCost += (float) $entry['catalog']->hpp_kain * $entry['qtyProduction'];
            }
        }
        if ($garmentCost > 0) {
            PesananHppRealisasi::create([
                'pesanan_id' => $order->id,
                'nama_komponen_snapshot' => 'HPP Kain',
                'kelompok_biaya' => 'produksi',
                'sumber_data' => 'estimasi',
                'nominal_estimasi' => $garmentCost,
                'nominal_aktual' => 0,
                'keterangan' => 'Snapshot HPP kain berdasarkan kuantitas produksi.',
            ]);
        }
        $eligibleGrossTotal = array_sum(array_map(
            fn ($entry) => $entry['lineGross'] - $entry['lineDiscount'],
            $items
        ));
        foreach (KomponenHpp::where('is_active', true)->get() as $component) {
            $eligibleItems = array_values(array_filter(
                $items,
                fn ($entry) => !$entry['isMaklun'] || $component->berlaku_maklun
            ));
            if ($eligibleItems === []) {
                continue;
            }
            $qty = array_sum(array_map(
                fn ($entry) => $component->kelompok_biaya === 'produksi'
                    ? $entry['qtyProduction']
                    : $entry['qtyBayar'],
                $eligibleItems
            ));
            $eligibleGross = array_sum(array_map(
                fn ($entry) => $entry['lineGross'] - $entry['lineDiscount'],
                $eligibleItems
            ));
            $eligibleNet = $eligibleGrossTotal > 0
                ? (float) $order->total_tagihan * $eligibleGross / $eligibleGrossTotal
                : 0;
            $amount = (float) $component->nilai_biaya;
            $total = match ($component->satuan_hitung) {
                'per_pcs' => $amount * $qty,
                'per_artikel' => $amount * count($eligibleItems),
                'per_order' => $amount,
                'persentase_omzet' => $eligibleNet * $amount / 100,
            };
            if ($component->satuan_hitung === 'persentase_omzet' && $eligibleGross === 0) {
                continue;
            }
            PesananHppRealisasi::create([
                'pesanan_id' => $order->id,
                'komponen_hpp_id' => $component->id,
                'nama_komponen_snapshot' => $component->nama_komponen,
                'kelompok_biaya' => $component->kelompok_biaya,
                'sumber_data' => 'estimasi',
                'nominal_estimasi' => $total,
                'nominal_aktual' => 0,
                'keterangan' => 'Snapshot saat nota dibuat (' . $component->satuan_hitung . ').',
            ]);
        }
    }

    private function articleSuffix(int $index): string
    {
        $suffix = '';
        for ($value = $index + 1; $value > 0; $value = intdiv($value - 1, 26)) {
            $suffix = chr(65 + (($value - 1) % 26)) . $suffix;
        }

        return $suffix;
    }
}
