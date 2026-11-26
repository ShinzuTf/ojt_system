<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\OjtInfo;
use App\Models\OjtPlacement;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Update users table course column
        DB::table('users')
            ->whereIn('course', ['CS', 'BSCS'])
            ->update(['course' => 'BSCS']);

        // 2. Update ojt_info table
        DB::table('ojt_info')
            ->whereIn('course', ['CS', 'BSCS'])
            ->update([
                'course' => 'BSCS',
                'required_hours' => 240,
            ]);

        // 3. Update ojt_placements for BSCS students
        $bscsUserIds = DB::table('users')
            ->whereIn('course', ['CS', 'BSCS'])
            ->pluck('id');

        if ($bscsUserIds->isNotEmpty()) {
            DB::table('ojt_placements')
                ->whereIn('student_id', $bscsUserIds)
                ->update(['total_required_hours' => 240]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No reverse action needed
    }
};
