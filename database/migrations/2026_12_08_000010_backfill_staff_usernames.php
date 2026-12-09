<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('users')->whereIn('role', ['admin', 'mod'])->whereNull('username')->orderBy('id')->each(function ($user) {
            $base = $user->role === 'admin' ? 'admin' : 'mod_'.$user->id;
            $username = $base;
            $suffix = 1;
            while (DB::table('users')->where('username', $username)->exists()) $username = $base.'_'.$suffix++;
            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        });
    }

    public function down(): void {}
};
