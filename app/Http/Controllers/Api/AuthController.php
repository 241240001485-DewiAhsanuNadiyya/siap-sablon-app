<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // 1. Login Cepat PIN 4 Digit (Kepala Produksi & Operator)
    public function loginPin(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'pin' => ['required', 'string', 'regex:/^[0-9]{4}$/'],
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
            'id_token' => 'required|string',
        ]);

        $clientId = config('services.google.client_id');
        if (!$clientId) {
            return response()->json(['message' => 'Google Sign-In belum dikonfigurasi.'], 503);
        }

        try {
            $googleResponse = Http::acceptJson()
                ->timeout(5)
                ->get('https://oauth2.googleapis.com/tokeninfo', [
                    'id_token' => $request->string('id_token')->toString(),
                ]);
        } catch (ConnectionException) {
            return response()->json(['message' => 'Layanan verifikasi Google sedang tidak tersedia.'], 503);
        }

        $identity = $googleResponse->successful() ? $googleResponse->json() : [];
        if (
            ($identity['aud'] ?? null) !== $clientId
            || !in_array($identity['email_verified'] ?? null, [true, 'true', '1'], true)
            || empty($identity['email'])
            || empty($identity['sub'])
        ) {
            return response()->json(['message' => 'Token Google tidak valid atau tidak terverifikasi.'], 401);
        }

        $user = User::where('email', strtolower($identity['email']))
            ->whereIn('role', ['owner', 'admin'])
            ->where('is_active', true)
            ->first();

        if (!$user) {
            return response()->json([
                'message' => 'Akun Google tidak terdaftar sebagai Owner atau Admin SIAP-SABLON.',
            ], 403);
        }

        if ($user->google_id && !hash_equals($user->google_id, $identity['sub'])) {
            return response()->json(['message' => 'Akun Google tidak cocok dengan akun yang terdaftar.'], 403);
        }

        if (!$user->google_id) {
            $user->update(['google_id' => $identity['sub']]);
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