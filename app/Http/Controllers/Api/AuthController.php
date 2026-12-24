<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function config()
    {
        return response()->json([
            'google_oauth_enabled' => (bool) (
                config('services.google.client_id')
                && config('services.google.client_secret')
                && config('services.google.redirect')
            ),
            'local_password_enabled' => app()->environment(['local', 'testing']),
        ]);
    }

    // 1. Login Cepat PIN 4 Digit (Kepala Produksi & Operator)
    public function loginPin(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'pin' => ['required', 'string', 'regex:/^[0-9]{4}$/'],
        ]);
        $key = 'pin|' . $request->ip() . '|' . $request->user_id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json([
                'message' => 'Terlalu banyak percobaan PIN. Coba lagi dalam satu menit.',
            ], 429);
        }

        $user = User::where('id', $request->user_id)
            ->whereIn('role', ['kepala_produksi', 'operator'])
            ->where('is_active', true)
            ->first();

        if (!$user || !$user->pin || !Hash::check($request->pin, $user->pin)) {
            RateLimiter::hit($key, 60);
            return response()->json(['message' => 'PIN tidak valid atau akun tidak aktif.'], 401);
        }

        RateLimiter::clear($key);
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

    // 3. Login username/email dan password (Owner & Admin)
    public function loginOffice(Request $request)
    {
        abort_unless(app()->environment(['local', 'testing']), 403, 'Login password hanya tersedia untuk pengembangan lokal.');

        $validated = $request->validate([
            'username' => 'required|string|max:255',
            'password' => 'required|string',
        ]);
        $identifier = strtolower($validated['username']);
        $key = Str::transliterate($identifier . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json([
                'message' => 'Terlalu banyak percobaan login. Coba lagi dalam satu menit.',
            ], 429);
        }

        $user = User::where(function ($query) use ($identifier) {
            $query->where('username', $identifier)
                ->orWhere('email', $identifier);
        })
            ->whereIn('role', ['owner', 'admin'])
            ->where('is_active', true)
            ->first();

        if (!$user || !$user->password || !Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            return response()->json(['message' => 'Username/email atau password salah.'], 401);
        }

        RateLimiter::clear($key);
        $token = $user->createToken('office-password-token')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil.',
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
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