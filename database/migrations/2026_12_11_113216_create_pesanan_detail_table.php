<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pesanan_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $table->foreignId('katalog_id')->constrained('katalog_harga')->restrictOnDelete();
            $table->string('nama_artikel', 120);
            $table->string('warna_kain', 50)->nullable();
            $table->integer('qty');
            $table->integer('jumlah_warna')->default(1);
            $table->integer('jumlah_sisi')->default(1);
            $table->decimal('harga_dasar_satuan', 12, 2);
            $table->decimal('biaya_tambahan_satuan', 12, 2)->default(0);
            $table->decimal('harga_akhir_satuan', 12, 2);
            $table->decimal('subtotal_item', 14, 2);
            $table->decimal('hpp_kain_snapshot', 12, 2)->default(0);
            $table->string('file_mockup_desain')->nullable();
            $table->text('catatan_sablon')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan_detail');
    }
};