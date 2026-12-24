<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\PesananHppRealisasi;
use App\Models\TransaksiKas;
use App\Models\TransaksiKasAlokasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class KlaimBelanjaController extends Controller
{
    public function index()
    {
        return response()->json([
            'data' => TransaksiKas::with(['pencatat:id,name', 'verifikator:id,name', 'pesanan:id,kode_nota'])
                ->whereIn('status_verifikasi', ['pending', 'rejected'])
                ->latest()
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'pin' => ['required', 'regex:/^[0-9]{4}$/'],
            'nominal' => 'required|numeric|min:1',
            'tanggal_transaksi' => 'required|date',
            'keterangan' => 'required|string|max:255',
            'pesanan_id' => 'nullable|exists:pesanan,id',
            'bukti' => 'nullable|image|max:10240',
        ]);
        if (!$request->user()->pin || !Hash::check($data['pin'], $request->user()->pin)) {
            throw ValidationException::withMessages(['pin' => 'PIN konfirmasi tidak valid.']);
        }
        $receipt = $request->file('bukti')?->store('klaim-belanja', 'public');
        $claim = TransaksiKas::create([
            'user_id' => $request->user()->id,
            'pesanan_id' => $data['pesanan_id'] ?? null,
            'jenis_kas' => 'keluar',
            'metode_pembayaran' => 'tunai',
            'status_verifikasi' => 'pending',
            'claim_pin_confirmed_at' => now(),
            'kategori_kas' => 'Klaim Belanja Lapangan',
            'nominal' => $data['nominal'],
            'tanggal_transaksi' => $data['tanggal_transaksi'],
            'keterangan' => $data['keterangan'],
            'bukti_nota' => $receipt,
        ]);

        return response()->json(['message' => 'Klaim menunggu verifikasi Owner/Admin.', 'data' => $claim], 201);
    }

    public function verify(Request $request, int $id)
    {
        $data = $request->validate([
            'status_verifikasi' => 'required|in:approved,rejected',
            'kategori_kas' => 'required_if:status_verifikasi,approved|nullable|string|max:80',
            'metode_pembayaran' => 'required_if:status_verifikasi,approved|nullable|in:tunai,transfer_bca,transfer_bri,qris',
            'kelompok_biaya' => 'required_if:status_verifikasi,approved|nullable|in:produksi,opex',
        ]);

        return DB::transaction(function () use ($data, $id, $request) {
            $claim = TransaksiKas::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($claim->status_verifikasi !== 'pending') {
                throw ValidationException::withMessages(['status_verifikasi' => 'Klaim sudah diverifikasi.']);
            }
            $claim->update([
                'status_verifikasi' => $data['status_verifikasi'],
                'kategori_kas' => $data['kategori_kas'] ?? $claim->kategori_kas,
                'metode_pembayaran' => $data['metode_pembayaran'] ?? $claim->metode_pembayaran,
                'kelompok_biaya' => $data['kelompok_biaya'] ?? $claim->kelompok_biaya,
                'diverifikasi_oleh' => $request->user()->id,
                'diverifikasi_pada' => now(),
            ]);

            if ($claim->status_verifikasi === 'approved' && $claim->pesanan_id) {
                $order = Pesanan::findOrFail($claim->pesanan_id);
                $group = $data['kelompok_biaya'];
                TransaksiKasAlokasi::create([
                    'transaksi_kas_id' => $claim->id,
                    'pesanan_id' => $order->id,
                    'kelompok_biaya' => $group,
                    'qty_acuan' => max(1, $order->total_qty_produksi),
                    'nominal_alokasi' => $claim->nominal,
                ]);
                PesananHppRealisasi::create([
                    'pesanan_id' => $order->id,
                    'nama_komponen_snapshot' => $claim->kategori_kas,
                    'kelompok_biaya' => $group,
                    'sumber_data' => 'realisasi_kas',
                    'nominal_estimasi' => 0,
                    'nominal_aktual' => $claim->nominal,
                    'keterangan' => $claim->keterangan,
                ]);
            }

            return response()->json(['message' => 'Klaim berhasil diverifikasi.', 'data' => $claim->fresh()]);
        });
    }
}
