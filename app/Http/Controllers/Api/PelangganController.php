<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use Illuminate\Http\Request;

class PelangganController extends Controller
{
    public function index()
    {
        return response()->json([
            'data' => Pelanggan::orderBy('nama_pelanggan')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_pelanggan' => 'required|string|max:100',
            'no_whatsapp' => 'nullable|string|max:20|unique:pelanggan,no_whatsapp',
            'instansi_komunitas' => 'nullable|string|max:100',
        ]);

        $pelanggan = Pelanggan::create($validated + ['saldo_poin' => 0]);

        return response()->json([
            'message' => 'Pelanggan berhasil ditambahkan.',
            'data' => $pelanggan,
        ], 201);
    }
}
