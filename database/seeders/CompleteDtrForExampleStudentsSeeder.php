<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\User;

class CompleteDtrForExampleStudentsSeeder extends Seeder
{
    /**
     * Seed 90 working days (Mon–Sat) of fully-verified 4-slot DTR for example students.
     * AM In 08:00 → AM Out 12:00 → PM In 13:00 → PM Out 17:00 = 8 hrs/day × 90 = 720 hrs
     */
    public function run(): void
    {
        $students = [
            ['email' => 'kathleenjoy.devera21@gmail.com', 'name' => 'Kathleen Joy De Vera'],
            ['email' => null,                              'name' => 'Eunice Garcia'],
        ];

        foreach ($students as $info) {
            // Find user by email first, then by name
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

            $this->command->info("Seeding: {$user->fname} {$user->lname} (ID {$user->id})");

            // Clear old records
            DB::table('daily_time_records')->where('student_id', $user->id)->delete();

            // Build 90 Mon–Sat days ending yesterday
            $days   = collect();
            $cursor = Carbon::today()->subDay();

            while ($days->count() < 90) {
                if ($cursor->dayOfWeek !== Carbon::SUNDAY) {
                    $days->push($cursor->copy());
                }
                $cursor->subDay();
            }

            // Insert oldest-first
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

            $this->command->info("  ✓ 90 days (720 hrs) created for {$user->fname} {$user->lname}");
        }
    }
}
