<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('daily_time_records', function (Blueprint $table) {
            if (!Schema::hasColumn('daily_time_records', 'time_in_latitude')) {
                $table->decimal('time_in_latitude', 10, 7)->nullable()->after('time_in');
            }
            if (!Schema::hasColumn('daily_time_records', 'time_in_longitude')) {
                $table->decimal('time_in_longitude', 10, 7)->nullable()->after('time_in_latitude');
            }
            if (!Schema::hasColumn('daily_time_records', 'time_in_address')) {
                $table->string('time_in_address', 500)->nullable()->after('time_in_longitude');
            }
            if (!Schema::hasColumn('daily_time_records', 'time_out_latitude')) {
                $table->decimal('time_out_latitude', 10, 7)->nullable()->after('time_out');
            }
            if (!Schema::hasColumn('daily_time_records', 'time_out_longitude')) {
                $table->decimal('time_out_longitude', 10, 7)->nullable()->after('time_out_latitude');
            }
            if (!Schema::hasColumn('daily_time_records', 'time_out_address')) {
                $table->string('time_out_address', 500)->nullable()->after('time_out_longitude');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daily_time_records', function (Blueprint $table) {
            $columnsToDrop = [];
            foreach ([
                'time_in_latitude',
                'time_in_longitude',
                'time_in_address',
                'time_out_latitude',
                'time_out_longitude',
                'time_out_address'
            ] as $column) {
                if (Schema::hasColumn('daily_time_records', $column)) {
                    $columnsToDrop[] = $column;
                }
            }

            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
