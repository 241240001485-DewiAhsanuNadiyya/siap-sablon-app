<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SetUserPassword extends Command
{
    protected $signature = 'user:set-password {email : Email owner atau admin}';

    protected $description = 'Atur password untuk akun kantor';

    public function handle(): int
    {
        $user = User::where('email', strtolower($this->argument('email')))
            ->whereIn('role', ['owner', 'admin'])
            ->where('is_active', true)
            ->first();

        if (!$user) {
            $this->error('Akun owner/admin aktif dengan email tersebut tidak ditemukan.');
            return self::FAILURE;
        }

        $password = $this->secret('Password baru (minimal 12 karakter):');
        if (!$password || strlen($password) < 12) {
            $this->error('Password harus memiliki minimal 12 karakter.');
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
