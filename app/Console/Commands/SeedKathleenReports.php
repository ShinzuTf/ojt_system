<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Report;
use App\Models\OjtPlacement;
use App\Models\Evaluation;
use App\Models\Grade;

class SeedKathleenReports extends Command
{
    protected $signature = 'ojt:seed-kathleen-reports';
    protected $description = 'Seed weekly, monthly, and final completion reports, evaluations, and grades for Kathleen Joy De Vera';

    public function handle()
    {
        $student = User::where('email', 'kathleenjoy.devera21@gmail.com')
            ->orWhere(function ($q) {
                $q->where('fname', 'like', '%Kathleen%')
                  ->where('lname', 'like', '%Vera%');
            })
            ->first();

        if (!$student) {
            $this->error('Student Kathleen Joy De Vera not found.');
            return 1;
        }

        $placement = OjtPlacement::where('student_id', $student->id)->latest()->first();
        $reviewerId = $placement?->coordinator_id ?? ($placement?->supervisor_id ?? User::whereIn('role', ['admin', 'coordinator', 'school_coordinator'])->value('id'));

        $this->info("Seeding reports for student #{$student->id} ({$student->fname} {$student->lname})...");

        // Delete old reports for this student to avoid duplicates
        Report::where('submitted_by', $student->id)->delete();

        $reportsData = [
            [
                'submitted_by' => $student->id,
                'report_type' => 'weekly',
                'file_name' => 'Kathleen_Joy_De_Vera_Weekly_Report_Week_1.pdf',
                'file_path' => 'reports/' . $student->id . '/Kathleen_Joy_De_Vera_Weekly_Report_Week_1.pdf',
                'file_type' => 'pdf',
                'report_period_start' => '2026-10-19',
                'report_period_end' => '2026-10-23',
                'accomplishments' => 'Company orientation, workplace onboarding, safety guidelines briefing, and initial configuration of assigned IT workstation and productivity tools.',
                'activities' => 'Attended company onboarding, reviewed network topology, configured local office productivity suite and ticketing credentials.',
                'challenges' => 'Adjusting to office protocols and unfamiliar technical deployment environment.',
                'learnings' => 'Familiarized with data privacy compliance, workplace etiquette, and IT incident logging workflows.',
                'recommendations' => 'Maintain daily logs of all workstation diagnostic procedures.',
                'status' => 'approved',
                'reviewed_by' => $reviewerId,
                'reviewer_comments' => 'Comprehensive week 1 submission. Demonstrated quick adaptation to the company work environment.',
                'reviewed_at' => '2026-10-24 09:30:00',
                'created_at' => '2026-10-23 16:45:00',
                'updated_at' => '2026-10-24 09:30:00',
            ],
            [
                'submitted_by' => $student->id,
                'report_type' => 'weekly',
                'file_name' => 'Kathleen_Joy_De_Vera_Weekly_Report_Week_2.pdf',
                'file_path' => 'reports/' . $student->id . '/Kathleen_Joy_De_Vera_Weekly_Report_Week_2.pdf',
                'file_type' => 'pdf',
                'report_period_start' => '2026-10-26',
                'report_period_end' => '2026-10-30',
                'accomplishments' => 'Assisted in database record verification, network cable management, and daily workstation hardware and software troubleshooting.',
                'activities' => 'Monitored internal server status, assisted staff members with printer and network connectivity, verified daily backup logs.',
                'challenges' => 'Resolving intermittent network connectivity issues across multiple desktop units.',
                'learnings' => 'Hands-on experience in LAN cabling diagnostics, basic IP configuration, and peripheral troubleshooting.',
                'recommendations' => 'Label network cables systematically to speed up maintenance routing.',
                'status' => 'approved',
                'reviewed_by' => $reviewerId,
                'reviewer_comments' => 'Good technical initiative and active assistance to the IT team.',
                'reviewed_at' => '2026-10-31 10:15:00',
                'created_at' => '2026-10-30 17:00:00',
                'updated_at' => '2026-10-31 10:15:00',
            ],
            [
                'submitted_by' => $student->id,
                'report_type' => 'monthly',
                'file_name' => 'Kathleen_Joy_De_Vera_Monthly_Report_October_2026.pdf',
                'file_path' => 'reports/' . $student->id . '/Kathleen_Joy_De_Vera_Monthly_Report_October_2026.pdf',
                'file_type' => 'pdf',
                'report_period_start' => '2026-10-01',
                'report_period_end' => '2026-10-31',
                'accomplishments' => 'Monthly Accomplishment Report for October: Completed 360 cumulative OJT hours. Handled hardware maintenance, software patch rollout, asset inventory updates, and office server room monitoring.',
                'activities' => 'Conducted bi-weekly computer laboratory and office audit, verified software licenses, assisted senior IT personnel in server backup testing.',
                'challenges' => 'Managing multiple concurrent support requests from different department heads.',
                'learnings' => 'Enhanced analytical troubleshooting methodology, customer-facing technical support, and documentation accuracy.',
                'recommendations' => 'Recommended regular preventative dusting and cable organizing in all server stations.',
                'status' => 'approved',
                'reviewed_by' => $reviewerId,
                'reviewer_comments' => 'Consistently punctual and reliable. Exceeded monthly performance expectations.',
                'reviewed_at' => '2026-11-01 11:00:00',
                'created_at' => '2026-10-31 17:30:00',
                'updated_at' => '2026-11-01 11:00:00',
            ],
            [
                'submitted_by' => $student->id,
                'report_type' => 'weekly',
                'file_name' => 'Kathleen_Joy_De_Vera_Weekly_Report_Week_3.pdf',
                'file_path' => 'reports/' . $student->id . '/Kathleen_Joy_De_Vera_Weekly_Report_Week_3.pdf',
                'file_type' => 'pdf',
                'report_period_start' => '2026-11-02',
                'report_period_end' => '2026-11-06',
                'accomplishments' => 'Software installation assistance, preparation of technical user guides, data entry verification, and attendance at weekly IT department sync.',
                'activities' => 'Drafted step-by-step user manual for internal office tools, conducted software audits, and assisted supervisor with report generation.',
                'challenges' => 'Synthesizing complex technical steps into easily digestible guides for non-technical office staff.',
                'learnings' => 'Professional technical writing standards and structured data validation procedures.',
                'recommendations' => 'Implement digital versioning for user manuals to keep instructions up to date.',
                'status' => 'approved',
                'reviewed_by' => $reviewerId,
                'reviewer_comments' => 'The user documentation produced was very clean and well-structured. Commendable output.',
                'reviewed_at' => '2026-11-07 10:00:00',
                'created_at' => '2026-11-06 17:15:00',
                'updated_at' => '2026-11-07 10:00:00',
            ],
            [
                'submitted_by' => $student->id,
                'report_type' => 'monthly',
                'file_name' => 'Kathleen_Joy_De_Vera_Monthly_Report_November_2026.pdf',
                'file_path' => 'reports/' . $student->id . '/Kathleen_Joy_De_Vera_Monthly_Report_November_2026.pdf',
                'file_type' => 'pdf',
                'report_period_start' => '2026-11-01',
                'report_period_end' => '2026-11-09',
                'accomplishments' => 'Monthly Accomplishment Report for November: Successfully completed final OJT phase, fulfilling the required 720 hours. Handled over pending documentation and finalized system logs.',
                'activities' => 'Final task hand-over, data turn-over, exit interview preparation, and supervisor evaluation review.',
                'challenges' => 'Ensuring all project documentation was completely handed over before departure.',
                'learnings' => 'Mastery in workplace communication, technical problem-solving, and professional ethics.',
                'recommendations' => 'Keep digital copies of all completed project turn-overs.',
                'status' => 'approved',
                'reviewed_by' => $reviewerId,
                'reviewer_comments' => 'Outstanding completion of all assigned monthly targets. All required hours verified.',
                'reviewed_at' => '2026-11-09 16:30:00',
                'created_at' => '2026-11-09 15:30:00',
                'updated_at' => '2026-11-09 16:30:00',
            ],
            [
                'submitted_by' => $student->id,
                'report_type' => 'compilation',
                'file_name' => 'Kathleen_Joy_De_Vera_Final_OJT_Completion_Report.pdf',
                'file_path' => 'reports/' . $student->id . '/Kathleen_Joy_De_Vera_Final_OJT_Completion_Report.pdf',
                'file_type' => 'pdf',
                'report_period_start' => '2026-10-19',
                'report_period_end' => '2026-11-09',
                'accomplishments' => 'Official OJT Final Completion Report & Narrative Manuscript: Comprehensive documentation of the entire 720-hour on-the-job training period. Includes daily activity summaries, technical competencies acquired, problem-solving case studies, supervisor performance evaluation, and official Certificate of OJT Completion.',
                'activities' => 'Full 720-hour OJT practicum completion across technical support, system maintenance, and office IT operations.',
                'challenges' => 'Balancing diverse technical demands and maintaining high accuracy across 720 hours.',
                'learnings' => 'Complete technical and professional readiness for career entry in Information Technology.',
                'recommendations' => 'Highly recommended for future IT technical roles based on exemplary practicum performance.',
                'status' => 'approved',
                'reviewed_by' => $reviewerId,
                'reviewer_comments' => 'Final OJT Completion Report officially approved and endorsed. Requirements 100% satisfied.',
                'reviewed_at' => '2026-11-10 08:00:00',
                'created_at' => '2026-11-09 18:00:00',
                'updated_at' => '2026-11-10 08:00:00',
            ],
        ];

        foreach ($reportsData as $data) {
            Report::create($data);
        }

        // Add / Update Evaluations
        Evaluation::where('student_id', $student->id)->delete();

        // Company Evaluation
        Evaluation::create([
            'student_id' => $student->id,
            'supervisor_id' => $reviewerId,
            'program' => 'BSIT',
            'period_from' => '2026-10-19',
            'period_to' => '2026-11-09',
            'total_hours_work' => 720,
            'department' => 'IT Department',
            'indicator_scores' => ['attendance' => 90, 'dependability' => 88, 'quality_of_work' => 88, 'initiative' => 86, 'cooperation' => 88],
            'average_percentage' => 88.00,
            'adjectival_rating' => 'Very Satisfactory',
            'remarks' => 'Demonstrated excellent technical aptitude, punctuality, and professionalism throughout the 720 hours.',
            'supervisor_designation' => 'IT Supervisor',
            'head_of_office_name' => 'Engr. Rachelle Camacho',
            'head_of_office_position' => 'Department Head',
            'evaluation_date' => '2026-11-09',
        ]);

        // School Evaluation
        Evaluation::create([
            'student_id' => $student->id,
            'supervisor_id' => $reviewerId,
            'program' => 'BSIT',
            'period_from' => '2026-10-19',
            'period_to' => '2026-11-09',
            'total_hours_work' => 720,
            'department' => 'CCS Department',
            'indicator_scores' => ['interview_score' => 93, 'soft_bound_grade' => 95],
            'average_percentage' => 94.00,
            'adjectival_rating' => 'Outstanding',
            'remarks' => 'Very articulate defense in oral interview. Soft bound manuscript was well-researched, cleanly organized, and meets all institutional criteria.',
            'supervisor_designation' => 'OJT Coordinator',
            'head_of_office_name' => 'Jay Rafol',
            'head_of_office_position' => 'School OJT Coordinator',
            'evaluation_date' => '2026-11-10',
        ]);

        // Add / Update Grade
        Grade::where('student_id', $student->id)->delete();
        Grade::create([
            'student_id' => $student->id,
            'placement_id' => $placement?->id,
            'computed_by' => $reviewerId,
            'interview_grade' => 93,
            'supervisor_evaluation_score' => 88.00,
            'coordinator_evaluation_score' => 94.00,
            'final_grade' => 91.00,
            'status' => 'completed',
            'remarks' => 'Successfully fulfilled all 720 OJT hours, submitted all weekly/monthly/final reports, and completed oral interview and manuscript defense.',
        ]);

        if ($placement) {
            $placement->update(['status' => 'completed']);
        }

        $this->info("✓ Successfully seeded 6 reports, 2 evaluations, and final grade (91.00 PASSED) for Kathleen Joy De Vera!");
        return 0;
    }
}

