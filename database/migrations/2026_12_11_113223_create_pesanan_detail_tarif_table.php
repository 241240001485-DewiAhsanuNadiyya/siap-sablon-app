<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pesanan_detail_tarif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_detail_id')->constrained('pesanan_detail')->cascadeOnDelete();
            $table->foreignId('aturan_tarif_id')->constrained('aturan_tarif_tambahan')->restrictOnDelete();
            $table->integer('jumlah_kena_tarif')->default(1);
            $table->decimal('tarif_satuan_snapshot', 12, 2);
            $table->decimal('total_biaya_tambahan', 14, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan_detail_tarif');
    }
};