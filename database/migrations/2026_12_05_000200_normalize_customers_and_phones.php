<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Normalize phone numbers to the local Israeli form (05X-XXX-XXXX).
        foreach (['customers', 'users', 'inquiries'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'phone')) {
                continue;
            }

            DB::table($table)->select('id', 'phone')->orderBy('id')->get()->each(function ($row) use ($table) {
                $phone = normalize_phone($row->phone);

                if ($phone !== '' && $phone !== $row->phone) {
                    DB::table($table)->where('id', $row->id)->update(['phone' => $phone]);
                }
            });
        }

        $setting = DB::table('settings')->where('key', 'showroom.phone')->first();

        if ($setting) {
            $phone = normalize_phone($setting->value);

            if ($phone !== '') {
                DB::table('settings')->where('key', 'showroom.phone')->update(['value' => format_phone($phone)]);
            }
        }

        // Replace missing, invalid or duplicated national IDs with valid unique ones.
        $used = [];
        $next = 34567800;

        DB::table('customers')->select('id', 'national_id')->orderBy('id')->get()->each(function ($row) use (&$used, &$next) {
            $id = normalize_national_id($row->national_id);

            if (! is_valid_israeli_id($id) || in_array($id, $used, true)) {
                do {
                    $candidate = str_pad((string) $next, 9, '0', STR_PAD_LEFT);
                    $next++;
                } while (! is_valid_israeli_id($candidate) || in_array($candidate, $used, true));

                $id = $candidate;
            }

            $used[] = $id;
            DB::table('customers')->where('id', $row->id)->update(['national_id' => $id]);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->string('national_id', 9)->nullable()->change();
            $table->unique('national_id');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['national_id']);
            $table->string('national_id', 30)->nullable()->change();
        });
    }
};
