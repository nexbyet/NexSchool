<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bus_only_fee_payments', function (Blueprint $table) {
            $table->string('fee_component', 20)->nullable()->after('semester');
        });

        // Existing rows only know the semester, so attribute them to that component.
        DB::table('bus_only_fee_payments')
            ->whereNull('fee_component')
            ->update([
                'fee_component' => DB::raw("CASE WHEN semester = 2 THEN 'sem2' ELSE 'sem1' END"),
            ]);
    }

    public function down(): void
    {
        Schema::table('bus_only_fee_payments', function (Blueprint $table) {
            $table->dropColumn('fee_component');
        });
    }
};
