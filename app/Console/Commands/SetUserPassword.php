<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SetUserPassword extends Command
{
    protected $signature = 'user:set-password {user : Username atau email owner/admin}';

    protected $description = 'Atur password untuk akun kantor';

    public function handle(): int
    {
        $identifier = strtolower($this->argument('user'));
        $user = User::where(function ($query) use ($identifier) {
            $query->where('username', $identifier)
                ->orWhere('email', $identifier);
        })
            ->whereIn('role', ['owner', 'admin'])
            ->where('is_active', true)
            ->first();

        if (!$user) {
            $this->error('Akun owner/admin aktif dengan username atau email tersebut tidak ditemukan.');
            return self::FAILURE;
        }

        $minimumLength = app()->isLocal() ? 5 : 12;
        $password = $this->secret("Password baru (minimal {$minimumLength} karakter):");
        if (!$password || strlen($password) < $minimumLength) {
            $this->error("Password harus memiliki minimal {$minimumLength} karakter.");
            return self::FAILURE;
        }

        $confirmation = $this->secret('Ulangi password:');
        if (!hash_equals($password, (string) $confirmation)) {
            $this->error('Konfirmasi password tidak cocok.');
            return self::FAILURE;
        }

        $user->forceFill(['password' => Hash::make($password)])->save();
        $this->info('Password berhasil diperbarui.');

        return self::SUCCESS;
    }
}
