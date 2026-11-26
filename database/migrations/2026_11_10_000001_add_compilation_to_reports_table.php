<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Modify report_type column to VARCHAR(50) so it accepts 'weekly', 'monthly', 'compilation', etc.
        try {
            DB::statement("ALTER TABLE `reports` MODIFY COLUMN `report_type` VARCHAR(50) NOT NULL DEFAULT 'weekly'");
        } catch (\Throwable $e) {
            // Log or ignore if already string or not supported
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        try {
            DB::statement("ALTER TABLE `reports` MODIFY COLUMN `report_type` ENUM('weekly', 'monthly', 'incident', 'compilation') NOT NULL DEFAULT 'weekly'");
        } catch (\Throwable $e) {
        }
    }
};

