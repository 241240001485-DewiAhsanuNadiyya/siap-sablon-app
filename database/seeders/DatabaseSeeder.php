<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\KategoriProduk;
use App\Models\KatalogHarga;
use App\Models\AturanTarifTambahan;
use App\Models\KomponenHpp;
use App\Models\MasterTahapanProduksi;
use App\Models\AturanLoyalty;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $localAdminPassword = app()->environment('local')
            ? env('LOCAL_ADMIN_PASSWORD')
            : null;

        // 1. Akun Pengguna Awal (Owner, Admin, Kepala Produksi, Operator)
        User::insert([
            [
                'name' => 'Owner December Screen Printing',
                'username' => 'owner',
                'email' => 'owner@decembersablon.id',
                'password' => null,
                'pin' => null,
                'role' => 'owner',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Dewi Ahsanu Nadiyya (Admin)',
                'username' => 'admin',
                'email' => 'admin@decembersablon.id',
                'password' => $localAdminPassword ? Hash::make($localAdminPassword) : null,
                'pin' => null,
                'role' => 'admin',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Kepala Produksi',
                'username' => 'kepala_produksi',
                'email' => null,
                'password' => null,
                'pin' => Hash::make('1234'),
                'role' => 'kepala_produksi',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Operator Sablon 1',
                'username' => 'operator',
                'email' => null,
                'password' => null,
                'pin' => Hash::make('1111'),
                'role' => 'operator',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 2. Kategori Produk
        $kaosBiasa = KategoriProduk::create([
            'nama_kategori' => 'Kaos Biasa (Combed)',
            'butuh_kain_ukuran' => true,
            'is_active' => true,
        ]);

        $maklun = KategoriProduk::create([
            'nama_kategori' => 'Jasa Sablon Saja (Maklun)',
            'butuh_kain_ukuran' => false,
            'is_active' => true,
        ]);

        // 3. Katalog Harga Sampel
        $ukuranStandar = ['S', 'M', 'L', 'XL'];
        foreach ($ukuranStandar as $uk) {
            KatalogHarga::create([
                'kategori_id' => $kaosBiasa->id,
                'jenis_kain' => 'Cotton Combed 30s',
                'model_lengan' => 'pendek',
                'ukuran' => $uk,
                'harga_jual' => 65000,
                'hpp_kain' => 32000,
                'is_active' => true,
            ]);
            KatalogHarga::create([
                'kategori_id' => $kaosBiasa->id,
                'jenis_kain' => 'Cotton Combed 30s',
                'model_lengan' => 'panjang',
                'ukuran' => $uk,
                'harga_jual' => 72000,
                'hpp_kain' => 36000,
                'is_active' => true,
            ]);
        }

        KatalogHarga::create([
            'kategori_id' => $kaosBiasa->id,
            'jenis_kain' => 'Cotton Combed 30s',
            'model_lengan' => 'pendek',
            'ukuran' => 'XXL',
            'harga_jual' => 70000,
            'hpp_kain' => 36000,
            'is_active' => true,
        ]);

        KatalogHarga::create([
            'kategori_id' => $maklun->id,
            'nama_paket' => 'Paket Jasa Sablon Plastisol (Maklun)',
            'harga_jual' => 25000,
            'hpp_kain' => 0,
            'is_active' => true,
        ]);

        // 4. Aturan Tarif Tambahan
        AturanTarifTambahan::insert([
            [
                'nama_aturan' => 'Ekstra Warna Sablon (> 2 Warna)',
                'tipe_aturan' => 'melebihi_batas',
                'batas_gratis' => 2,
                'tarif_per_pcs' => 3000,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nama_aturan' => 'Ekstra Sisi Cetak (> 1 Sisi)',
                'tipe_aturan' => 'melebihi_batas',
                'batas_gratis' => 1,
                'tarif_per_pcs' => 5000,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nama_aturan' => 'Efek Tinta Khusus (Puff / High Density)',
                'tipe_aturan' => 'pilihan_opsional',
                'batas_gratis' => 0,
                'tarif_per_pcs' => 5000,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 5. Komponen HPP (Estimasi Biaya)
        KomponenHpp::insert([
            [
                'nama_komponen' => 'Tinta Sablon & Obat Afdruk',
                'kelompok_biaya' => 'produksi',
                'satuan_hitung' => 'per_pcs',
                'nilai_biaya' => 3500,
                'berlaku_maklun' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nama_komponen' => 'Film Kalkir & Screen',
                'kelompok_biaya' => 'produksi',
                'satuan_hitung' => 'per_artikel',
                'nilai_biaya' => 25000,
                'berlaku_maklun' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nama_komponen' => 'Upah Jahit & Obras',
                'kelompok_biaya' => 'produksi',
                'satuan_hitung' => 'per_pcs',
                'nilai_biaya' => 7500,
                'berlaku_maklun' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nama_komponen' => 'Plastik Kemasan & Hangtag',
                'kelompok_biaya' => 'produksi',
                'satuan_hitung' => 'per_pcs',
                'nilai_biaya' => 1000,
                'berlaku_maklun' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nama_komponen' => 'Alokasi Listrik & Operasional Workshop',
                'kelompok_biaya' => 'opex',
                'satuan_hitung' => 'persentase_omzet',
                'nilai_biaya' => 5.00,
                'berlaku_maklun' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 6. Master Tahapan Produksi (10 Tahap, Total Bobot = 100%)
        MasterTahapanProduksi::insert([
            [
                'urutan' => 1,
                'nama_tahapan' => 'Desain',
                'bobot_persen' => 5,
                'berlaku_maklun' => true,
                'status_publik_label' => 'Persiapan & Finalisasi Desain',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'urutan' => 2,
                'nama_tahapan' => 'Cutting Kain',
                'bobot_persen' => 10,
                'berlaku_maklun' => false,
                'status_publik_label' => 'Pemotongan Bahan Kain',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'urutan' => 3,
                'nama_tahapan' => 'Buat Film Screen / Afdruk',
                'bobot_persen' => 10,
                'berlaku_maklun' => true,
                'status_publik_label' => 'Pembuatan Film & Cetakan Screen',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'urutan' => 4,
                'nama_tahapan' => 'Sampling / Proofing',
                'bobot_persen' => 10,
                'berlaku_maklun' => true,
                'status_publik_label' => 'Proses Uji Coba Cetak (Sampling)',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'urutan' => 5,
                'nama_tahapan' => 'Cetak Masal',
                'bobot_persen' => 25,
                'berlaku_maklun' => true,
                'status_publik_label' => 'Sedang Proses Sablon Masal',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'urutan' => 6,
                'nama_tahapan' => 'Finishing Press',
                'bobot_persen' => 10,
                'berlaku_maklun' => true,
                'status_publik_label' => 'Pengeringan & Heat Press',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'urutan' => 7,
                'nama_tahapan' => 'Jahit',
                'bobot_persen' => 15,
                'berlaku_maklun' => false,
                'status_publik_label' => 'Proses Penjahitan',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'urutan' => 8,
                'nama_tahapan' => 'QC',
                'bobot_persen' => 5,
                'berlaku_maklun' => true,
                'status_publik_label' => 'Pengecekan Kualitas (QC)',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'urutan' => 9,
                'nama_tahapan' => 'Packing',
                'bobot_persen' => 5,
                'berlaku_maklun' => true,
                'status_publik_label' => 'Pengemasan Pesanan',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'urutan' => 10,
                'nama_tahapan' => 'Kirim',
                'bobot_persen' => 5,
                'berlaku_maklun' => true,
                'status_publik_label' => 'Siap Diambil / Dalam Pengiriman',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 7. Aturan Loyalty Poin
        AturanLoyalty::create([
            'is_active' => true,
            'syarat_minimal_qty' => 12,
            'nominal_per_poin' => 100000,
            'nilai_tukar_per_poin' => 2500,
            'masa_berlaku_hari' => 365,
        ]);
    }
}