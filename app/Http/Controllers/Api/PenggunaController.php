<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PenggunaController extends Controller
{
    public function index()
    {
        return response()->json(['data' => User::orderBy('role')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                Rule::requiredIf(in_array($request->input('role'), ['owner', 'admin'], true)),
                'nullable', 'email', 'max:255', 'unique:users,email',
            ],
            'role' => 'required|in:owner,admin,kepala_produksi,operator',
            'pin' => [
                Rule::requiredIf(in_array($request->input('role'), ['kepala_produksi', 'operator'], true)),
                'nullable', 'regex:/^[0-9]{4}$/',
            ],
        ]);
        $user = User::create([
            'name' => $validated['name'],
            'email' => isset($validated['email']) ? mb_strtolower($validated['email']) : null,
            'role' => $validated['role'],
            'pin' => isset($validated['pin']) ? Hash::make($validated['pin']) : null,
            'is_active' => true,
        ]);

        return response()->json(['message' => 'Pengguna berhasil ditambahkan.', 'data' => $user], 201);
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => 'sometimes|required|in:owner,admin,kepala_produksi,operator',
            'is_active' => 'sometimes|required|boolean',
        ]);
        if ($user->is($request->user()) && array_key_exists('is_active', $validated) && !$validated['is_active']) {
            throw ValidationException::withMessages(['is_active' => 'Akun yang sedang digunakan tidak dapat dinonaktifkan.']);
        }
        $targetRole = $validated['role'] ?? $user->role;
        $targetActive = $validated['is_active'] ?? $user->is_active;
        if ($user->role === 'owner' && (!$targetActive || $targetRole !== 'owner')
            && User::where('role', 'owner')->where('is_active', true)->count() <= 1) {
            throw ValidationException::withMessages(['is_active' => 'Minimal harus ada satu akun Owner aktif.']);
        }
        if (!empty($validated['email'])) {
            $validated['email'] = mb_strtolower($validated['email']);
        }
        $user->update($validated);

        return response()->json(['message' => 'Pengguna berhasil diperbarui.', 'data' => $user->fresh()]);
    }

    public function resetPin(Request $request, User $user)
    {
        $validated = $request->validate(['pin' => ['required', 'regex:/^[0-9]{4}$/']]);
        if (!in_array($user->role, ['kepala_produksi', 'operator'], true)) {
            throw ValidationException::withMessages(['user' => 'PIN hanya digunakan oleh staf produksi.']);
        }
        $user->update(['pin' => Hash::make($validated['pin'])]);

        return response()->json(['message' => 'PIN staf berhasil diatur ulang.']);
    }
}
