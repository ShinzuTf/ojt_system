<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('certifications');
    }

    public function down(): void
    {
        Schema::create('certifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('placement_id')->constrained('ojt_placements')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('issued_by')->constrained('users');
            $table->date('certification_date');
            $table->unsignedInteger('actual_hours_worked')->default(0);
            $table->decimal('final_rating', 3, 2)->nullable();
            $table->text('remarks')->nullable();
            $table->string('status')->default('submitted');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('certificate_path')->nullable();
            $table->string('certificate_file_name')->nullable();
            $table->timestamps();
        });
    }
};
