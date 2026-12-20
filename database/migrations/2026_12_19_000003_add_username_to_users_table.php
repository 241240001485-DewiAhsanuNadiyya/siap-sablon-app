<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('name');
        });

        foreach (DB::table('users')->whereNotNull('email')->get(['id', 'email']) as $user) {
            $baseUsername = Str::before(strtolower($user->email), '@');
            $username = $baseUsername;
            $suffix = 0;
            while (DB::table('users')->where('username', $username)->exists()) {
                $suffix++;
                $username = $baseUsername . '_' . $user->id . ($suffix > 1 ? '_' . $suffix : '');
            }

            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
