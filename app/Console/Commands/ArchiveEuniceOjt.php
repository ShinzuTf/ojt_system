<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\PastOjtRecord;
use App\Models\OjtPlacement;
use App\Models\OjtInfo;

class ArchiveEuniceOjt extends Command
{
    protected $signature = 'ojt:archive-eunice';
    protected $description = 'Archive Eunice Garcia to past OJT records (OJT History)';

    public function handle()
    {
        $student = User::where('email', 'eg5460779@gmail.com')
            ->orWhere(function ($q) {
                $q->where('fname', 'like', '%Eunice%')
                  ->where('lname', 'like', '%garcia%');
            })
            ->first();

        if (!$student) {
            $this->error('Student Eunice Garcia not found.');
            return 1;
        }

        $adminId = User::where('role', 'admin')->value('id') ?? 1;

        // 1. Remove old past records for Eunice
        PastOjtRecord::where('user_id', $student->id)->delete();

        // 2. Create Past OJT Record
        PastOjtRecord::create([
            'user_id'            => $student->id,
            'student_number'     => $student->ojtInfo?->student_number ?? '00037738',
            'course'             => $student->ojtInfo?->course ?? 'BSIT',
            'year_level'         => $student->ojtInfo?->year_level ?? 4,
            'school_year'        => 'SY-2025-2026',
            'semester'           => '1st Semester',
            'company_name'       => 'Office',
            'company_email'      => 'office@company.com',
            'company_address'    => 'Company Office, Lingayen, Pangasinan',
            'supervisor_name'    => 'Camacho, Rachelle',
            'supervisor_contact' => '09123456789',
            'ojt_start'          => '2026-10-19',
            'ojt_end'            => '2026-11-09',
            'required_hours'     => 720,
            'rendered_hours'     => 720,
            'ojt_status'         => 'completed',
            'archived_at'        => now(),
            'archived_by'        => $adminId,
            'archive_notes'      => 'Successfully completed 720 OJT hours with approved evaluations, weekly/monthly reports, and final completion manuscript.',
        ]);

        // 3. Update OJT Placement
        OjtPlacement::where('student_id', $student->id)->update([
            'status' => 'completed',
        ]);

        // 4. Update OJT Info
        OjtInfo::where('user_id', $student->id)->update([
            'ojt_status'     => 'completed',
            'rendered_hours' => 720,
            'school_year'    => '2025-2026',
            'semester'       => '1st Semester',
        ]);

        // 5. Update user status to inactive (past OJT trainee)
        $student->update(['status' => 'inactive']);

        $this->info("✓ Successfully archived Eunice Garcia to OJT History (Past OJT Record)!");
        return 0;
    }
}

