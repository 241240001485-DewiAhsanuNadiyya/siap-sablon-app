<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InstruksiHarian;
use Illuminate\Http\Request;

class InstruksiHarianController extends Controller
{
    public function index()
    {
        return response()->json([
            'data' => InstruksiHarian::whereDate('tanggal', today())
                ->where('is_active', true)
                ->orderByRaw("CASE prioritas WHEN 'tinggi' THEN 0 WHEN 'normal' THEN 1 ELSE 2 END")
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tanggal' => 'required|date',
            'judul' => 'required|string|max:120',
            'instruksi' => 'required|string|max:5000',
            'prioritas' => 'required|in:rendah,normal,tinggi',
        ]);
        $instruction = InstruksiHarian::create($data + [
            'user_id' => $request->user()->id,
            'is_active' => true,
        ]);

        return response()->json(['data' => $instruction], 201);
    }

    public function update(Request $request, int $id)
    {
        $instruction = InstruksiHarian::findOrFail($id);
        $instruction->update($request->validate([
            'tanggal' => 'sometimes|required|date',
            'judul' => 'sometimes|required|string|max:120',
            'instruksi' => 'sometimes|required|string|max:5000',
            'prioritas' => 'sometimes|required|in:rendah,normal,tinggi',
            'is_active' => 'sometimes|required|boolean',
        ]));

        return response()->json(['data' => $instruction->fresh()]);
    }

    public function deactivate(int $id)
    {
        InstruksiHarian::findOrFail($id)->update(['is_active' => false]);

        return response()->json(['message' => 'Instruksi harian dinonaktifkan.']);
    }
}
