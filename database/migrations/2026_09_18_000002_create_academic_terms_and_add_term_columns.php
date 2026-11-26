<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create academic_terms table
        if (!Schema::hasTable('academic_terms')) {
            Schema::create('academic_terms', function (Blueprint $table) {
                $table->id();
                $table->string('school_year', 20); // e.g., '2025-2026'
                $table->string('semester', 30);    // '1st Semester', '2nd Semester', 'Summer'
                $table->boolean('is_active')->default(true);
                $table->timestamp('started_at')->useCurrent();
                $table->timestamp('ended_at')->nullable();
                $table->unsignedBigInteger('started_by')->nullable();
                $table->unsignedBigInteger('ended_by')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('started_by')->references('id')->on('users')->nullOnDelete();
                $table->foreign('ended_by')->references('id')->on('users')->nullOnDelete();
                $table->index(['school_year', 'semester']);
                $table->index('is_active');
            });

            // Seed initial active academic term (2025-2026, 1st Semester)
            DB::table('academic_terms')->insert([
                'school_year' => '2025-2026',
                'semester' => '1st Semester',
                'is_active' => true,
                'started_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 2. Add school_year & semester to ojt_info
        if (Schema::hasTable('ojt_info')) {
            Schema::table('ojt_info', function (Blueprint $table) {
                if (!Schema::hasColumn('ojt_info', 'school_year')) {
                    $table->string('school_year', 20)->nullable()->after('year_level');
                }
                if (!Schema::hasColumn('ojt_info', 'semester')) {
                    $table->string('semester', 30)->nullable()->after('school_year');
                }
            });

            // Populate existing ojt_info records with initial term
            DB::table('ojt_info')->whereNull('school_year')->update([
                'school_year' => '2025-2026',
                'semester' => '1st Semester',
            ]);
        }

        // 3. Add school_year & semester to ojt_placements
        if (Schema::hasTable('ojt_placements')) {
            Schema::table('ojt_placements', function (Blueprint $table) {
                if (!Schema::hasColumn('ojt_placements', 'school_year')) {
                    $table->string('school_year', 20)->nullable()->after('coordinator_id');
                }
                if (!Schema::hasColumn('ojt_placements', 'semester')) {
                    $table->string('semester', 30)->nullable()->after('school_year');
                }
            });

            DB::table('ojt_placements')->whereNull('school_year')->update([
                'school_year' => '2025-2026',
                'semester' => '1st Semester',
            ]);
        }

        // 4. Add school_year & semester to past_ojt_records
        if (Schema::hasTable('past_ojt_records')) {
            Schema::table('past_ojt_records', function (Blueprint $table) {
                if (!Schema::hasColumn('past_ojt_records', 'school_year')) {
                    $table->string('school_year', 20)->nullable()->after('year_level');
                }
                if (!Schema::hasColumn('past_ojt_records', 'semester')) {
                    $table->string('semester', 30)->nullable()->after('school_year');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('past_ojt_records')) {
            Schema::table('past_ojt_records', function (Blueprint $table) {
                if (Schema::hasColumn('past_ojt_records', 'semester')) {
                    $table->dropColumn('semester');
                }
                if (Schema::hasColumn('past_ojt_records', 'school_year')) {
                    $table->dropColumn('school_year');
                }
            });
        }

        if (Schema::hasTable('ojt_placements')) {
            Schema::table('ojt_placements', function (Blueprint $table) {
                if (Schema::hasColumn('ojt_placements', 'semester')) {
                    $table->dropColumn('semester');
                }
                if (Schema::hasColumn('ojt_placements', 'school_year')) {
                    $table->dropColumn('school_year');
                }
            });
        }

        if (Schema::hasTable('ojt_info')) {
            Schema::table('ojt_info', function (Blueprint $table) {
                if (Schema::hasColumn('ojt_info', 'semester')) {
                    $table->dropColumn('semester');
                }
                if (Schema::hasColumn('ojt_info', 'school_year')) {
                    $table->dropColumn('school_year');
                }
            });
        }

        Schema::dropIfExists('academic_terms');
    }
};
