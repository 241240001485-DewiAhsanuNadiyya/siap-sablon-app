<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pesanan_hpp_realisasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $table->foreignId('komponen_hpp_id')->nullable()->constrained('komponen_hpp')->nullOnDelete();
            $table->string('nama_komponen_snapshot', 100);
            $table->enum('kelompok_biaya', ['produksi', 'opex']);
            $table->decimal('nominal_estimasi', 14, 2)->default(0);
            $table->decimal('nominal_aktual', 14, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan_hpp_realisasi');
    }
};