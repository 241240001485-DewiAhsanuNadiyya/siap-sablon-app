<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('aturan_loyalty', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_active')->default(true);
            $table->integer('syarat_minimal_qty')->default(12);
            $table->decimal('nominal_per_poin', 12, 2)->default(100000);
            $table->decimal('nilai_tukar_per_poin', 12, 2)->default(2500);
            $table->integer('masa_berlaku_hari')->default(365);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aturan_loyalty');
    }
};