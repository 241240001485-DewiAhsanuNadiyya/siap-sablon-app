<?php

namespace Tests\Feature;

use App\Models\KatalogHarga;
use App\Models\MasterTahapanProduksi;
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
        ])
            ->assertOk()
            ->assertJsonPath('data.status_spk', 'berjalan');

        $this->assertDatabaseHas('spk_tahapan_log', [
            'id' => $tahapan->id,
            'status' => 'proses',
            'operator_id' => $operator->id,
        ]);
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
