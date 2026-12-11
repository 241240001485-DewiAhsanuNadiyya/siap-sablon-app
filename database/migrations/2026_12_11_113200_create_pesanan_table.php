<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_nota', 30)->unique();
            $table->string('token_lacak', 64)->unique();
            $table->foreignId('pelanggan_id')->constrained('pelanggan')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->date('tanggal_masuk');
            $table->date('deadline_selesai');
            $table->decimal('subtotal_harga', 14, 2)->default(0);
            $table->integer('poin_ditukar')->default(0);
            $table->decimal('nominal_diskon_poin', 14, 2)->default(0);
            $table->decimal('diskon_manual', 14, 2)->default(0);
            $table->decimal('total_tagihan', 14, 2)->default(0);
            $table->decimal('total_terbayar', 14, 2)->default(0);
            $table->decimal('sisa_tagihan', 14, 2)->default(0);
            $table->enum('status_pembayaran', ['belum_bayar', 'dp', 'lunas'])->default('belum_bayar');
            $table->enum('status_pesanan', ['menunggu_dp', 'antrean_produksi', 'diproses', 'siap_diambil', 'selesai', 'dibatalkan'])->default('menunggu_dp');
            $table->text('catatan_order')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};