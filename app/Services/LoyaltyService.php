<?php

namespace App\Services;

use App\Models\AturanLoyalty;
use App\Models\MutasiPoin;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoyaltyService
{
    public function availablePoints(Pelanggan $customer): int
    {
        $this->expirePoints($customer);

        return (int) MutasiPoin::where('pelanggan_id', $customer->id)
            ->where('jenis_mutasi', 'dapat')
            ->where(function ($query) {
                $query->whereNull('kadaluarsa_pada')->orWhere('kadaluarsa_pada', '>', now());
            })
            ->get()
            ->sum(fn (MutasiPoin $grant) => max(
                0,
                $grant->jumlah_poin - $grant->mutasiTurunan()->sum('jumlah_poin')
            ));
    }

    public function redeem(Pelanggan $customer, Pesanan $order, int $points): float
    {
        if ($points < 1) {
            return 0;
        }
        $rule = $this->activeRule();
        if (!$rule) {
            throw ValidationException::withMessages(['poin_ditukar' => 'Aturan loyalty belum aktif atau belum lengkap.']);
        }

        $customer = Pelanggan::whereKey($customer->id)->lockForUpdate()->firstOrFail();
        if ($points > $this->availablePoints($customer)) {
            throw ValidationException::withMessages(['poin_ditukar' => 'Saldo poin aktif tidak mencukupi.']);
        }
        $discount = $points * (float) $rule->nilai_tukar_per_poin;
        if ($discount > (float) $order->subtotal_harga) {
            throw ValidationException::withMessages(['poin_ditukar' => 'Nilai potongan poin melebihi subtotal pesanan.']);
        }

        $remaining = $points;
        $grants = MutasiPoin::where('pelanggan_id', $customer->id)
            ->where('jenis_mutasi', 'dapat')
            ->where(function ($query) {
                $query->whereNull('kadaluarsa_pada')->orWhere('kadaluarsa_pada', '>', now());
            })
            ->orderBy('created_at')->orderBy('id')->lockForUpdate()->get();
        foreach ($grants as $grant) {
            $available = max(0, $grant->jumlah_poin - $grant->mutasiTurunan()->sum('jumlah_poin'));
            $used = min($remaining, $available);
            if ($used < 1) {
                continue;
            }
            MutasiPoin::create([
                'pelanggan_id' => $customer->id,
                'pesanan_id' => $order->id,
                'mutasi_asal_id' => $grant->id,
                'jenis_mutasi' => 'tukar',
                'jumlah_poin' => $used,
                'keterangan' => 'Penukaran poin untuk ' . $order->kode_nota,
            ]);
            $remaining -= $used;
            if ($remaining === 0) {
                break;
            }
        }

        $order->update(['poin_ditukar' => $points, 'nominal_diskon_poin' => $discount]);
        $this->refreshCustomerBalance($customer);

        return $discount;
    }

    public function awardIfEligible(Pesanan $order): void
    {
        $order = Pesanan::with('pelanggan')->whereKey($order->id)->lockForUpdate()->firstOrFail();
        if ($order->status_pesanan !== 'selesai'
            || $order->status_pembayaran !== 'lunas'
            || $order->poin_rewarded_at) {
            return;
        }
        $rule = $this->activeRule();
        if (!$rule || $order->total_qty_bayar < $rule->syarat_minimal_qty) {
            return;
        }

        $points = (int) floor((float) $order->total_tagihan / (float) $rule->nominal_per_poin);
        if ($points < 1) {
            return;
        }
        $expiresAt = now()->addDays($rule->masa_berlaku_hari);
        MutasiPoin::create([
            'pelanggan_id' => $order->pelanggan_id,
            'pesanan_id' => $order->id,
            'jenis_mutasi' => 'dapat',
            'jumlah_poin' => $points,
            'kadaluarsa_pada' => $expiresAt,
            'keterangan' => 'Poin pesanan selesai ' . $order->kode_nota,
        ]);
        $order->update(['poin_rewarded_at' => now()]);
        $this->refreshCustomerBalance($order->pelanggan);
    }

    private function activeRule(): ?AturanLoyalty
    {
        $rule = AturanLoyalty::where('is_active', true)->first();

        return $rule && $rule->isConfigured() ? $rule : null;
    }

    private function expirePoints(Pelanggan $customer): void
    {
        DB::transaction(function () use ($customer) {
            $grants = MutasiPoin::where('pelanggan_id', $customer->id)
                ->where('jenis_mutasi', 'dapat')
                ->whereNotNull('kadaluarsa_pada')
                ->where('kadaluarsa_pada', '<=', now())
                ->lockForUpdate()->get();
            foreach ($grants as $grant) {
                if ($grant->mutasiTurunan()->where('jenis_mutasi', 'hangus')->exists()) {
                    continue;
                }
                $remaining = max(0, $grant->jumlah_poin - $grant->mutasiTurunan()->sum('jumlah_poin'));
                if ($remaining > 0) {
                    MutasiPoin::create([
                        'pelanggan_id' => $customer->id,
                        'mutasi_asal_id' => $grant->id,
                        'jenis_mutasi' => 'hangus',
                        'jumlah_poin' => $remaining,
                        'keterangan' => 'Poin kedaluwarsa',
                    ]);
                }
            }
        });
        $this->refreshCustomerBalance($customer);
    }

    private function refreshCustomerBalance(Pelanggan $customer): void
    {
        $balance = (int) MutasiPoin::where('pelanggan_id', $customer->id)
            ->where('jenis_mutasi', 'dapat')
            ->get()
            ->sum(fn (MutasiPoin $grant) => max(
                0,
                $grant->jumlah_poin - $grant->mutasiTurunan()->sum('jumlah_poin')
            ));
        $expiry = MutasiPoin::where('pelanggan_id', $customer->id)
            ->where('jenis_mutasi', 'dapat')
            ->where('kadaluarsa_pada', '>', now())
            ->orderBy('kadaluarsa_pada')
            ->value('kadaluarsa_pada');
        $customer->update(['saldo_poin' => $balance, 'poin_kadaluarsa_pada' => $expiry]);
    }
}
