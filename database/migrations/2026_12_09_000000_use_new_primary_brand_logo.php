<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The showroom supplied a new gold logo, shipped as the bundled artwork. Any
 * logo uploaded earlier through the settings page would shadow it, so clear
 * those overrides once. Administrators can still upload fresh artwork later.
 *
 * The referenced files are left in place; they are small and unreferenced.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')
            ->whereIn('key', ['brand.dark', 'brand.light', 'brand.mark', 'brand.favicon'])
            ->delete();
    }

    public function down(): void
    {
        // Nothing to restore: the bundled artwork is the default.
    }
};
