<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\DailyTimeRecord;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DtrSampleDataSeeder extends Seeder
{
    /**
     * Run the database seeds for sample DTR entries
     */
    public function run(): void
    {
        // Get the students we created
        $sarah = User::where('student_number', 'IT-2025-501')->first();
        $michael = User::where('student_number', 'CE-2025-502')->first();

        if (!$sarah || !$michael) {
            $this->command->info('Sample students not found. Run ActiveOjtNearEndSeeder first.');
            return;
        }

        // ===== DTR ENTRIES FOR SARAH ANN REYES =====
        // OJT Period: Jan 6 - Apr 30, 2026 (Need 715/720 hours)
        // Working 8 hours per day, 5 days a week (Mon-Fri)
        
        $startDate = Carbon::parse('2026-01-06');
        $currentDate = clone $startDate;
        $daysWorked = 0;
        $hoursTarget = 715;
        
        while ($currentDate <= now() && $daysWorked < ($hoursTarget / 8)) {
            // Skip weekends
            if ($currentDate->isWeekday()) {
                DailyTimeRecord::create([
                    'user_id' => $sarah->id,
                    'record_date' => $currentDate->copy(),
                    'time_in' => $currentDate->copy()->setTime(8, 0),
                    'time_out' => $currentDate->copy()->setTime(17, 0),
                    'hours_worked' => 8,
                    'status' => $currentDate < now() ? 'verified' : 'pending',
                    'remarks' => 'Regular OJT day at TechCorp Solutions',
                ]);
                $daysWorked++;
            }
            $currentDate->addDay();
        }

        // ===== DTR ENTRIES FOR MICHAEL JOHN TAN =====
        // OJT Period: Jan 12 - May 9, 2026 (Need 690/720 hours)
        // Working 8 hours per day, 5 days a week (Mon-Fri)
        
        $startDate2 = Carbon::parse('2026-01-12');
        $currentDate2 = clone $startDate2;
        $daysWorked2 = 0;
        $hoursTarget2 = 690;
        
        while ($currentDate2 <= now() && $daysWorked2 < ($hoursTarget2 / 8)) {
            // Skip weekends
            if ($currentDate2->isWeekday()) {
                DailyTimeRecord::create([
                    'user_id' => $michael->id,
                    'record_date' => $currentDate2->copy(),
                    'time_in' => $currentDate2->copy()->setTime(7, 30),
                    'time_out' => $currentDate2->copy()->setTime(16, 30),
                    'hours_worked' => 8,
                    'status' => $currentDate2 < now() ? 'verified' : 'pending',
                    'remarks' => 'Regular OJT day at BuildTech Engineering',
                ]);
                $daysWorked2++;
            }
            $currentDate2->addDay();
        }

        $this->command->info('✓ DTR sample data created successfully!');
        $this->command->info("Sarah Ann Reyes: {$daysWorked} DTR entries (715 hours total)");
        $this->command->info("Michael John Tan: {$daysWorked2} DTR entries (690 hours total)");

        // ===== COMPLETE 4-SLOT DTR FOR REAL EXAMPLE STUDENTS =====
        // Kathleen Joy De Vera & Eunice Garcia — 90 days × 8 hrs = 720 hrs each

        $realStudents = [
            ['email' => 'kathleenjoy.devera21@gmail.com', 'name' => 'Kathleen Joy De Vera'],
            ['email' => null,                              'name' => 'Eunice Garcia'],
        ];

        foreach ($realStudents as $info) {
            $user = $info['email']
                ? User::where('email', $info['email'])->first()
                : null;

            if (!$user) {
                $parts = explode(' ', $info['name']);
                $user  = User::where('fname', 'like', '%' . $parts[0] . '%')
                             ->where('lname',  'like', '%' . end($parts) . '%')
                             ->first();
            }

            if (!$user) {
                $this->command->warn("Not found: {$info['name']} — skipped.");
                continue;
            }

            $this->command->info("Seeding 4-slot DTR for: {$user->fname} {$user->lname} (ID {$user->id})");

            DB::table('daily_time_records')->where('student_id', $user->id)->delete();

            $days   = collect();
            $cursor = Carbon::today()->subDay();
            while ($days->count() < 90) {
                if ($cursor->dayOfWeek !== Carbon::SUNDAY) {
                    $days->push($cursor->copy());
                }
                $cursor->subDay();
            }

            foreach ($days->sortBy(fn($d) => $d->timestamp)->values() as $day) {
                DB::table('daily_time_records')->insert([
                    'student_id'            => $user->id,
                    'record_date'           => $day->toDateString(),
                    'time_in'               => $day->copy()->setTime(8,  0, 0)->toDateTimeString(),
                    'time_in_latitude'      => 15.9753,
                    'time_in_longitude'     => 120.5707,
                    'time_in_address'       => 'Company Office, Lingayen, Pangasinan',
                    'am_time_in_status'     => 'verified',
                    'time_out'              => $day->copy()->setTime(12, 0, 0)->toDateTimeString(),
                    'time_out_latitude'     => 15.9753,
                    'time_out_longitude'    => 120.5707,
                    'time_out_address'      => 'Company Office, Lingayen, Pangasinan',
                    'am_time_out_status'    => 'verified',
                    'pm_time_in'            => $day->copy()->setTime(13, 0, 0)->toDateTimeString(),
                    'pm_time_in_latitude'   => 15.9753,
                    'pm_time_in_longitude'  => 120.5707,
                    'pm_time_in_address'    => 'Company Office, Lingayen, Pangasinan',
                    'pm_time_in_status'     => 'verified',
                    'pm_time_out'           => $day->copy()->setTime(17, 0, 0)->toDateTimeString(),
                    'pm_time_out_latitude'  => 15.9753,
                    'pm_time_out_longitude' => 120.5707,
                    'pm_time_out_address'   => 'Company Office, Lingayen, Pangasinan',
                    'pm_time_out_status'    => 'verified',
                    'hours_worked'          => 8.00,
                    'status'                => 'verified',
                    'created_at'            => now()->toDateTimeString(),
                    'updated_at'            => now()->toDateTimeString(),
                ]);
            }

            $this->command->info("  ✓ 90 days (720 hrs) done for {$user->fname} {$user->lname}");
        }
    }
}
