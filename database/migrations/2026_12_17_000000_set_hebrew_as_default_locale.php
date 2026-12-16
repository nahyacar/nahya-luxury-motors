<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hebrew is now the bundled default language and English has been removed
     * from the interface. Reset any previously stored default locale to Hebrew
     * and drop the retired English about text.
     */
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        DB::table('settings')->updateOrInsert(
            ['key' => 'showroom.default_locale'],
            ['value' => 'he'],
        );

        DB::table('settings')
            ->where('key', 'showroom.about.en')
            ->delete();
    }

    public function down(): void
    {
        // Nothing to restore: English is no longer a supported locale.
    }
};
