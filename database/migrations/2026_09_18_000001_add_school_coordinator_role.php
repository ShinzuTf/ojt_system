<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // For MySQL, modify the enum to include school_coordinator
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('student', 'supervisor', 'coordinator', 'admin', 'school_coordinator') DEFAULT 'student'");
    }

    public function down(): void
    {
        // Remove school_coordinator from enum
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('student', 'supervisor', 'coordinator', 'admin') DEFAULT 'student'");
    }
};
