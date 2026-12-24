<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            if (!Schema::hasColumn('pesanan', 'tipe_diskon_nota')) {
                $table->string('tipe_diskon_nota', 20)->default('nominal');
            }
            if (!Schema::hasColumn('pesanan', 'nilai_diskon_nota')) {
                $table->decimal('nilai_diskon_nota', 14, 2)->default(0);
            }
            if (!Schema::hasColumn('pesanan', 'total_qty_bayar')) {
                $table->integer('total_qty_bayar')->default(0);
            }
            if (!Schema::hasColumn('pesanan', 'total_qty_free')) {
                $table->integer('total_qty_free')->default(0);
            }
            if (!Schema::hasColumn('pesanan', 'total_qty_produksi')) {
                $table->integer('total_qty_produksi')->default(0);
            }
            if (!Schema::hasColumn('pesanan', 'referral_no_whatsapp')) {
                $table->string('referral_no_whatsapp', 20)->nullable();
            }
            if (!Schema::hasColumn('pesanan', 'poin_rewarded_at')) {
                $table->timestamp('poin_rewarded_at')->nullable();
            }
            if (!Schema::hasColumn('pesanan', 'selesai_pada')) {
                $table->timestamp('selesai_pada')->nullable();
            }
        });

        Schema::table('pesanan_detail', function (Blueprint $table) {
            if (!Schema::hasColumn('pesanan_detail', 'qty_bayar')) {
                $table->integer('qty_bayar')->default(0);
            }
            if (!Schema::hasColumn('pesanan_detail', 'qty_free')) {
                $table->integer('qty_free')->default(0);
            }
            if (!Schema::hasColumn('pesanan_detail', 'qty_produksi')) {
                $table->integer('qty_produksi')->default(0);
            }
            if (!Schema::hasColumn('pesanan_detail', 'diskon_per_pcs')) {
                $table->decimal('diskon_per_pcs', 12, 2)->default(0);
            }
            if (!Schema::hasColumn('pesanan_detail', 'jenis_tinta')) {
                $table->string('jenis_tinta', 80)->nullable();
            }
            if (!Schema::hasColumn('pesanan_detail', 'posisi_sablon')) {
                $table->string('posisi_sablon', 255)->nullable();
            }
            if (!Schema::hasColumn('pesanan_detail', 'jumlah_screen')) {
                $table->integer('jumlah_screen')->default(0);
            }
            if (!Schema::hasColumn('pesanan_detail', 'status_desain')) {
                $table->string('status_desain', 30)->default('menunggu_desain');
            }
        });

        Schema::table('katalog_harga', function (Blueprint $table) {
            $table->string('model_lengan', 80)->nullable()->change();
        });

        DB::table('pesanan_detail')->where('qty_bayar', 0)->update([
            'qty_bayar' => DB::raw('qty'),
            'qty_produksi' => DB::raw('qty'),
        ]);
        DB::table('pesanan')->where('total_qty_bayar', 0)->update([
            'total_qty_bayar' => DB::raw('(select coalesce(sum(qty), 0) from pesanan_detail where pesanan_detail.pesanan_id = pesanan.id)'),
            'total_qty_produksi' => DB::raw('(select coalesce(sum(qty), 0) from pesanan_detail where pesanan_detail.pesanan_id = pesanan.id)'),
        ]);

        Schema::table('spk_produksi', function (Blueprint $table) {
            $table->dropForeign(['pesanan_id']);
            $table->dropUnique(['pesanan_id']);
        });

        Schema::table('spk_produksi', function (Blueprint $table) {
            if (!Schema::hasColumn('spk_produksi', 'pesanan_detail_id')) {
                $table->foreignId('pesanan_detail_id')->nullable()->constrained('pesanan_detail')->nullOnDelete();
            }
            if (!Schema::hasColumn('spk_produksi', 'versi_spk')) {
                $table->unsignedInteger('versi_spk')->default(1);
            }
            if (!Schema::hasColumn('spk_produksi', 'status_desain')) {
                $table->string('status_desain', 30)->default('menunggu_desain');
            }
            if (!Schema::hasColumn('spk_produksi', 'warna_kain')) {
                $table->string('warna_kain', 80)->nullable();
            }
            if (!Schema::hasColumn('spk_produksi', 'jenis_tinta')) {
                $table->string('jenis_tinta', 80)->nullable();
            }
            if (!Schema::hasColumn('spk_produksi', 'posisi_sablon')) {
                $table->string('posisi_sablon', 255)->nullable();
            }
            if (!Schema::hasColumn('spk_produksi', 'jumlah_warna_screen')) {
                $table->string('jumlah_warna_screen', 80)->nullable();
            }
            if (!Schema::hasColumn('spk_produksi', 'mockup_url')) {
                $table->string('mockup_url')->nullable();
            }
            $table->unique('pesanan_detail_id');
        });

        Schema::table('pesanan_hpp_realisasi', function (Blueprint $table) {
            if (!Schema::hasColumn('pesanan_hpp_realisasi', 'sumber_data')) {
                $table->string('sumber_data', 20)->default('realisasi');
            }
        });
        Schema::table('transaksi_kas', function (Blueprint $table) {
            if (!Schema::hasColumn('transaksi_kas', 'metode_pembayaran')) {
                $table->string('metode_pembayaran', 30)->default('tunai');
            }
            if (!Schema::hasColumn('transaksi_kas', 'status_verifikasi')) {
                $table->string('status_verifikasi', 20)->default('approved');
            }
            if (!Schema::hasColumn('transaksi_kas', 'kelompok_biaya')) {
                $table->string('kelompok_biaya', 20)->nullable();
            }
            if (!Schema::hasColumn('transaksi_kas', 'diverifikasi_oleh')) {
                $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('transaksi_kas', 'diverifikasi_pada')) {
                $table->timestamp('diverifikasi_pada')->nullable();
            }
            if (!Schema::hasColumn('transaksi_kas', 'claim_pin_confirmed_at')) {
                $table->timestamp('claim_pin_confirmed_at')->nullable();
            }
        });
        Schema::table('mutasi_poin', function (Blueprint $table) {
            if (!Schema::hasColumn('mutasi_poin', 'mutasi_asal_id')) {
                $table->foreignId('mutasi_asal_id')->nullable()->constrained('mutasi_poin')->nullOnDelete();
            }
            if (!Schema::hasColumn('mutasi_poin', 'kadaluarsa_pada')) {
                $table->timestamp('kadaluarsa_pada')->nullable();
            }
        });
        DB::table('transaksi_kas')->where('jenis_kas', 'keluar')->whereNull('kelompok_biaya')
            ->update(['kelompok_biaya' => 'opex']);
        DB::table('aturan_loyalty')->update(['is_active' => false]);

        if (!Schema::hasTable('nomor_dokumen')) {
            Schema::create('nomor_dokumen', function (Blueprint $table) {
                $table->string('jenis', 20);
                $table->unsignedSmallInteger('tahun');
                $table->unsignedInteger('urutan')->default(0);
                $table->timestamps();
                $table->primary(['jenis', 'tahun']);
            });
        }
        if (!Schema::hasTable('transaksi_kas_alokasi')) {
            Schema::create('transaksi_kas_alokasi', function (Blueprint $table) {
                $table->id();
                $table->foreignId('transaksi_kas_id')->constrained('transaksi_kas')->cascadeOnDelete();
                $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
                $table->string('kelompok_biaya', 20)->default('produksi');
                $table->unsignedInteger('qty_acuan')->default(0);
                $table->decimal('nominal_alokasi', 14, 2);
                $table->timestamps();
                $table->unique(['transaksi_kas_id', 'pesanan_id', 'kelompok_biaya'], 'transaksi_kas_alokasi_unique');
            });
        }
        if (!Schema::hasTable('log_baca_spk')) {
            Schema::create('log_baca_spk', function (Blueprint $table) {
                $table->id();
                $table->foreignId('spk_id')->constrained('spk_produksi')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedInteger('versi_spk');
                $table->timestamp('dibaca_pada');
                $table->timestamps();
                $table->unique(['spk_id', 'user_id', 'versi_spk'], 'log_baca_spk_version_unique');
            });
        }
        if (!Schema::hasTable('log_revisi_spk')) {
            Schema::create('log_revisi_spk', function (Blueprint $table) {
                $table->id();
                $table->foreignId('spk_id')->constrained('spk_produksi')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
                $table->unsignedInteger('versi_spk');
                $table->json('snapshot_spk');
                $table->string('catatan', 255)->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('log_progres_spk')) {
            Schema::create('log_progres_spk', function (Blueprint $table) {
                $table->id();
                $table->foreignId('spk_id')->constrained('spk_produksi')->cascadeOnDelete();
                $table->foreignId('tahapan_id')->nullable()->constrained('master_tahapan_produksi')->nullOnDelete();
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
                $table->string('status_sebelum', 20)->nullable();
                $table->string('status_sesudah', 20);
                $table->text('catatan')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('instruksi_harian')) {
            Schema::create('instruksi_harian', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
                $table->date('tanggal');
                $table->string('judul', 120);
                $table->text('instruksi');
                $table->string('prioritas', 20)->default('normal');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->index(['tanggal', 'is_active']);
            });
        }
        if (!Schema::hasTable('oauth_exchange_codes')) {
            Schema::create('oauth_exchange_codes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('token_hash', 64)->unique();
                $table->timestamp('expires_at');
                $table->timestamp('used_at')->nullable();
                $table->timestamps();
                $table->index('expires_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('oauth_exchange_codes');
        Schema::dropIfExists('instruksi_harian');
        Schema::dropIfExists('log_progres_spk');
        Schema::dropIfExists('log_revisi_spk');
        Schema::dropIfExists('log_baca_spk');
        Schema::dropIfExists('transaksi_kas_alokasi');
        Schema::dropIfExists('nomor_dokumen');

        Schema::table('mutasi_poin', function (Blueprint $table) {
            $table->dropForeign(['mutasi_asal_id']);
            $table->dropColumn(['mutasi_asal_id', 'kadaluarsa_pada']);
        });
        Schema::table('transaksi_kas', function (Blueprint $table) {
            $table->dropForeign(['diverifikasi_oleh']);
            $table->dropColumn([
                'metode_pembayaran', 'status_verifikasi', 'diverifikasi_oleh',
                'kelompok_biaya', 'diverifikasi_pada', 'claim_pin_confirmed_at',
            ]);
        });
        Schema::table('pesanan_hpp_realisasi', function (Blueprint $table) {
            $table->dropColumn('sumber_data');
        });
        Schema::table('spk_produksi', function (Blueprint $table) {
            $table->dropUnique(['pesanan_detail_id']);
            $table->dropForeign(['pesanan_detail_id']);
            $table->dropColumn([
                'pesanan_detail_id', 'versi_spk', 'status_desain', 'warna_kain',
                'jenis_tinta', 'posisi_sablon', 'jumlah_warna_screen', 'mockup_url',
            ]);
            $table->unique('pesanan_id');
        });
        Schema::table('pesanan_detail', function (Blueprint $table) {
            $table->dropColumn([
                'qty_bayar', 'qty_free', 'qty_produksi', 'diskon_per_pcs',
                'jenis_tinta', 'posisi_sablon', 'jumlah_screen', 'status_desain',
            ]);
        });
        Schema::table('katalog_harga', function (Blueprint $table) {
            $table->enum('model_lengan', ['pendek', 'panjang'])->nullable()->change();
        });
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropColumn([
                'tipe_diskon_nota', 'nilai_diskon_nota', 'total_qty_bayar',
                'total_qty_free', 'total_qty_produksi', 'referral_no_whatsapp',
                'poin_rewarded_at', 'selesai_pada',
            ]);
        });
    }
};
