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
        Schema::table('reports', function (Blueprint $table) {
            if (!Schema::hasColumn('reports', 'file_name')) {
                $table->string('file_name', 255)->nullable()->after('file_type');
            }
            // Make accomplishments nullable since report content is in the uploaded file
            $table->text('accomplishments')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            if (Schema::hasColumn('reports', 'file_name')) {
                $table->dropColumn('file_name');
            }
            $table->text('accomplishments')->nullable(false)->change();
        });
    }
};
