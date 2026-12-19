<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AturanTarifTambahan;
use App\Models\KatalogHarga;
use App\Models\KomponenHpp;

class KatalogController extends Controller
{
    public function index()
    {
        return response()->json([
            'data' => [
                'harga' => KatalogHarga::with('kategori')
                    ->where('is_active', true)
                    ->orderBy('kategori_id')
                    ->orderBy('model_lengan')
                    ->orderBy('ukuran')
                    ->get(),
                'tarif_tambahan' => AturanTarifTambahan::where('is_active', true)->orderBy('id')->get(),
                'komponen_hpp' => KomponenHpp::where('is_active', true)->orderBy('id')->get(),
            ],
        ]);
    }
}
