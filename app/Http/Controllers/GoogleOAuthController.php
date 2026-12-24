<?php

namespace App\Http\Controllers;

use App\Models\OAuthExchangeCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class GoogleOAuthController extends Controller
{
    public function redirect(Request $request)
    {
        if (!config('services.google.client_id')
            || !config('services.google.client_secret')
            || !config('services.google.redirect')) {
            throw new HttpException(503, 'Google OAuth belum dikonfigurasi di server.');
        }
        $state = Str::random(48);
        $request->session()->put('google_oauth_state', $state);
        $query = http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.google.redirect'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    }

    public function callback(Request $request)
    {
        $expectedState = $request->session()->pull('google_oauth_state');
        if (!$expectedState || !hash_equals($expectedState, (string) $request->query('state'))) {
            throw new HttpException(419, 'Sesi login Google tidak valid. Silakan ulangi login.');
        }
        if ($request->filled('error')) {
            return redirect('/login?oauth_error=Login%20Google%20dibatalkan.');
        }

        $token = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'code' => $request->query('code'),
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => config('services.google.redirect'),
            'grant_type' => 'authorization_code',
        ])->throw()->json();
        $profile = Http::withToken($token['access_token'] ?? '')
            ->get('https://www.googleapis.com/oauth2/v2/userinfo')
            ->throw()
            ->json();

        $email = mb_strtolower(trim((string) ($profile['email'] ?? '')));
        if (!$email || !($profile['verified_email'] ?? false)) {
            throw new HttpException(403, 'Email Google belum terverifikasi.');
        }
        $user = User::whereRaw('LOWER(email) = ?', [$email])
            ->whereIn('role', ['owner', 'admin'])
            ->where('is_active', true)
            ->first();
        if (!$user) {
            throw new HttpException(403, 'Email belum terdaftar pada whitelist SIAP-SABLON.');
        }
        $googleId = (string) ($profile['id'] ?? '');
        if ($user->google_id && $user->google_id !== $googleId) {
            throw new HttpException(403, 'Akun Google tidak cocok dengan whitelist.');
        }
        $user->forceFill([
            'google_id' => $googleId,
            'name' => $profile['name'] ?? $user->name,
        ])->save();

        $code = Str::random(64);
        OAuthExchangeCode::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $code),
            'expires_at' => now()->addMinute(),
        ]);

        return redirect('/login?oauth_code=' . urlencode($code))
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function exchange(Request $request)
    {
        $validated = $request->validate(['code' => 'required|string|size:64']);
        $user = DB::transaction(function () use ($validated) {
            $exchange = OAuthExchangeCode::where('token_hash', hash('sha256', $validated['code']))
                ->lockForUpdate()
                ->first();
            if (!$exchange || $exchange->used_at || $exchange->expires_at->isPast()) {
                throw new HttpException(401, 'Kode login Google tidak valid atau kedaluwarsa.');
            }
            $exchange->update(['used_at' => now()]);

            return User::whereKey($exchange->user_id)
                ->whereIn('role', ['owner', 'admin'])
                ->where('is_active', true)
                ->firstOrFail();
        });

        return response()->json([
            'token' => $user->createToken('office-google-oauth')->plainTextToken,
            'user' => $user,
        ]);
    }
}
