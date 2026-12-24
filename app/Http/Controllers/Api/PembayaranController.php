<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Services\PesananPaymentService;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PembayaranController extends Controller
{
    public function store(
        Request $request,
        int $id,
        PesananPaymentService $paymentService,
        LoyaltyService $loyaltyService
    )
    {
        $validated = $request->validate([
            'jenis_bayar' => 'required|in:dp,cicilan,pelunasan',
            'metode_bayar' => 'required|in:tunai,transfer_bca,transfer_bri,qris',
            'nominal' => 'required|numeric|min:1',
        ]);

        return DB::transaction(function () use ($validated, $id, $request, $paymentService, $loyaltyService) {
            $pesanan = Pesanan::whereKey($id)->lockForUpdate()->firstOrFail();
            $pembayaran = $paymentService->catat($pesanan, $request->user(), $validated);
            $loyaltyService->awardIfEligible($pesanan);

            return response()->json([
                'message' => 'Pembayaran berhasil dicatat.',
                'data' => $pembayaran,
                'status_pembayaran' => $pesanan->fresh()->status_pembayaran,
            ], 201);
        });
    }
}
