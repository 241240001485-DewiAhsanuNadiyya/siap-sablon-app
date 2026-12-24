<?php

namespace Tests\Feature;

use App\Models\KatalogHarga;
use App\Models\AturanLoyalty;
use App\Models\MasterTahapanProduksi;
use App\Models\MutasiPoin;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\SpkProduksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BusinessApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->owner = User::where('role', 'owner')->firstOrFail();
        Sanctum::actingAs($this->owner);
    }

    public function test_order_creation_records_details_and_initial_payment(): void
    {
        $pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'Pelanggan Uji',
            'no_whatsapp' => '081234567890',
        ]);
        $katalog = KatalogHarga::with('kategori')->firstOrFail();

        $response = $this->postJson('/api/pesanan', [
            'pelanggan_id' => $pelanggan->id,
            'tanggal_masuk' => today()->toDateString(),
            'deadline_selesai' => today()->addDays(7)->toDateString(),
            'nominal_dp' => 10000,
            'metode_bayar' => 'tunai',
            'items' => [
                [
                    'katalog_id' => $katalog->id,
                    'qty' => 12,
                    'jumlah_warna' => 2,
                    'jumlah_sisi' => 1,
                ],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status_pembayaran', 'dp')
            ->assertJsonPath('data.total_terbayar', '10000.00');

        $this->assertDatabaseHas('pesanan', [
            'pelanggan_id' => $pelanggan->id,
            'status_pembayaran' => 'dp',
            'sisa_tagihan' => ((float) $katalog->harga_jual * 12) - 10000,
        ]);
        $this->assertDatabaseHas('pembayaran', [
            'jenis_bayar' => 'dp',
            'nominal' => 10000,
        ]);
        $this->assertDatabaseHas('transaksi_kas', [
            'jenis_kas' => 'masuk',
            'nominal' => 10000,
        ]);
        $this->assertDatabaseHas('spk_produksi', ['pesanan_id' => $response->json('data.id')]);
    }

    public function test_order_index_returns_existing_relationships(): void
    {
        $pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'Pelanggan Daftar',
            'no_whatsapp' => '081234567891',
        ]);
        $this->buatPesanan($pelanggan);

        $this->getJson('/api/pesanan')
            ->assertOk()
            ->assertJsonPath('data.0.pelanggan.nama_pelanggan', $pelanggan->nama_pelanggan)
            ->assertJsonStructure(['data' => [['spk', 'detail']]]);
    }

    public function test_spk_stage_can_be_updated_using_database_status_values(): void
    {
        $pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'Pelanggan SPK',
            'no_whatsapp' => '081234567892',
        ]);
        $pesanan = $this->buatPesanan($pelanggan);
        $spk = SpkProduksi::with('tahapanLog')->where('pesanan_id', $pesanan->id)->firstOrFail();
        $tahapan = $spk->tahapanLog->firstOrFail();
        $operator = User::where('role', 'operator')->firstOrFail();
        Sanctum::actingAs($operator);

        $this->postJson("/api/spk/{$spk->id}/tahapan", [
            'tahapan_id' => $tahapan->tahapan_id,
            'status' => 'proses',
        ])->assertForbidden();

        $kepala = User::where('role', 'kepala_produksi')->firstOrFail();
        Sanctum::actingAs($kepala);
        $this->postJson("/api/spk/{$spk->id}/tahapan", [
            'tahapan_id' => $tahapan->tahapan_id,
            'status' => 'proses',
        ])
            ->assertOk()
            ->assertJsonPath('data.status_spk', 'berjalan');

        $this->assertDatabaseHas('spk_tahapan_log', [
            'id' => $tahapan->id,
            'status' => 'proses',
            'operator_id' => $kepala->id,
        ]);
        $this->assertDatabaseHas('log_progres_spk', [
            'spk_id' => $spk->id,
            'status_sebelum' => 'belum',
            'status_sesudah' => 'proses',
        ]);
    }

    public function test_multi_article_orders_allow_manual_free_qty_and_share_spk_sequence(): void
    {
        $customer = Pelanggan::create([
            'nama_pelanggan' => 'Pelanggan Multi Artikel',
            'no_whatsapp' => '081234567899',
        ]);
        $garment = KatalogHarga::whereHas('kategori', fn ($query) => $query->where('butuh_kain_ukuran', true))
            ->firstOrFail();
        $maklun = KatalogHarga::whereHas('kategori', fn ($query) => $query->where('butuh_kain_ukuran', false))
            ->firstOrFail();

        $response = $this->postJson('/api/pesanan', [
            'pelanggan_id' => $customer->id,
            'tanggal_masuk' => today()->toDateString(),
            'deadline_selesai' => today()->addDays(7)->toDateString(),
            'items' => [
                ['katalog_id' => $garment->id, 'qty_bayar' => 3, 'qty_free' => 2],
                ['katalog_id' => $maklun->id, 'qty_bayar' => 4, 'qty_free' => 1],
            ],
        ])->assertCreated();

        $order = Pesanan::with('detail', 'spk')->findOrFail($response->json('data.id'));
        $this->assertSame(7, $order->total_qty_bayar);
        $this->assertSame(3, $order->total_qty_free);
        $this->assertSame(10, $order->total_qty_produksi);
        $this->assertCount(2, $order->spk);
        $this->assertSame(
            substr($order->spk[0]->nomor_spk, 0, -1),
            substr($order->spk[1]->nomor_spk, 0, -1)
        );
        $this->assertSame(3, $order->spk[0]->detail->qty_free + $order->spk[1]->detail->qty_free);
        $this->assertDatabaseHas('pesanan_hpp_realisasi', [
            'pesanan_id' => $order->id,
            'nama_komponen_snapshot' => 'HPP Kain',
            'nominal_estimasi' => (float) $garment->hpp_kain * 5,
        ]);
        $this->assertFalse(AturanLoyalty::firstOrFail()->is_active);
    }

    public function test_master_catalog_matrix_cannot_update_an_item_from_another_category(): void
    {
        $garment = KatalogHarga::whereHas('kategori', fn ($query) => $query->where('butuh_kain_ukuran', true))
            ->firstOrFail();
        $maklun = KatalogHarga::whereHas('kategori', fn ($query) => $query->where('butuh_kain_ukuran', false))
            ->firstOrFail();

        $this->postJson('/api/master-data/katalog-harga/matrix', [
            'kategori_id' => $garment->kategori_id,
            'items' => [[
                'id' => $maklun->id,
                'jenis_kain' => $garment->jenis_kain,
                'model_lengan' => $garment->model_lengan,
                'ukuran' => $garment->ukuran,
                'harga_jual' => 1,
                'hpp_kain' => 0,
            ]],
        ])->assertNotFound();

        $this->assertDatabaseHas('katalog_harga', [
            'id' => $maklun->id,
            'harga_jual' => $maklun->harga_jual,
        ]);
    }

    public function test_pending_spending_claim_is_excluded_until_owner_approves_it(): void
    {
        $head = User::where('role', 'kepala_produksi')->firstOrFail();
        $this->assertTrue(Hash::check('1234', $head->pin));
        Sanctum::actingAs($head);
        $claim = $this->postJson('/api/klaim-belanja', [
            'pin' => '1234',
            'nominal' => 125000,
            'tanggal_transaksi' => today()->toDateString(),
            'keterangan' => 'Pembelian bahan untuk workshop',
        ])->assertCreated()->json('data');

        Sanctum::actingAs($this->owner);
        $this->getJson('/api/laporan/keuangan?bulan=' . now()->format('Y-m'))
            ->assertOk()
            ->assertJsonPath('ringkasan.total_pengeluaran_kas', 0)
            ->assertJsonPath('ringkasan.jumlah_klaim_pending', 1);

        $this->postJson("/api/klaim-belanja/{$claim['id']}/verifikasi", [
            'status_verifikasi' => 'approved',
            'kategori_kas' => 'Bahan Produksi',
            'metode_pembayaran' => 'tunai',
            'kelompok_biaya' => 'opex',
        ])->assertOk();

        $this->getJson('/api/laporan/keuangan?bulan=' . now()->format('Y-m'))
            ->assertOk()
            ->assertJsonPath('ringkasan.total_pengeluaran_kas', 125000)
            ->assertJsonPath('ringkasan.total_opex_aktual', 125000)
            ->assertJsonPath('ringkasan.jumlah_klaim_pending', 0);
    }

    public function test_hpp_simulation_uses_catalog_price_and_current_tariffs(): void
    {
        $catalog = KatalogHarga::whereHas('kategori', fn ($query) => $query->where('butuh_kain_ukuran', true))
            ->firstOrFail();

        $this->postJson('/api/kalkulator-hpp/simulasi', [
            'qty' => 2,
            'katalog_id' => $catalog->id,
            'jumlah_warna' => 3,
            'jumlah_sisi' => 1,
        ])->assertOk()
            ->assertJsonPath('data.harga_jual_per_pcs', (int) $catalog->harga_jual)
            ->assertJsonPath('data.biaya_tambahan', 6000)
            ->assertJsonPath('data.omzet', (int) $catalog->harga_jual * 2 + 6000);
    }

    public function test_annual_report_returns_all_twelve_months(): void
    {
        $this->getJson('/api/laporan/tahunan?tahun=' . now()->year)
            ->assertOk()
            ->assertJsonCount(12, 'bulanan')
            ->assertJsonStructure([
                'ringkasan' => ['qty_bayar', 'qty_free', 'qty_produksi', 'on_time_delivery_persen'],
                'grafik' => ['kas_masuk', 'kas_keluar', 'omzet_bersih'],
            ]);
    }

    public function test_referral_customer_points_can_be_redeemed_for_an_order(): void
    {
        AturanLoyalty::firstOrFail()->update([
            'is_active' => true,
            'syarat_minimal_qty' => 1,
            'nominal_per_poin' => 10000,
            'nilai_tukar_per_poin' => 1000,
            'masa_berlaku_hari' => 365,
        ]);
        $customer = Pelanggan::create(['nama_pelanggan' => 'Pelanggan Baru']);
        $referrer = Pelanggan::create([
            'nama_pelanggan' => 'Pemberi Referral',
            'no_whatsapp' => '081234567887',
        ]);
        MutasiPoin::create([
            'pelanggan_id' => $referrer->id,
            'jenis_mutasi' => 'dapat',
            'jumlah_poin' => 5,
            'keterangan' => 'Saldo awal uji',
        ]);
        $catalog = KatalogHarga::whereHas('kategori', fn ($query) => $query->where('butuh_kain_ukuran', false))
            ->firstOrFail();

        $response = $this->postJson('/api/pesanan', [
            'pelanggan_id' => $customer->id,
            'tanggal_masuk' => today()->toDateString(),
            'deadline_selesai' => today()->addDays(7)->toDateString(),
            'referral_no_whatsapp' => $referrer->no_whatsapp,
            'poin_ditukar' => 2,
            'items' => [['katalog_id' => $catalog->id, 'qty_bayar' => 2]],
        ])->assertCreated();

        $order = Pesanan::findOrFail($response->json('data.id'));
        $this->assertSame(2000.0, (float) $order->nominal_diskon_poin);
        $this->assertDatabaseHas('mutasi_poin', [
            'pesanan_id' => $order->id,
            'pelanggan_id' => $referrer->id,
            'jenis_mutasi' => 'tukar',
            'jumlah_poin' => 2,
        ]);
        $this->assertSame(3, app(\App\Services\LoyaltyService::class)->availablePoints($referrer));
    }

    public function test_production_queue_does_not_expose_order_pricing_to_staff(): void
    {
        $customer = Pelanggan::create(['nama_pelanggan' => 'Pelanggan Privat']);
        $this->buatPesanan($customer);
        Sanctum::actingAs(User::where('role', 'operator')->firstOrFail());

        $this->getJson('/api/spk')
            ->assertOk()
            ->assertJsonMissingPath('data.0.pesanan.total_tagihan')
            ->assertJsonMissingPath('data.0.detail.katalog.harga_jual')
            ->assertJsonPath('data.0.pesanan.pelanggan.nama_pelanggan', 'Pelanggan Privat');
    }

    public function test_public_tracking_returns_balance_and_points_without_internal_prices(): void
    {
        $customer = Pelanggan::create(['nama_pelanggan' => 'Pelanggan Pelacakan']);
        $order = $this->buatPesanan($customer);

        $this->getJson("/api/p/{$order->token_lacak}")
            ->assertOk()
            ->assertJsonPath('sisa_tagihan', '65000.00')
            ->assertJsonPath('saldo_poin_aktif', 0)
            ->assertJsonStructure(['poin_pesanan', 'produksi' => [['tahapan']]])
            ->assertJsonMissingPath('items.0.katalog.harga_jual');
    }

    public function test_deactivated_staff_token_cannot_read_production_queue(): void
    {
        $operator = User::where('role', 'operator')->firstOrFail();
        $operator->update(['is_active' => false]);
        Sanctum::actingAs($operator);

        $this->getJson('/api/spk')->assertUnauthorized();
    }

    public function test_payment_endpoint_rejects_overpayment_and_records_valid_payment(): void
    {
        $pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'Pelanggan Pembayaran',
            'no_whatsapp' => '081234567893',
        ]);
        $pesanan = $this->buatPesanan($pelanggan);

        $this->postJson("/api/pesanan/{$pesanan->id}/pembayaran", [
            'jenis_bayar' => 'pelunasan',
            'metode_bayar' => 'tunai',
            'nominal' => 65001,
        ])->assertUnprocessable();

        $this->postJson("/api/pesanan/{$pesanan->id}/pembayaran", [
            'jenis_bayar' => 'pelunasan',
            'metode_bayar' => 'tunai',
            'nominal' => 65000,
        ])->assertCreated()
            ->assertJsonPath('status_pembayaran', 'lunas');

        $this->assertDatabaseHas('pesanan', [
            'id' => $pesanan->id,
            'status_pembayaran' => 'lunas',
            'sisa_tagihan' => 0,
        ]);
    }

    public function test_finance_report_and_expense_endpoint_use_cash_schema(): void
    {
        $this->postJson('/api/laporan/pengeluaran', [
            'kategori' => 'Operasional Workshop',
            'nominal' => 150000,
            'tanggal_transaksi' => today()->toDateString(),
            'keterangan' => 'Pembelian bahan uji',
        ])->assertCreated();

        $this->getJson('/api/laporan/keuangan?bulan=' . now()->format('Y-m'))
            ->assertOk()
            ->assertJsonPath('ringkasan.total_pengeluaran_kas', 150000)
            ->assertJsonPath('riwayat_kas.0.jenis_kas', 'keluar');
    }

    public function test_customer_can_be_created_without_a_whatsapp_number(): void
    {
        $this->postJson('/api/pelanggan', ['nama_pelanggan' => 'Tanpa WhatsApp'])
            ->assertCreated()
            ->assertJsonPath('data.no_whatsapp', null);
    }

    public function test_office_login_accepts_username_or_email_and_issues_a_token(): void
    {
        $this->owner->forceFill(['password' => Hash::make('correct-horse-battery-staple')])->save();

        $this->postJson('/api/auth/login', [
            'username' => $this->owner->username,
            'password' => 'wrong-password',
        ])->assertUnauthorized();

        $this->postJson('/api/auth/login', [
            'username' => $this->owner->username,
            'password' => 'correct-horse-battery-staple',
        ])
            ->assertOk()
            ->assertJsonPath('user.email', $this->owner->email)
            ->assertJsonPath('user.username', $this->owner->username)
            ->assertJsonStructure(['token']);

        $this->postJson('/api/auth/login', [
            'username' => $this->owner->email,
            'password' => 'correct-horse-battery-staple',
        ])->assertOk();
    }

    private function buatPesanan(Pelanggan $pelanggan)
    {
        $katalog = KatalogHarga::firstOrFail();

        $pesanan = Pesanan::create([
            'token_lacak' => Str::random(48),
            'pelanggan_id' => $pelanggan->id,
            'user_id' => $this->owner->id,
            'tanggal_masuk' => today(),
            'deadline_selesai' => today()->addDays(7),
            'subtotal_harga' => 65000,
            'total_tagihan' => 65000,
            'total_terbayar' => 0,
            'sisa_tagihan' => 65000,
            'status_pembayaran' => 'belum_bayar',
            'status_pesanan' => 'menunggu_dp',
        ]);
        $pesanan->detail()->create([
            'katalog_id' => $katalog->id,
            'nama_artikel' => 'Item Uji',
            'qty' => 1,
            'harga_dasar_satuan' => 65000,
            'harga_akhir_satuan' => 65000,
            'subtotal_item' => 65000,
        ]);

        $spk = $pesanan->spk()->create([
            'nomor_spk' => 'SPK-TEST-' . $pesanan->id,
            'status_spk' => 'antrean',
        ]);

        MasterTahapanProduksi::where('is_active', true)
            ->orderBy('urutan')
            ->get()
            ->each(fn ($stage) => $spk->tahapanLog()->create([
                'tahapan_id' => $stage->id,
            ]));

        return $pesanan;
    }
}
