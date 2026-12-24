<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\PesananHppRealisasi;
use App\Models\TransaksiKas;
use App\Models\LogBacaSpk;
use App\Models\SpkProduksi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class LaporanController extends Controller
{
    public function ringkasanKeuangan(Request $request)
    {
        $data = $request->validate(['bulan' => 'nullable|date_format:Y-m']);
        $month = $data['bulan'] ?? now()->format('Y-m');
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $mutasi = TransaksiKas::where('status_verifikasi', 'approved')
            ->with(['pencatat:id,name', 'verifikator:id,name', 'alokasi'])
            ->whereBetween('tanggal_transaksi', [$start->toDateString(), $end->toDateString()])
            ->latest('tanggal_transaksi')->get();
        $incoming = $mutasi->where('jenis_kas', 'masuk')->sum('nominal');
        $outgoing = $mutasi->where('jenis_kas', 'keluar')->sum('nominal');
        $orders = Pesanan::whereBetween('tanggal_masuk', [$start->toDateString(), $end->toDateString()]);
        $omzet = (clone $orders)->sum('total_tagihan');
        $hppRows = PesananHppRealisasi::whereBetween('created_at', [$start, $end])->get();
        $estimates = PesananHppRealisasi::where('sumber_data', 'estimasi')
            ->whereHas('pesanan', fn ($query) => $query->whereBetween(
                'tanggal_masuk',
                [$start->toDateString(), $end->toDateString()]
            ))->get();
        $actuals = $hppRows->whereIn('sumber_data', ['realisasi', 'realisasi_kas']);
        $unallocatedExpenses = $mutasi->filter(fn ($entry) => $entry->jenis_kas === 'keluar' && $entry->alokasi->isEmpty());
        $productionActual = $actuals->where('kelompok_biaya', 'produksi')->sum('nominal_aktual')
            + $unallocatedExpenses->where('kelompok_biaya', 'produksi')->sum('nominal');
        $opexActual = $actuals->where('kelompok_biaya', 'opex')->sum('nominal_aktual')
            + $unallocatedExpenses->where('kelompok_biaya', 'opex')->sum('nominal');
        $balances = $this->cashBalancesThrough($end->toDateString());
        $opening = $this->cashBalancesThrough($start->copy()->subDay()->toDateString());

        return response()->json([
            'periode' => $month,
            'ringkasan' => [
                'total_pemasukan_kas' => $incoming,
                'total_pengeluaran_kas' => $outgoing,
                'saldo_kas_bersih' => $balances['total'],
                'saldo_tunai' => $balances['tunai'],
                'saldo_transfer' => $balances['transfer'],
                'saldo_awal_kas' => $opening['total'],
                'total_omzet_pesanan' => $omzet,
                'total_hpp_estimasi' => $estimates->where('kelompok_biaya', 'produksi')->sum('nominal_estimasi'),
                'total_hpp_aktual' => $productionActual,
                'total_opex_aktual' => $opexActual,
                'jumlah_klaim_pending' => TransaksiKas::where('status_verifikasi', 'pending')->count(),
                'estimasi_laba_kotor' => $omzet - $productionActual,
                'estimasi_laba_bersih' => $omzet - $productionActual - $opexActual,
            ],
            'hpp_estimasi_realisasi' => [
                'estimasi' => $estimates->sum('nominal_estimasi'),
                'realisasi' => $productionActual + $opexActual,
                'selisih' => $estimates->sum('nominal_estimasi') - $productionActual - $opexActual,
            ],
            'riwayat_kas' => $mutasi,
        ]);
    }

    public function annualReport(Request $request)
    {
        $input = $request->validate(['tahun' => 'nullable|integer|min:2000|max:2100']);
        $year = (int) ($input['tahun'] ?? now()->year);
        $yearStart = Carbon::create($year, 1, 1)->startOfDay();
        $yearEnd = Carbon::create($year, 12, 31)->endOfDay();
        $orders = Pesanan::with(['detail.katalog.kategori', 'pelanggan'])
            ->whereBetween('tanggal_masuk', [$yearStart->toDateString(), $yearEnd->toDateString()])
            ->get();
        $cash = TransaksiKas::with('alokasi')->where('status_verifikasi', 'approved')
            ->whereBetween('tanggal_transaksi', [$yearStart->toDateString(), $yearEnd->toDateString()])
            ->get();
        $hpp = PesananHppRealisasi::whereIn('sumber_data', ['realisasi', 'realisasi_kas'])
            ->whereBetween('created_at', [$yearStart, $yearEnd])->get();
        $orderIds = $orders->pluck('id');
        $orderEstimates = PesananHppRealisasi::whereIn('pesanan_id', $orderIds)
            ->where('sumber_data', 'estimasi')->get();
        $orderActuals = PesananHppRealisasi::whereIn('pesanan_id', $orderIds)
            ->whereIn('sumber_data', ['realisasi', 'realisasi_kas'])->get();
        $monthly = [];

        for ($month = 1; $month <= 12; $month++) {
            $start = Carbon::create($year, $month, 1)->startOfDay();
            $end = $start->copy()->endOfMonth();
            $monthOrders = $orders->filter(fn ($order) => $order->tanggal_masuk->between($start, $end));
            $monthCash = $cash->filter(fn ($entry) => $entry->tanggal_transaksi->between($start, $end));
            $monthHpp = $hpp->filter(fn ($entry) => $entry->created_at->between($start, $end));
            $monthEstimates = $orderEstimates->whereIn('pesanan_id', $monthOrders->pluck('id'));
            $unallocatedExpenses = $monthCash->filter(fn ($entry) => $entry->jenis_kas === 'keluar' && $entry->alokasi->isEmpty());
            $incoming = $monthCash->where('jenis_kas', 'masuk')->sum('nominal');
            $outgoing = $monthCash->where('jenis_kas', 'keluar')->sum('nominal');
            $productionHpp = $monthHpp->where('kelompok_biaya', 'produksi')->sum('nominal_aktual')
                + $unallocatedExpenses->where('kelompok_biaya', 'produksi')->sum('nominal');
            $opex = $monthHpp->where('kelompok_biaya', 'opex')->sum('nominal_aktual')
                + $unallocatedExpenses->where('kelompok_biaya', 'opex')->sum('nominal');
            $gross = $monthOrders->sum('subtotal_harga');
            $net = $monthOrders->sum('total_tagihan');
            $opening = $this->cashBalancesThrough($start->copy()->subDay()->toDateString())['total'];
            $profit = $net - $productionHpp - $opex;
            $segments = $this->segmentBreakdown($monthOrders, $monthHpp);
            $freeGarmentHpp = $monthOrders->sum(fn ($order) => $order->detail->sum(
                fn ($detail) => (float) $detail->hpp_kain_snapshot * (int) $detail->qty_free
            ));

            $monthly[] = [
                'bulan' => $start->format('Y-m'),
                'jumlah_nota' => $monthOrders->count(),
                'qty_bayar' => $monthOrders->sum('total_qty_bayar'),
                'qty_free' => $monthOrders->sum('total_qty_free'),
                'qty_produksi' => $monthOrders->sum('total_qty_produksi'),
                'omzet_kotor' => $gross,
                'total_diskon' => max(0, $gross - $net),
                'subsidi_promo' => max(0, $gross - $net) + $freeGarmentHpp,
                'omzet_bersih' => $net,
                'kas_masuk' => $incoming,
                'kas_keluar' => $outgoing,
                'hpp_produksi_realisasi' => $productionHpp,
                'opex_realisasi' => $opex,
                'hpp_estimasi' => $monthEstimates->sum('nominal_estimasi'),
                'selisih_hpp' => $monthEstimates->sum('nominal_estimasi') - $productionHpp - $opex,
                'saldo_awal' => $opening,
                'saldo_akhir' => $opening + $incoming - $outgoing,
                'laba_bersih' => $profit,
                'margin_bersih_persen' => $net > 0 ? round($profit / $net * 100, 2) : 0,
                'segmen' => $segments,
            ];
        }

        $net = $orders->sum('total_tagihan');
        $unallocatedExpenses = $cash->filter(fn ($entry) => $entry->jenis_kas === 'keluar' && $entry->alokasi->isEmpty());
        $productionTotal = $hpp->where('kelompok_biaya', 'produksi')->sum('nominal_aktual')
            + $unallocatedExpenses->where('kelompok_biaya', 'produksi')->sum('nominal');
        $opexTotal = $hpp->where('kelompok_biaya', 'opex')->sum('nominal_aktual')
            + $unallocatedExpenses->where('kelompok_biaya', 'opex')->sum('nominal');
        $previousNet = Pesanan::whereBetween('tanggal_masuk', [
            Carbon::create($year - 1, 1, 1)->toDateString(),
            Carbon::create($year - 1, 12, 31)->toDateString(),
        ])->sum('total_tagihan');
        $closed = $orders->filter(fn ($order) => $order->selesai_pada !== null);
        $onTime = $closed->filter(fn ($order) => $order->deadline_selesai
            && $order->selesai_pada->toDateString() <= $order->deadline_selesai->toDateString())->count();
        $topCustomers = $orders->groupBy('pelanggan_id')->map(fn (Collection $customerOrders) => [
            'pelanggan' => $customerOrders->first()->pelanggan?->nama_pelanggan ?? 'Pelanggan',
            'jumlah_nota' => $customerOrders->count(),
            'omzet_bersih' => $customerOrders->sum('total_tagihan'),
        ])->sortByDesc('omzet_bersih')->take(10)->values();
        $cashByCategory = $cash->where('jenis_kas', 'keluar')->groupBy('kategori_kas')
            ->map(fn (Collection $rows, $category) => [
                'kategori' => $category, 'nominal' => $rows->sum('nominal'),
            ])->values();
        $yearSegments = $this->segmentBreakdown($orders, $hpp);
        $freeGarmentHpp = $orders->sum(fn ($order) => $order->detail->sum(
            fn ($detail) => (float) $detail->hpp_kain_snapshot * (int) $detail->qty_free
        ));
        $estimatedByOrder = $orderEstimates->groupBy('pesanan_id');
        $actualByOrder = $orderActuals->groupBy('pesanan_id');
        $perOrderHpp = $orders->map(function ($order) use ($estimatedByOrder, $actualByOrder) {
            $estimated = $estimatedByOrder->get($order->id, collect())->sum('nominal_estimasi');
            $actual = $actualByOrder->get($order->id, collect())->sum('nominal_aktual');

            return [
                'kode_nota' => $order->kode_nota,
                'pelanggan' => $order->pelanggan?->nama_pelanggan,
                'estimasi' => $estimated,
                'realisasi' => $actual,
                'selisih' => $actual - $estimated,
                'selisih_persen' => $estimated > 0 ? round(($actual - $estimated) / $estimated * 100, 2) : null,
            ];
        });
        $peakMonth = collect($monthly)->sortByDesc('omzet_bersih')->first();
        $lowMonth = collect($monthly)->where('omzet_bersih', '>', 0)->sortBy('omzet_bersih')->first();
        $spks = SpkProduksi::whereIn('pesanan_id', $orders->pluck('id'))
            ->get(['id', 'versi_spk']);
        $staffIds = User::whereIn('role', ['kepala_produksi', 'operator'])
            ->where('is_active', true)->pluck('id');
        $latestVersions = $spks->pluck('versi_spk', 'id');
        $latestReads = $spks->isEmpty() ? collect() : LogBacaSpk::whereIn('spk_id', $spks->pluck('id'))
            ->whereIn('user_id', $staffIds)->get()
            ->filter(fn ($read) => (int) $latestVersions[$read->spk_id] === (int) $read->versi_spk);
        $expectedReads = $spks->count() * $staffIds->count();
        $spksWithUnread = $spks->filter(fn ($spk) => $latestReads->where('spk_id', $spk->id)->count() < $staffIds->count())->count();

        return response()->json([
            'tahun' => $year,
            'ringkasan' => [
                'jumlah_nota' => $orders->count(),
                'omzet_bersih' => $net,
                'kas_masuk' => $cash->where('jenis_kas', 'masuk')->sum('nominal'),
                'kas_keluar' => $cash->where('jenis_kas', 'keluar')->sum('nominal'),
                'saldo_bersih' => $this->cashBalancesThrough($yearEnd->toDateString())['total'],
                'saldo_tunai' => $this->cashBalancesThrough($yearEnd->toDateString())['tunai'],
                'saldo_transfer' => $this->cashBalancesThrough($yearEnd->toDateString())['transfer'],
                'hpp_produksi_realisasi' => $productionTotal,
                'opex_realisasi' => $opexTotal,
                'hpp_estimasi' => $orderEstimates->sum('nominal_estimasi'),
                'selisih_hpp' => $productionTotal + $opexTotal - $orderEstimates->sum('nominal_estimasi'),
                'laba_bersih' => $net - $productionTotal - $opexTotal,
                'margin_bersih_persen' => $net > 0 ? round(($net - $productionTotal - $opexTotal) / $net * 100, 2) : 0,
                'subsidi_promo' => max(0, $orders->sum('subtotal_harga') - $net) + $freeGarmentHpp,
                'pertumbuhan_yoy_persen' => $previousNet > 0 ? round(($net - $previousNet) / $previousNet * 100, 2) : null,
                'qty_bayar' => $orders->sum('total_qty_bayar'),
                'qty_free' => $orders->sum('total_qty_free'),
                'qty_produksi' => $orders->sum('total_qty_produksi'),
                'on_time_delivery_persen' => $closed->isNotEmpty() ? round($onTime / $closed->count() * 100, 2) : 0,
                'spk_baca_kepatuhan_persen' => $expectedReads > 0 ? round($latestReads->count() / $expectedReads * 100, 2) : 100,
                'spk_dengan_revisi_belum_dibaca' => $spksWithUnread,
                'peak_season' => $peakMonth ? ['bulan' => $peakMonth['bulan'], 'omzet_bersih' => $peakMonth['omzet_bersih']] : null,
                'low_season' => $lowMonth ? ['bulan' => $lowMonth['bulan'], 'omzet_bersih' => $lowMonth['omzet_bersih']] : null,
                'pesanan_deadline_h2' => Pesanan::whereNotIn('status_pesanan', ['selesai', 'dibatalkan'])
                    ->whereBetween('deadline_selesai', [today()->toDateString(), today()->addDays(2)->toDateString()])
                    ->count(),
            ],
            'bulanan' => $monthly,
            'grafik' => [
                'kas_masuk' => collect($monthly)->pluck('kas_masuk'),
                'kas_keluar' => collect($monthly)->pluck('kas_keluar'),
                'omzet_bersih' => collect($monthly)->pluck('omzet_bersih'),
            ],
            'pengeluaran_per_kategori' => $cashByCategory,
            'segmen' => $yearSegments,
            'hpp_per_pesanan' => $perOrderHpp,
            'piutang' => Pesanan::with('pelanggan:id,nama_pelanggan')
                ->where('sisa_tagihan', '>', 0)->orderBy('deadline_selesai')->get([
                    'id', 'kode_nota', 'pelanggan_id', 'deadline_selesai', 'total_tagihan', 'total_terbayar', 'sisa_tagihan',
                ]),
            'top_pelanggan' => $topCustomers,
            'klaim_pending' => TransaksiKas::with('pencatat:id,name')
                ->where('status_verifikasi', 'pending')->latest()->get(),
        ]);
    }

    public function dashboard(Request $request)
    {
        $summary = $this->ringkasanKeuangan($request)->getData(true);

        return response()->json([
            'omzet_bulan_ini' => $summary['ringkasan']['total_omzet_pesanan'],
            'spk_aktif' => Pesanan::whereNotIn('status_pesanan', ['selesai', 'dibatalkan'])->count(),
            'laba_bersih' => $summary['ringkasan']['estimasi_laba_bersih'],
            'mutasi_terbaru' => array_slice($summary['riwayat_kas'], 0, 5),
            'periode' => $summary['periode'],
        ]);
    }

    private function cashBalancesThrough(string $date): array
    {
        $entries = TransaksiKas::where('status_verifikasi', 'approved')
            ->whereDate('tanggal_transaksi', '<=', $date)
            ->get(['jenis_kas', 'metode_pembayaran', 'nominal']);
        $cash = 0.0;
        $transfer = 0.0;
        foreach ($entries as $entry) {
            $amount = (float) $entry->nominal * ($entry->jenis_kas === 'masuk' ? 1 : -1);
            if ($entry->metode_pembayaran === 'tunai') {
                $cash += $amount;
            } else {
                $transfer += $amount;
            }
        }

        return ['tunai' => $cash, 'transfer' => $transfer, 'total' => $cash + $transfer];
    }

    private function segmentBreakdown(Collection $orders, Collection $hpp): array
    {
        $segments = [
            'full_order' => ['qty_bayar' => 0, 'qty_free' => 0, 'qty_produksi' => 0, 'omzet_bersih' => 0.0, 'hpp_produksi' => 0.0, 'opex' => 0.0],
            'maklun' => ['qty_bayar' => 0, 'qty_free' => 0, 'qty_produksi' => 0, 'omzet_bersih' => 0.0, 'hpp_produksi' => 0.0, 'opex' => 0.0],
        ];

        foreach ($orders as $order) {
            $lineTotals = $order->detail->sum(fn ($detail) => (float) $detail->subtotal_item);
            $allocationWeights = ['full_order' => 0.0, 'maklun' => 0.0];
            foreach ($order->detail as $detail) {
                $key = $detail->katalog?->kategori?->butuh_kain_ukuran === false ? 'maklun' : 'full_order';
                $lineValue = (float) $detail->subtotal_item;
                $noteDiscount = max(0, $lineTotals - (float) $order->total_tagihan);
                $netLine = $lineTotals > 0
                    ? max(0, $lineValue - $noteDiscount * $lineValue / $lineTotals)
                    : 0;
                $segments[$key]['qty_bayar'] += (int) ($detail->qty_bayar ?: $detail->qty);
                $segments[$key]['qty_free'] += (int) $detail->qty_free;
                $segments[$key]['qty_produksi'] += (int) ($detail->qty_produksi ?: $detail->qty);
                $segments[$key]['omzet_bersih'] += $netLine;
                $allocationWeights[$key] += (int) ($detail->qty_produksi ?: $detail->qty);
            }
            $totalWeight = array_sum($allocationWeights);
            if ($totalWeight < 1) {
                continue;
            }
            $orderHpp = $hpp->where('pesanan_id', $order->id);
            foreach ($allocationWeights as $key => $weight) {
                if ($weight < 1) {
                    continue;
                }
                $share = $weight / $totalWeight;
                $segments[$key]['hpp_produksi'] += $orderHpp->where('kelompok_biaya', 'produksi')->sum('nominal_aktual') * $share;
                $segments[$key]['opex'] += $orderHpp->where('kelompok_biaya', 'opex')->sum('nominal_aktual') * $share;
            }
        }

        foreach ($segments as &$segment) {
            $segment['laba_bersih'] = $segment['omzet_bersih'] - $segment['hpp_produksi'] - $segment['opex'];
            $segment['margin_bersih_persen'] = $segment['omzet_bersih'] > 0
                ? round($segment['laba_bersih'] / $segment['omzet_bersih'] * 100, 2)
                : 0;
        }
        unset($segment);

        return $segments;
    }
}
