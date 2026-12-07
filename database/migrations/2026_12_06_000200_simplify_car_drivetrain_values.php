<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('cars')->whereIn('drivetrain', ['AWD', '4WD'])->update(['drivetrain' => '4x4']);
        DB::table('cars')->whereIn('drivetrain', ['RWD', 'FWD'])->update(['drivetrain' => '4x2']);
    }

    public function down(): void
    {
        DB::table('cars')->where('drivetrain', '4x4')->update(['drivetrain' => 'AWD']);
        DB::table('cars')->where('drivetrain', '4x2')->update(['drivetrain' => 'RWD']);
    }
};
