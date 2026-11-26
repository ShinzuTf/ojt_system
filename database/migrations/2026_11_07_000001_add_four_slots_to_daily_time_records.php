<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Adds 4-slot DTR support:
     *   Slot 1: existing time_in / time_in_* (AM Time In)
     *   Slot 2: existing time_out / time_out_* (AM Time Out)
     *   Slot 3: pm_time_in / pm_time_in_* (PM Time In)
     *   Slot 4: pm_time_out / pm_time_out_* (PM Time Out)
     * Each slot has its own status column.
     * The existing `status` column remains as the OVERALL day status.
     */
    public function up(): void
    {
        Schema::table('daily_time_records', function (Blueprint $table) {
            // Per-slot status for AM Time In (slot 1)
            if (!Schema::hasColumn('daily_time_records', 'am_time_in_status')) {
                $table->enum('am_time_in_status', ['pending', 'verified', 'rejected'])
                      ->nullable()
                      ->default(null)
                      ->after('time_in_address');
            }

            // Per-slot status for AM Time Out (slot 2)
            if (!Schema::hasColumn('daily_time_records', 'am_time_out_status')) {
                $table->enum('am_time_out_status', ['pending', 'verified', 'rejected'])
                      ->nullable()
                      ->default(null)
                      ->after('time_out_address');
            }

            // PM Time In (slot 3)
            if (!Schema::hasColumn('daily_time_records', 'pm_time_in')) {
                $table->dateTime('pm_time_in')->nullable()->after('am_time_out_status');
            }
            if (!Schema::hasColumn('daily_time_records', 'pm_time_in_latitude')) {
                $table->double('pm_time_in_latitude')->nullable()->after('pm_time_in');
            }
            if (!Schema::hasColumn('daily_time_records', 'pm_time_in_longitude')) {
                $table->double('pm_time_in_longitude')->nullable()->after('pm_time_in_latitude');
            }
            if (!Schema::hasColumn('daily_time_records', 'pm_time_in_address')) {
                $table->text('pm_time_in_address')->nullable()->after('pm_time_in_longitude');
            }
            if (!Schema::hasColumn('daily_time_records', 'pm_time_in_status')) {
                $table->enum('pm_time_in_status', ['pending', 'verified', 'rejected'])
                      ->nullable()
                      ->default(null)
                      ->after('pm_time_in_address');
            }

            // PM Time Out (slot 4)
            if (!Schema::hasColumn('daily_time_records', 'pm_time_out')) {
                $table->dateTime('pm_time_out')->nullable()->after('pm_time_in_status');
            }
            if (!Schema::hasColumn('daily_time_records', 'pm_time_out_latitude')) {
                $table->double('pm_time_out_latitude')->nullable()->after('pm_time_out');
            }
            if (!Schema::hasColumn('daily_time_records', 'pm_time_out_longitude')) {
                $table->double('pm_time_out_longitude')->nullable()->after('pm_time_out_latitude');
            }
            if (!Schema::hasColumn('daily_time_records', 'pm_time_out_address')) {
                $table->text('pm_time_out_address')->nullable()->after('pm_time_out_longitude');
            }
            if (!Schema::hasColumn('daily_time_records', 'pm_time_out_status')) {
                $table->enum('pm_time_out_status', ['pending', 'verified', 'rejected'])
                      ->nullable()
                      ->default(null)
                      ->after('pm_time_out_address');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daily_time_records', function (Blueprint $table) {
            $columns = [
                'am_time_in_status',
                'am_time_out_status',
                'pm_time_in',
                'pm_time_in_latitude',
                'pm_time_in_longitude',
                'pm_time_in_address',
                'pm_time_in_status',
                'pm_time_out',
                'pm_time_out_latitude',
                'pm_time_out_longitude',
                'pm_time_out_address',
                'pm_time_out_status',
            ];

            $toDrop = array_filter($columns, fn($col) => Schema::hasColumn('daily_time_records', $col));

            if (!empty($toDrop)) {
                $table->dropColumn(array_values($toDrop));
            }
        });
    }
};

