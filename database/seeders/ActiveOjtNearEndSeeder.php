<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\OjtInfo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class ActiveOjtNearEndSeeder extends Seeder
{
    /**
     * Run the database seeds for students with active OJT near completion
     */
    public function run(): void
    {
        // ===== STUDENT 1: Sarah Ann Reyes =====
        // OJT started: Jan 6 - April 30, 2026 (almost done, 715/720 hours)
        $student1 = User::create([
            'fname' => 'Sarah',
            'mname' => 'Ann',
            'lname' => 'Reyes',
            'email' => 'sarah.ann.reyes@ojt.local',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'student_number' => 'IT-2025-501',
            'course' => 'BS IT',
            'year_level' => 4,
            'status' => 'active',
        ]);

        // Supervisor 1: Jose Miguel Santos
        User::create([
            'fname' => 'Jose',
            'mname' => 'Miguel',
            'lname' => 'Santos',
            'email' => 'jose.miguel.santos@techcorp.com',
            'password' => Hash::make('password123'),
            'role' => 'supervisor',
            'status' => 'active',
        ]);

        // OJT Info for Student 1 - Active, almost done
        OjtInfo::create([
            'user_id' => $student1->id,
            'student_number' => 'IT-2025-501',
            'course' => 'BS IT',
            'year_level' => 4,
            'company_name' => 'TechCorp Solutions',
            'company_email' => 'hr@techcorp.com',
            'company_address' => '789 Digital Park, Makati',
            'supervisor_name' => 'Jose Miguel Santos',
            'supervisor_contact' => '09456789123',
            'ojt_start' => Carbon::parse('2026-01-06'),
            'ojt_end' => Carbon::parse('2026-04-30'),
            'required_hours' => 720,
            'rendered_hours' => 715,
            'ojt_status' => 'ongoing',
        ]);

        // ===== STUDENT 2: Michael John Tan =====
        // OJT started: Jan 12 - May 9, 2026 (almost done, 690/720 hours)
        $student2 = User::create([
            'fname' => 'Michael',
            'mname' => 'John',
            'lname' => 'Tan',
            'email' => 'michael.john.tan@ojt.local',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'student_number' => 'CE-2025-502',
            'course' => 'BS CE',
            'year_level' => 4,
            'status' => 'active',
        ]);

        // Supervisor 2: Angela Maria Cruz
        User::create([
            'fname' => 'Angela',
            'mname' => 'Maria',
            'lname' => 'Cruz',
            'email' => 'angela.maria.cruz@buildtech.com',
            'password' => Hash::make('password123'),
            'role' => 'supervisor',
            'status' => 'active',
        ]);

        // OJT Info for Student 2 - Active, almost done
        OjtInfo::create([
            'user_id' => $student2->id,
            'student_number' => 'CE-2025-502',
            'course' => 'BS CE',
            'year_level' => 4,
            'company_name' => 'BuildTech Engineering',
            'company_email' => 'hr@buildtech.com',
            'company_address' => '321 Construction Ave, BGC',
            'supervisor_name' => 'Angela Maria Cruz',
            'supervisor_contact' => '09567890234',
            'ojt_start' => Carbon::parse('2026-01-12'),
            'ojt_end' => Carbon::parse('2026-05-09'),
            'required_hours' => 720,
            'rendered_hours' => 690,
            'ojt_status' => 'ongoing',
        ]);

        $this->command->info('✓ Active OJT sample data created successfully!');
        $this->command->info('Student 1: Sarah Ann Reyes (IT-2025-501) - 715/720 hours (99.3% done) - Ends Apr 30');
        $this->command->info('Student 2: Michael John Tan (CE-2025-502) - 690/720 hours (95.8% done) - Ends May 9');
    }
}
