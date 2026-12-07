<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->unique()->after('email');
        });

        $used = [];

        foreach (DB::table('users')->orderBy('id')->get(['id', 'email']) as $user) {
            $base = Str::lower(Str::before((string) $user->email, '@'));
            $base = preg_replace('/[^a-z0-9._-]+/', '.', $base) ?? '';
            $base = trim($base, '.-_');

            if ($base === '' || strlen($base) < 3) {
                $base = 'user';
            }

            $base = substr($base, 0, 45);
            $candidate = $base;
            $suffix = 1;

            while (isset($used[$candidate])) {
                $suffix++;
                $candidate = substr($base, 0, 45 - strlen((string) $suffix)).$suffix;
            }

            $used[$candidate] = true;

            DB::table('users')->where('id', $user->id)->update(['username' => $candidate]);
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
