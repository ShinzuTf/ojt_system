-- Seed Reports for Eunice Garcia (Student ID = 15 or email = 'eg5460779@gmail.com')
-- Run this in phpMyAdmin SQL tab on Hostinger

SET @student_id = (SELECT id FROM users WHERE email = 'eg5460779@gmail.com' LIMIT 1);
SET @reviewer_id = (SELECT id FROM users WHERE role IN ('admin', 'coordinator') ORDER BY id ASC LIMIT 1);

-- If student_id is null, fallback to 15
SET @student_id = IFNULL(@student_id, 15);
SET @reviewer_id = IFNULL(@reviewer_id, 1);

-- Remove old sample reports for Eunice to prevent duplicates
DELETE FROM reports WHERE submitted_by = @student_id;

-- Insert 6 Realistic Reports: 3 Weekly, 2 Monthly, 1 Final Completion
INSERT INTO reports (
    submitted_by,
    report_type,
    file_name,
    file_path,
    file_type,
    report_period_start,
    report_period_end,
    accomplishments,
    activities,
    challenges,
    learnings,
    recommendations,
    status,
    reviewed_by,
    reviewer_comments,
    reviewed_at,
    created_at,
    updated_at
) VALUES 
-- 1. Week 1 Progress Report
(
    @student_id,
    'weekly',
    'Eunice_Garcia_Weekly_Report_Week_1.pdf',
    CONCAT('reports/', @student_id, '/Eunice_Garcia_Weekly_Report_Week_1.pdf'),
    'pdf',
    '2026-10-19',
    '2026-10-23',
    'Company orientation, workplace setup, security briefing, and initial workstation software configurations under IT supervision.',
    'Attended company onboarding, reviewed network topology, configured local development environment.',
    'Adjusting to office network protocols and development environment.',
    'Familiarized with office protocols, data privacy guidelines, and technical ticketing workflows.',
    'None',
    'approved',
    @reviewer_id,
    'Well-organized report and on-time submission. Good start on your orientation week.',
    '2026-10-24 09:30:00',
    '2026-10-23 16:45:00',
    '2026-10-24 09:30:00'
),
-- 2. Week 2 Progress Report
(
    @student_id,
    'weekly',
    'Eunice_Garcia_Weekly_Report_Week_2.pdf',
    CONCAT('reports/', @student_id, '/Eunice_Garcia_Weekly_Report_Week_2.pdf'),
    'pdf',
    '2026-10-26',
    '2026-10-30',
    'Assisted IT team in routine database backups, hardware maintenance, network troubleshooting, and workstation diagnostics.',
    'LAN cable crimping, workstation OS updates, troubleshooting network connectivity issues.',
    'Intermittent network switch port issue resolved with senior IT.',
    'Gained hands-on skills in local network diagnostics and proactive system maintenance.',
    'Maintain daily backup checklist.',
    'approved',
    @reviewer_id,
    'Satisfactory performance in network troubleshooting and hardware maintenance.',
    '2026-10-31 10:15:00',
    '2026-10-30 17:00:00',
    '2026-10-31 10:15:00'
),
-- 3. October Monthly Accomplishment Report
(
    @student_id,
    'monthly',
    'Eunice_Garcia_Monthly_Report_October_2026.pdf',
    CONCAT('reports/', @student_id, '/Eunice_Garcia_Monthly_Report_October_2026.pdf'),
    'pdf',
    '2026-10-01',
    '2026-10-31',
    'Monthly Accomplishment Report for October: Completed 360 cumulative hours. Handled 45+ technical support tickets, assisted in server room management, and completed inventory of department IT assets.',
    'Full-time technical support, active directory user provisioning, IT asset inventory.',
    'Managing multiple user support requests during peak office hours.',
    'Comprehensive integration into daily professional operations and team collaboration.',
    'Propose automated ticketing queue for common hardware repairs.',
    'approved',
    @reviewer_id,
    'Commendable monthly progress. Rendered hours and duties verified by supervisor.',
    '2026-11-01 08:30:00',
    '2026-10-31 17:30:00',
    '2026-11-01 08:30:00'
),
-- 4. Week 3 Progress Report
(
    @student_id,
    'weekly',
    'Eunice_Garcia_Weekly_Report_Week_3.pdf',
    CONCAT('reports/', @student_id, '/Eunice_Garcia_Weekly_Report_Week_3.pdf'),
    'pdf',
    '2026-11-02',
    '2026-11-06',
    'Software installation assistance, preparation of technical user guides, data entry verification, and attendance at weekly IT operational meeting.',
    'Drafting user documentation, system patch deployment support, IT equipment check.',
    'None',
    'Deepened understanding of documentation standards and software lifecycle maintenance.',
    'Continue updating technical documentation.',
    'approved',
    @reviewer_id,
    'Excellent documentation and proactive participation in team tasks.',
    '2026-11-07 09:45:00',
    '2026-11-06 17:15:00',
    '2026-11-07 09:45:00'
),
-- 5. November Monthly Accomplishment Report
(
    @student_id,
    'monthly',
    'Eunice_Garcia_Monthly_Report_November_2026.pdf',
    CONCAT('reports/', @student_id, '/Eunice_Garcia_Monthly_Report_November_2026.pdf'),
    'pdf',
    '2026-11-01',
    '2026-11-09',
    'Monthly Accomplishment Report for November: Successfully completed final OJT phase, fulfilling the required 720 hours. Handed over pending documentation and finalized system logs.',
    'Final task hand-over, data turn-over, exit interview preparation, and supervisor evaluation review.',
    'Ensuring all project documentation was completely handed over before departure.',
    'Mastery in workplace communication, technical problem-solving, and professional ethics.',
    'Keep digital copies of all completed project turn-overs.',
    'approved',
    @reviewer_id,
    'Outstanding completion of all assigned monthly targets. All required hours verified.',
    '2026-11-09 16:30:00',
    '2026-11-09 15:30:00',
    '2026-11-09 16:30:00'
),
-- 6. Official OJT Completion Report
(
    @student_id,
    'monthly',
    'Eunice_Garcia_Final_OJT_Completion_Report.pdf',
    CONCAT('reports/', @student_id, '/Eunice_Garcia_Final_OJT_Completion_Report.pdf'),
    'pdf',
    '2026-10-19',
    '2026-11-09',
    'Official OJT Final Completion Report & Narrative Manuscript: Comprehensive documentation of the entire 720-hour on-the-job training period. Includes daily activity summaries, technical competencies acquired, problem-solving case studies, supervisor performance evaluation (Rating 4.3/5), and official Certificate of OJT Completion.',
    'Full 720-hour OJT practicum completion across technical support, system maintenance, and office IT operations.',
    'Balancing diverse technical demands and maintaining high accuracy across 720 hours.',
    'Complete technical and professional readiness for career entry in Information Technology.',
    'Highly recommended for future IT technical roles based on exemplary practicum performance.',
    'approved',
    @reviewer_id,
    'Final OJT Completion Report officially approved and endorsed. Requirements 100% satisfied.',
    '2026-11-10 08:00:00',
    '2026-11-09 18:00:00',
    '2026-11-10 08:00:00'
);

