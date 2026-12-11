<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('katalog_harga', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_id')->constrained('kategori_produk')->cascadeOnDelete();
            $table->string('nama_paket', 100)->nullable();
            $table->string('jenis_kain', 80)->nullable();
            $table->enum('model_lengan', ['pendek', 'panjang'])->nullable();
            $table->string('ukuran', 10)->nullable();
            $table->decimal('harga_jual', 12, 2);
            $table->decimal('hpp_kain', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('katalog_harga');
    }
};