<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AturanTarifTambahan;
use App\Models\KatalogHarga;
use App\Models\KomponenHpp;
use Illuminate\Http\Request;

class KalkulatorHppController extends Controller
{
    public function simulate(Request $request)
    {
        $data = $request->validate([
            'qty' => 'required|integer|min:1',
            'katalog_id' => 'nullable|exists:katalog_harga,id',
            'harga_jual_per_pcs' => 'required_without:katalog_id|numeric|min:0',
            'is_maklun' => 'required_without:katalog_id|boolean',
            'jumlah_warna' => 'sometimes|integer|min:1',
            'jumlah_sisi' => 'sometimes|integer|min:1',
            'tarif_opsional_ids' => 'nullable|array',
            'tarif_opsional_ids.*' => 'integer|exists:aturan_tarif_tambahan,id',
        ]);
        $qty = (int) $data['qty'];
        $catalog = !empty($data['katalog_id'])
            ? KatalogHarga::with('kategori')->where('is_active', true)->findOrFail($data['katalog_id'])
            : null;
        $maklun = $catalog
            ? !($catalog->kategori?->butuh_kain_ukuran ?? true)
            : (bool) $data['is_maklun'];
        $price = $catalog ? (float) $catalog->harga_jual : (float) $data['harga_jual_per_pcs'];
        $extra = 0.0;
        foreach (AturanTarifTambahan::where('is_active', true)->get() as $tariff) {
            $name = mb_strtolower($tariff->nama_aturan);
            $count = 0;
            if ($tariff->tipe_aturan === 'melebihi_batas' && str_contains($name, 'warna')) {
                $count = max(0, (int) ($data['jumlah_warna'] ?? 1) - $tariff->batas_gratis) * $qty;
            } elseif ($tariff->tipe_aturan === 'melebihi_batas' && str_contains($name, 'sisi')) {
                $count = max(0, (int) ($data['jumlah_sisi'] ?? 1) - $tariff->batas_gratis) * $qty;
            } elseif ($tariff->tipe_aturan === 'pilihan_opsional'
                && in_array($tariff->id, array_map('intval', $data['tarif_opsional_ids'] ?? []), true)) {
                $count = $qty;
            }
            $extra += $count * (float) $tariff->tarif_per_pcs;
        }
        $omzet = $qty * $price + $extra;
        $garmentHpp = $catalog && !$maklun ? (float) $catalog->hpp_kain * $qty : 0;
        $production = $garmentHpp;
        $opex = 0.0;
        $breakdown = [];
        if ($garmentHpp > 0) {
            $breakdown[] = [
                'nama_komponen' => 'HPP Kain',
                'kelompok_biaya' => 'produksi',
                'satuan_hitung' => 'per_pcs',
                'nilai_biaya' => (float) $catalog->hpp_kain,
                'total' => round($garmentHpp, 2),
            ];
        }

        foreach (KomponenHpp::where('is_active', true)->orderBy('id')->get() as $component) {
            if ($maklun && !$component->berlaku_maklun) {
                continue;
            }
            $value = (float) $component->nilai_biaya;
            $total = match ($component->satuan_hitung) {
                'per_pcs' => $value * $qty,
                'per_artikel', 'per_order' => $value,
                'persentase_omzet' => $omzet * $value / 100,
            };
            if ($component->kelompok_biaya === 'produksi') {
                $production += $total;
            } else {
                $opex += $total;
            }
            $breakdown[] = [
                'nama_komponen' => $component->nama_komponen,
                'kelompok_biaya' => $component->kelompok_biaya,
                'satuan_hitung' => $component->satuan_hitung,
                'nilai_biaya' => $value,
                'total' => round($total, 2),
            ];
        }
        $capital = $production + $opex;
        $profit = $omzet - $capital;

        return response()->json(['data' => [
            'qty' => $qty,
            'is_maklun' => $maklun,
            'harga_jual_per_pcs' => $price,
            'biaya_tambahan' => round($extra, 2),
            'omzet' => round($omzet, 2),
            'hpp_produksi' => round($production, 2),
            'alokasi_opex' => round($opex, 2),
            'total_modal' => round($capital, 2),
            'laba_bersih' => round($profit, 2),
            'margin_persen' => $omzet > 0 ? round($profit / $omzet * 100, 2) : 0,
            'hpp_bersih_per_pcs' => round($capital / $qty, 2),
            'rincian' => $breakdown,
        ]]);
    }
}
