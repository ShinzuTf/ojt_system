<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Report;
use App\Models\OjtPlacement;

class SeedEuniceReports extends Command
{
    protected $signature = 'ojt:seed-eunice-reports';
    protected $description = 'Seed weekly, monthly, and final completion reports for Eunice Garcia';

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

        $placement = OjtPlacement::where('student_id', $student->id)->latest()->first();
        $reviewerId = $placement?->coordinator_id ?? ($placement?->supervisor_id ?? User::whereIn('role', ['admin', 'coordinator'])->value('id'));

        $this->info("Seeding reports for student #{$student->id} ({$student->fname} {$student->lname})...");

        // Delete any existing sample reports for this student to avoid duplicates
        Report::where('submitted_by', $student->id)->delete();

        $reportsData = [
            [
                'submitted_by' => $student->id,
                'report_type' => 'weekly',
                'file_name' => 'Eunice_Garcia_Weekly_Report_Week_1.pdf',
                'file_path' => 'reports/' . $student->id . '/Eunice_Garcia_Weekly_Report_Week_1.pdf',
                'file_type' => 'pdf',
                'report_period_start' => '2026-10-19',
                'report_period_end' => '2026-10-23',
                'accomplishments' => 'Company orientation, workplace setup, security briefing, and initial workstation software configurations under IT supervision.',
                'activities' => 'Attended company onboarding, reviewed network topology, configured local development environment.',
                'learnings' => 'Familiarized with office protocols, data privacy guidelines, and technical ticketing workflows.',
                'status' => 'approved',
                'reviewed_by' => $reviewerId,
                'reviewer_comments' => 'Well-organized report and on-time submission. Good start on your orientation week.',
                'reviewed_at' => '2026-10-24 09:30:00',
                'created_at' => '2026-10-23 16:45:00',
                'updated_at' => '2026-10-24 09:30:00',
            ],
            [
                'submitted_by' => $student->id,
                'report_type' => 'weekly',
                'file_name' => 'Eunice_Garcia_Weekly_Report_Week_2.pdf',
                'file_path' => 'reports/' . $student->id . '/Eunice_Garcia_Weekly_Report_Week_2.pdf',
                'file_type' => 'pdf',
                'report_period_start' => '2026-10-26',
                'report_period_end' => '2026-10-30',
                'accomplishments' => 'Assisted IT team in routine database backups, hardware maintenance, network troubleshooting, and workstation diagnostics.',
                'activities' => 'LAN cable crimping, workstation OS updates, troubleshooting network connectivity issues.',
                'learnings' => 'Gained hands-on skills in local network diagnostics and proactive system maintenance.',
                'status' => 'approved',
                'reviewed_by' => $reviewerId,
                'reviewer_comments' => 'Satisfactory performance in network troubleshooting and hardware maintenance.',
                'reviewed_at' => '2026-10-31 10:15:00',
                'created_at' => '2026-10-30 17:00:00',
                'updated_at' => '2026-10-31 10:15:00',
            ],
            [
                'submitted_by' => $student->id,
                'report_type' => 'monthly',
                'file_name' => 'Eunice_Garcia_Monthly_Report_October_2026.pdf',
                'file_path' => 'reports/' . $student->id . '/Eunice_Garcia_Monthly_Report_October_2026.pdf',
                'file_type' => 'pdf',
                'report_period_start' => '2026-10-01',
                'report_period_end' => '2026-10-31',
                'accomplishments' => 'Monthly Accomplishment Report for October: Completed 360 cumulative hours. Handled 45+ technical support tickets, assisted in server room management, and completed inventory of department IT assets.',
                'activities' => 'Full-time technical support, active directory user provisioning, IT asset inventory.',
                'learnings' => 'Comprehensive integration into daily professional operations and team collaboration.',
                'status' => 'approved',
                'reviewed_by' => $reviewerId,
                'reviewer_comments' => 'Commendable monthly progress. Rendered hours and duties verified by supervisor.',
                'reviewed_at' => '2026-11-01 08:30:00',
                'created_at' => '2026-10-31 17:30:00',
                'updated_at' => '2026-11-01 08:30:00',
            ],
            [
                'submitted_by' => $student->id,
                'report_type' => 'weekly',
                'file_name' => 'Eunice_Garcia_Weekly_Report_Week_3.pdf',
                'file_path' => 'reports/' . $student->id . '/Eunice_Garcia_Weekly_Report_Week_3.pdf',
                'file_type' => 'pdf',
                'report_period_start' => '2026-11-02',
                'report_period_end' => '2026-11-06',
                'accomplishments' => 'Software installation assistance, preparation of technical user guides, data entry verification, and attendance at weekly IT operational meeting.',
                'activities' => 'Drafting user documentation, system patch deployment support, IT equipment check.',
                'learnings' => 'Deepened understanding of documentation standards and software lifecycle maintenance.',
                'status' => 'approved',
                'reviewed_by' => $reviewerId,
                'reviewer_comments' => 'Excellent documentation and proactive participation in team tasks.',
                'reviewed_at' => '2026-11-07 09:45:00',
                'created_at' => '2026-11-06 17:15:00',
                'updated_at' => '2026-11-07 09:45:00',
            ],
            [
                'submitted_by' => $student->id,
                'report_type' => 'monthly',
                'file_name' => 'Eunice_Garcia_Monthly_Report_November_2026.pdf',
                'file_path' => 'reports/' . $student->id . '/Eunice_Garcia_Monthly_Report_November_2026.pdf',
                'file_type' => 'pdf',
                'report_period_start' => '2026-11-01',
                'report_period_end' => '2026-11-09',
                'accomplishments' => 'Monthly Accomplishment Report for November: Successfully completed final OJT phase, fulfilling the required 720 hours. Handed over pending documentation and finalized system logs.',
                'activities' => 'Final task hand-over, data turn-over, exit interview preparation, and supervisor evaluation review.',
                'learnings' => 'Mastery in workplace communication, technical problem-solving, and professional ethics.',
                'status' => 'approved',
                'reviewed_by' => $reviewerId,
                'reviewer_comments' => 'Outstanding completion of all assigned monthly targets. All required hours verified.',
                'reviewed_at' => '2026-11-09 16:30:00',
                'created_at' => '2026-11-09 15:30:00',
                'updated_at' => '2026-11-09 16:30:00',
            ],
            [
                'submitted_by' => $student->id,
                'report_type' => 'monthly',
                'file_name' => 'Eunice_Garcia_Final_OJT_Completion_Report.pdf',
                'file_path' => 'reports/' . $student->id . '/Eunice_Garcia_Final_OJT_Completion_Report.pdf',
                'file_type' => 'pdf',
                'report_period_start' => '2026-10-19',
                'report_period_end' => '2026-11-09',
                'accomplishments' => 'Official OJT Final Completion Report & Narrative Manuscript: Comprehensive documentation of the entire 720-hour on-the-job training period. Includes daily activity summaries, technical competencies acquired, problem-solving case studies, supervisor performance evaluation (Rating 4.3/5), and official Certificate of OJT Completion.',
                'activities' => 'Full 720-hour OJT practicum completion across technical support, system maintenance, and office IT operations.',
                'learnings' => 'Complete technical and professional readiness for career entry in Information Technology.',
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

        $this->info("Successfully seeded 6 reports (3 Weekly, 2 Monthly, 1 Final Completion) for Eunice Garcia!");
        return 0;
    }
}

