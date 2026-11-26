-- ==============================================================================
-- Archive Eunice Garcia to OJT History (Past OJT Record)
-- I-run ito sa phpMyAdmin SQL tab sa Hostinger (ccsojt.com)
-- ==============================================================================

-- 1. Kunin ang User ID ni Eunice Garcia at Admin ID
SET @student_id = (SELECT id FROM users WHERE email = 'eg5460779@gmail.com' LIMIT 1);
SET @student_id = IFNULL(@student_id, 15);

SET @admin_id = (SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1);
SET @admin_id = IFNULL(@admin_id, 1);

-- 2. Siguraduhing may school_year at semester columns sa past_ojt_records
ALTER TABLE `past_ojt_records` ADD COLUMN IF NOT EXISTS `school_year` VARCHAR(20) NULL AFTER `year_level`;
ALTER TABLE `past_ojt_records` ADD COLUMN IF NOT EXISTS `semester` VARCHAR(30) NULL AFTER `school_year`;

-- 3. Tanggalin ang lumang record para maiwasan ang duplicate
DELETE FROM past_ojt_records WHERE user_id = @student_id;

-- 4. I-insert si Eunice Garcia sa past_ojt_records (OJT History)
INSERT INTO past_ojt_records (
    user_id,
    student_number,
    course,
    year_level,
    school_year,
    semester,
    company_name,
    company_email,
    company_address,
    supervisor_name,
    supervisor_contact,
    ojt_start,
    ojt_end,
    required_hours,
    rendered_hours,
    ojt_status,
    archived_at,
    archived_by,
    archive_notes,
    created_at,
    updated_at
) VALUES (
    @student_id,
    '00037738',
    'BSIT',
    4,
    'SY-2025-2026',
    '1st Semester',
    'Office',
    'office@company.com',
    'Company Office, Lingayen, Pangasinan',
    'Camacho, Rachelle',
    '09123456789',
    '2026-10-19',
    '2026-11-09',
    720,
    720,
    'completed',
    NOW(),
    @admin_id,
    'Successfully completed 720 OJT hours with approved evaluations, weekly/monthly reports, and final completion manuscript.',
    NOW(),
    NOW()
);

-- 5. I-update ang OJT Placement status sa 'completed'
UPDATE ojt_placements 
SET status = 'completed', 
    updated_at = NOW() 
WHERE student_id = @student_id;

-- 6. I-update ang OJT Info status sa 'completed'
UPDATE ojt_info 
SET ojt_status = 'completed',
    rendered_hours = 720,
    school_year = '2025-2026',
    semester = '1st Semester',
    updated_at = NOW()
WHERE user_id = @student_id;

-- 7. I-set ang status ni Eunice bilang 'inactive' (Finished/Past OJT Trainee)
UPDATE users 
SET status = 'inactive', 
    updated_at = NOW() 
WHERE id = @student_id;

