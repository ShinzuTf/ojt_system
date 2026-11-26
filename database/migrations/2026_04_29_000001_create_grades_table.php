<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Final grades for students - computed from interview, supervisor, and coordinator evaluations
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('placement_id')->nullable();
            $table->unsignedBigInteger('computed_by'); // coordinator who computed the grade
            
            // Individual components (0-100)
            $table->tinyInteger('interview_grade')->nullable(); // 0-100, input by coordinator
            $table->decimal('supervisor_evaluation_score', 5, 2)->nullable(); // 0-100, computed from 5 ratings
            $table->decimal('coordinator_evaluation_score', 5, 2)->nullable(); // 0-100, computed from 5 ratings
            
            // Final grade (0-100)
            $table->decimal('final_grade', 5, 2); // computed as weighted average
            
            // Status
            $table->enum('status', ['pending', 'completed'])->default('completed');
            
            // Remarks
            $table->text('remarks')->nullable();
            
            $table->timestamps();
            
            $table->foreign('student_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('placement_id')->references('id')->on('ojt_placements')->onDelete('set null');
            $table->foreign('computed_by')->references('id')->on('users')->onDelete('cascade');
            
            // Only one grade per student per placement
            $table->unique(['student_id', 'placement_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
