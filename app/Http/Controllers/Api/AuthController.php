<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // 1. Login Cepat PIN 4 Digit (Kepala Produksi & Operator)
    public function loginPin(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'pin' => 'required|string|size:4',
        ]);

        $user = User::where('id', $request->user_id)
            ->whereIn('role', ['kepala_produksi', 'operator'])
            ->where('is_active', true)
            ->first();

        if (!$user || !$user->pin || !Hash::check($request->pin, $user->pin)) {
            return response()->json(['message' => 'PIN tidak valid atau akun tidak aktif.'], 401);
        }

        $token = $user->createToken('workshop-pin-token')->plainTextToken;

        return response()->json([
            'message' => 'Login workshop berhasil.',
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
            ],
        ]);
    }

    // 2. Daftar Staf Produksi Aktif (Untuk Pilihan Profil di Layar PIN)
    public function daftarStafProduksi()
    {
        $staf = User::whereIn('role', ['kepala_produksi', 'operator'])
            ->where('is_active', true)
            ->select('id', 'name', 'role')
            ->get();

        return response()->json(['data' => $staf]);
    }

    // 3. Login Google OAuth (Owner & Admin)
    public function loginGoogle(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'google_id' => 'required|string',
            'name' => 'nullable|string',
        ]);

        $user = User::where('email', $request->email)
            ->whereIn('role', ['owner', 'admin'])
            ->where('is_active', true)
            ->first();

        if (!$user) {
            return response()->json([
                'message' => 'Email Google tidak terdaftar sebagai Owner atau Admin SIAP-SABLON.',
            ], 403);
        }

        if (!$user->google_id) {
            $user->update(['google_id' => $request->google_id]);
        }

        $token = $user->createToken('office-google-token')->plainTextToken;

        return response()->json([
            'message' => 'Login Google berhasil.',
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    // 4. Cek Profil Pengguna Login Saat Ini
    public function me(Request $request)
    {
        return response()->json(['user' => $request->user()]);
    }

    // 5. Logout & Hapus Token
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Berhasil logout.']);
    }
}