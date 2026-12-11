<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('komponen_hpp', function (Blueprint $table) {
            $table->id();
            $table->string('nama_komponen', 100);
            $table->enum('kelompok_biaya', ['produksi', 'opex']);
            $table->enum('satuan_hitung', ['per_pcs', 'per_artikel', 'per_order', 'persentase_omzet']);
            $table->decimal('nilai_biaya', 12, 2);
            $table->boolean('berlaku_maklun')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('komponen_hpp');
    }
};