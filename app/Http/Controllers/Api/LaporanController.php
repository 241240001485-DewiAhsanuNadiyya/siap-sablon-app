<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\PesananHppRealisasi;
use App\Models\TransaksiKas;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class LaporanController extends Controller
{
    public function catatPengeluaran(Request $request)
    {
        $validated = $request->validate([
            'kategori' => 'required|string|max:80',
            'nominal' => 'required|numeric|min:100',
            'tanggal_transaksi' => 'required|date',
            'keterangan' => 'required|string|max:255',
        ]);

        $kas = TransaksiKas::create([
            'user_id' => $request->user()->id,
            'jenis_kas' => 'keluar',
            'kategori_kas' => $validated['kategori'],
            'nominal' => $validated['nominal'],
            'tanggal_transaksi' => $validated['tanggal_transaksi'],
            'keterangan' => $validated['keterangan'],
        ]);

        return response()->json([
            'message' => 'Pengeluaran kas berhasil dicatat.',
            'data' => $kas,
        ], 201);
    }

    public function ringkasanKeuangan(Request $request)
    {
        $validated = $request->validate([
            'bulan' => 'nullable|date_format:Y-m',
        ]);
        $bulan = $validated['bulan'] ?? now()->format('Y-m');
        $awalBulan = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
        $akhirBulan = $awalBulan->copy()->endOfMonth();

        $mutasiKas = TransaksiKas::with('pencatat:id,name')
            ->whereBetween('tanggal_transaksi', [$awalBulan->toDateString(), $akhirBulan->toDateString()])
            ->latest('tanggal_transaksi')
            ->get();

        $totalPemasukan = $mutasiKas->where('jenis_kas', 'masuk')->sum('nominal');
        $totalPengeluaran = $mutasiKas->where('jenis_kas', 'keluar')->sum('nominal');
        $totalOmzet = Pesanan::whereBetween('tanggal_masuk', [
            $awalBulan->toDateString(),
            $akhirBulan->toDateString(),
        ])->sum('total_tagihan');
        $hppPerKelompok = PesananHppRealisasi::whereBetween('created_at', [$awalBulan, $akhirBulan])
            ->selectRaw('kelompok_biaya, SUM(nominal_aktual) as total')
            ->groupBy('kelompok_biaya')
            ->pluck('total', 'kelompok_biaya');
        $hppProduksi = (float) ($hppPerKelompok['produksi'] ?? 0);
        $opex = (float) ($hppPerKelompok['opex'] ?? 0);

        return response()->json([
            'periode' => $bulan,
            'ringkasan' => [
                'total_pemasukan_kas' => $totalPemasukan,
                'total_pengeluaran_kas' => $totalPengeluaran,
                'saldo_kas_bersih' => $totalPemasukan - $totalPengeluaran,
                'total_omzet_pesanan' => $totalOmzet,
                'total_hpp_aktual' => $hppProduksi,
                'total_opex_aktual' => $opex,
                'estimasi_laba_kotor' => $totalOmzet - $hppProduksi,
                'estimasi_laba_bersih' => $totalOmzet - $hppProduksi - $opex,
            ],
            'riwayat_kas' => $mutasiKas,
        ]);
    }

    public function dashboard(Request $request)
    {
        $laporan = $this->ringkasanKeuangan($request)->getData(true);
        $bulan = $laporan['periode'];
        $pesananAktif = Pesanan::whereNotIn('status_pesanan', ['selesai', 'dibatalkan'])
            ->count();

        return response()->json([
            'omzet_bulan_ini' => $laporan['ringkasan']['total_omzet_pesanan'],
            'spk_aktif' => $pesananAktif,
            'laba_bersih' => $laporan['ringkasan']['estimasi_laba_kotor']
                - $laporan['ringkasan']['total_opex_aktual'],
            'mutasi_terbaru' => array_slice($laporan['riwayat_kas'], 0, 5),
            'periode' => $bulan,
        ]);
    }
}
