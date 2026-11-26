<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            if (!Schema::hasColumn('evaluations', 'program')) {
                $table->string('program')->nullable()->after('supervisor_id');
            }
            if (!Schema::hasColumn('evaluations', 'period_from')) {
                $table->date('period_from')->nullable()->after('program');
            }
            if (!Schema::hasColumn('evaluations', 'period_to')) {
                $table->date('period_to')->nullable()->after('period_from');
            }
            if (!Schema::hasColumn('evaluations', 'total_hours_work')) {
                $table->integer('total_hours_work')->nullable()->after('period_to');
            }
            if (!Schema::hasColumn('evaluations', 'department')) {
                $table->string('department')->nullable()->after('total_hours_work');
            }
            if (!Schema::hasColumn('evaluations', 'indicator_scores')) {
                $table->json('indicator_scores')->nullable()->after('department');
            }
            if (!Schema::hasColumn('evaluations', 'average_percentage')) {
                $table->decimal('average_percentage', 5, 2)->nullable()->after('indicator_scores');
            }
            if (!Schema::hasColumn('evaluations', 'adjectival_rating')) {
                $table->string('adjectival_rating')->nullable()->after('average_percentage');
            }
            if (!Schema::hasColumn('evaluations', 'remarks')) {
                $table->text('remarks')->nullable()->after('adjectival_rating');
            }
            if (!Schema::hasColumn('evaluations', 'supervisor_designation')) {
                $table->string('supervisor_designation')->nullable()->after('remarks');
            }
            if (!Schema::hasColumn('evaluations', 'head_of_office_name')) {
                $table->string('head_of_office_name')->nullable()->after('supervisor_designation');
            }
            if (!Schema::hasColumn('evaluations', 'head_of_office_position')) {
                $table->string('head_of_office_position')->nullable()->after('head_of_office_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $cols = [
                'program',
                'period_from',
                'period_to',
                'total_hours_work',
                'department',
                'indicator_scores',
                'average_percentage',
                'adjectival_rating',
                'remarks',
                'supervisor_designation',
                'head_of_office_name',
                'head_of_office_position',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('evaluations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
