<?php

namespace App\Services;

use App\Models\DailyTimeRecord;
use App\Models\OjtPlacement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use PHPMailer\PHPMailer\PHPMailer;

class DtrMailService
{
    /**
     * Notify company coordinator (supervisor) whenever student clocks In, clocks Out, or submits a Missed DTR Request.
     */
    public static function notifyCoordinatorOfClockEvent(DailyTimeRecord $dtr, string $slot, array $requestedSlots = []): bool
    {
        if ($slot === 'missed_request') {
            return self::notifyCoordinatorOfMissedDtrRequest($dtr, $requestedSlots);
        }

        try {
            $student = $dtr->student ?? User::find($dtr->student_id);
            if (!$student) {
                return false;
            }

            $coordinator = self::getCoordinatorForStudent($student);
            if (!$coordinator || empty($coordinator['email'])) {
                Log::info("DtrMailService: No coordinator email found for student {$student->id} ({$student->student_number})");
                return false;
            }

            $slotLabel = self::getSlotLabel($slot);
            $studentName = $student->full_name ?? ($student->fname . ' ' . $student->lname);
            $studentNumber = $student->student_number ?? ($student->ojtInfo?->student_number ?? 'N/A');
            $date = $dtr->record_date ? Carbon::parse($dtr->record_date)->format('F d, Y') : date('F d, Y');
            $timeVal = self::getSlotTime($dtr, $slot);
            $address = self::getSlotAddress($dtr, $slot);
            $appName = config('app.name', 'PHILCST CCS OJT System');
            $reviewUrl = url('/coordinator/dtr');

            $subject = "DTR Alert: {$studentName} logged {$slotLabel}";

            $body = "
                <div style='font-family: Arial, sans-serif; max-width: 560px; margin: 0 auto; padding: 24px; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff;'>
                    <div style='text-align: center; margin-bottom: 20px; border-bottom: 1px solid #f1f5f9; padding-bottom: 16px;'>
                        <h2 style='color: #4f46e5; margin: 0 0 6px 0; font-size: 20px;'>Student DTR Activity Alert</h2>
                        <p style='color: #64748b; font-size: 13px; margin: 0;'>{$appName}</p>
                    </div>

                    <p style='color: #334155; font-size: 15px;'>Hello <strong>" . htmlspecialchars($coordinator['name']) . "</strong>,</p>
                    <p style='color: #334155; font-size: 14px;'>Student <strong>" . htmlspecialchars($studentName) . "</strong> (" . htmlspecialchars($studentNumber) . ") has just submitted a time entry:</p>

                    <table style='width: 100%; border-collapse: collapse; margin: 20px 0; background: #f8fafc; border-radius: 8px; overflow: hidden;'>
                        <tr style='border-bottom: 1px solid #e2e8f0;'>
                            <td style='padding: 10px 14px; font-weight: bold; color: #475569; width: 35%;'>Time Slot:</td>
                            <td style='padding: 10px 14px; color: #1e1b4b; font-weight: 600;'>{$slotLabel}</td>
                        </tr>
                        <tr style='border-bottom: 1px solid #e2e8f0;'>
                            <td style='padding: 10px 14px; font-weight: bold; color: #475569;'>Date:</td>
                            <td style='padding: 10px 14px; color: #1e293b;'>{$date}</td>
                        </tr>
                        <tr style='border-bottom: 1px solid #e2e8f0;'>
                            <td style='padding: 10px 14px; font-weight: bold; color: #475569;'>Time Logged:</td>
                            <td style='padding: 10px 14px; color: #1e293b; font-weight: 600;'>{$timeVal}</td>
                        </tr>
                        " . ($address ? "
                        <tr>
                            <td style='padding: 10px 14px; font-weight: bold; color: #475569;'>GPS Location:</td>
                            <td style='padding: 10px 14px; color: #1e293b; font-size: 13px;'>" . htmlspecialchars($address) . "</td>
                        </tr>" : "") . "
                    </table>

                    <div style='text-align: center; margin: 26px 0;'>
                        <a href='{$reviewUrl}' style='display: inline-block; background: #4f46e5; color: #ffffff; text-decoration: none; padding: 12px 26px; border-radius: 8px; font-weight: bold; font-size: 14px;'>
                            View Student DTR Records
                        </a>
                    </div>

                    <hr style='border: none; border-top: 1px solid #f1f5f9; margin: 20px 0;' />
                    <p style='color: #94a3b8; font-size: 11px; text-align: center; margin: 0;'>College of Computer Studies &bull; Philippine College of Science and Technology</p>
                </div>
            ";

            return self::sendEmail($coordinator['email'], $coordinator['name'], $subject, $body);
        } catch (\Throwable $e) {
            Log::error('DtrMailService: Failed notifying coordinator of clock event: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send email notification via PHPMailer to the Company Coordinator when a student submits a Missed DTR Request.
     */
    public static function notifyCoordinatorOfMissedDtrRequest(DailyTimeRecord $dtr, array $requestedSlots = []): bool
    {
        try {
            $student = $dtr->student ?? User::find($dtr->student_id);
            if (!$student) {
                return false;
            }

            $coordinator = self::getCoordinatorForStudent($student);
            if (!$coordinator || empty($coordinator['email'])) {
                Log::info("DtrMailService: No coordinator email found for Missed DTR Request by student {$student->id}");
                return false;
            }

            $studentName = $student->full_name ?? ($student->fname . ' ' . $student->lname);
            $studentNumber = $student->student_number ?? ($student->ojtInfo?->student_number ?? 'N/A');
            $companyName = $coordinator['company_name'] ?? ($student->ojtInfo?->company_name ?? 'Assigned Company');
            $date = $dtr->record_date ? Carbon::parse($dtr->record_date)->format('F d, Y (l)') : date('F d, Y');
            $reason = $dtr->notes ?: 'No reason specified.';
            $proofUrl = $dtr->proof_path ? asset($dtr->proof_path) : null;
            $proofFilePath = ($dtr->proof_path && file_exists(public_path($dtr->proof_path)))
                ? public_path($dtr->proof_path)
                : null;
            $reviewUrl = url('/coordinator/dtr');
            $appName = config('app.name', 'PHILCST CCS OJT System');

            // Build slots list if not explicitly passed
            if (empty($requestedSlots)) {
                if ($dtr->time_in && $dtr->am_time_in_status === 'pending') {
                    $requestedSlots['AM Time In'] = Carbon::parse($dtr->time_in)->format('h:i A');
                }
                if ($dtr->time_out && $dtr->am_time_out_status === 'pending') {
                    $requestedSlots['AM Time Out'] = Carbon::parse($dtr->time_out)->format('h:i A');
                }
                if ($dtr->pm_time_in && $dtr->pm_time_in_status === 'pending') {
                    $requestedSlots['PM Time In'] = Carbon::parse($dtr->pm_time_in)->format('h:i A');
                }
                if ($dtr->pm_time_out && $dtr->pm_time_out_status === 'pending') {
                    $requestedSlots['PM Time Out'] = Carbon::parse($dtr->pm_time_out)->format('h:i A');
                }
            }

            $slotsHtml = '';
            foreach ($requestedSlots as $label => $timeStr) {
                $slotsHtml .= "
                    <tr style='border-bottom: 1px solid #e2e8f0;'>
                        <td style='padding: 8px 14px; font-weight: bold; color: #475569;'>" . htmlspecialchars($label) . ":</td>
                        <td style='padding: 8px 14px; color: #b45309; font-weight: 700;'>" . htmlspecialchars($timeStr) . " <span style='font-size:11px; background:#fef3c7; color:#92400e; padding:2px 6px; border-radius:4px;'>Pending Verification</span></td>
                    </tr>
                ";
            }

            $subject = "Missed DTR Request: {$studentName} ({$date}) — Verification Needed";

            $body = "
                <div style='font-family: Arial, sans-serif; max-width: 580px; margin: 0 auto; padding: 24px; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff;'>
                    <div style='text-align: center; margin-bottom: 20px; border-bottom: 2px solid #ede9fe; padding-bottom: 16px;'>
                        <span style='background: #fef3c7; color: #92400e; font-size: 11px; font-weight: bold; padding: 4px 10px; border-radius: 12px; text-transform: uppercase;'>Missed DTR / Time Adjustment</span>
                        <h2 style='color: #4c1d95; margin: 10px 0 4px 0; font-size: 20px;'>Missed DTR Verification Request</h2>
                        <p style='color: #64748b; font-size: 13px; margin: 0;'>{$appName}</p>
                    </div>

                    <p style='color: #334155; font-size: 15px;'>Hello <strong>" . htmlspecialchars($coordinator['name']) . "</strong>,</p>
                    <p style='color: #334155; font-size: 14px; line-height: 1.5;'>
                        Student trainee <strong>" . htmlspecialchars($studentName) . "</strong> (Student No: <strong>" . htmlspecialchars($studentNumber) . "</strong>) assigned to <strong>" . htmlspecialchars($companyName) . "</strong> has submitted a <strong>Missed DTR / Time Adjustment Request</strong> for your review and verification:
                    </p>

                    <table style='width: 100%; border-collapse: collapse; margin: 18px 0; background: #f8fafc; border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0;'>
                        <tr style='border-bottom: 1px solid #e2e8f0; background: #f5f3ff;'>
                            <td style='padding: 10px 14px; font-weight: bold; color: #4c1d95; width: 38%;'>DTR Date:</td>
                            <td style='padding: 10px 14px; color: #1e1b4b; font-weight: 700;'>{$date}</td>
                        </tr>
                        {$slotsHtml}
                        <tr style='border-bottom: 1px solid #e2e8f0;'>
                            <td style='padding: 10px 14px; font-weight: bold; color: #475569; vertical-align: top;'>Reason for Missed DTR:</td>
                            <td style='padding: 10px 14px; color: #1e293b; font-size: 13.5px; line-height: 1.4;'>" . nl2br(htmlspecialchars($reason)) . "</td>
                        </tr>
                        " . ($proofUrl ? "
                        <tr>
                            <td style='padding: 10px 14px; font-weight: bold; color: #475569;'>Supporting Proof:</td>
                            <td style='padding: 10px 14px;'>
                                <a href='{$proofUrl}' target='_blank' style='color: #6d28d9; font-weight: bold; text-decoration: underline;'>View Uploaded Proof Attachment</a>
                                " . ($proofFilePath ? "<span style='color:#64748b; font-size:12px;'> (Also attached to this email)</span>" : "") . "
                            </td>
                        </tr>" : "") . "
                    </table>

                    <div style='text-align: center; margin: 26px 0;'>
                        <a href='{$reviewUrl}' style='display: inline-block; background: #5b21b6; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 8px; font-weight: bold; font-size: 14px;'>
                            Review &amp; Verify Missed DTR Request
                        </a>
                    </div>

                    <p style='color: #64748b; font-size: 13px; line-height: 1.4;'>
                        Please log in to your Company Coordinator portal to review the student's reason and proof, and click <strong>Accept</strong> or <strong>Reject</strong>.
                    </p>
                    <hr style='border: none; border-top: 1px solid #f1f5f9; margin: 20px 0;' />
                    <p style='color: #94a3b8; font-size: 11px; text-align: center; margin: 0;'>College of Computer Studies &bull; Philippine College of Science and Technology</p>
                </div>
            ";

            return self::sendEmail($coordinator['email'], $coordinator['name'], $subject, $body, $proofFilePath);
        } catch (\Throwable $e) {
            Log::error('DtrMailService: Failed notifying coordinator of missed DTR request: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send follow-up reminder if a DTR slot has been pending for 30+ minutes.
     */
    public static function send30MinReminder(DailyTimeRecord $dtr): bool
    {
        try {
            $student = $dtr->student ?? User::find($dtr->student_id);
            if (!$student) {
                return false;
            }

            $coordinator = self::getCoordinatorForStudent($student);
            if (!$coordinator || empty($coordinator['email'])) {
                return false;
            }

            $studentName = $student->full_name ?? ($student->fname . ' ' . $student->lname);
            $studentNumber = $student->student_number ?? 'N/A';
            $date = $dtr->record_date ? Carbon::parse($dtr->record_date)->format('F d, Y') : date('F d, Y');
            $appName = config('app.name', 'PHILCST CCS OJT System');
            $reviewUrl = url('/coordinator/dtr');

            $pendingSlot = self::getCurrentPendingSlot($dtr);
            $slotLabel = self::getSlotLabel($pendingSlot);

            $subject = "REMINDER: DTR for {$studentName} is still Pending Approval (30+ mins)";

            $body = "
                <div style='font-family: Arial, sans-serif; max-width: 560px; margin: 0 auto; padding: 24px; border: 1px solid #fde68a; border-radius: 12px; background: #ffffff;'>
                    <div style='text-align: center; margin-bottom: 20px; border-bottom: 1px solid #fef3c7; padding-bottom: 16px;'>
                        <span style='background: #fef3c7; color: #92400e; font-size: 12px; font-weight: bold; padding: 4px 10px; border-radius: 12px; text-transform: uppercase;'>Pending Action Reminder</span>
                        <h2 style='color: #b45309; margin: 8px 0 6px 0; font-size: 20px;'>DTR Awaiting Approval (30+ Minutes)</h2>
                        <p style='color: #78716c; font-size: 13px; margin: 0;'>{$appName}</p>
                    </div>

                    <p style='color: #334155; font-size: 15px;'>Hello <strong>" . htmlspecialchars($coordinator['name']) . "</strong>,</p>
                    <p style='color: #334155; font-size: 14px;'>This is a reminder that student <strong>" . htmlspecialchars($studentName) . "</strong> (" . htmlspecialchars($studentNumber) . ") submitted a DTR entry that has been awaiting your approval for over <strong>30 minutes</strong>:</p>

                    <div style='background: #fffbeb; border: 1px solid #fde68a; padding: 14px 18px; border-radius: 8px; margin: 18px 0;'>
                        <p style='margin: 4px 0; color: #78350f;'><strong>Pending Slot:</strong> {$slotLabel}</p>
                        <p style='margin: 4px 0; color: #78350f;'><strong>Date:</strong> {$date}</p>
                    </div>

                    <div style='text-align: center; margin: 26px 0;'>
                        <a href='{$reviewUrl}' style='display: inline-block; background: #d97706; color: #ffffff; text-decoration: none; padding: 12px 26px; border-radius: 8px; font-weight: bold; font-size: 14px;'>
                            Review &amp; Verify DTR Now
                        </a>
                    </div>

                    <hr style='border: none; border-top: 1px solid #f1f5f9; margin: 20px 0;' />
                    <p style='color: #94a3b8; font-size: 11px; text-align: center; margin: 0;'>College of Computer Studies &bull; Philippine College of Science and Technology</p>
                </div>
            ";

            return self::sendEmail($coordinator['email'], $coordinator['name'], $subject, $body);
        } catch (\Throwable $e) {
            Log::error('DtrMailService: Failed sending 30-min reminder: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Checks and sends:
     * 1) Student schedule reminders (AM Time In, 30 mins before AM Time Out, PM Time In, 30 mins before PM Time Out)
     * 2) Coordinator 30-minute pending verification reminders
     */
    public static function checkAndSendPendingReminders(): int
    {
        $sentTotal = 0;

        try {
            $sentTotal += self::checkAndSendStudentScheduleReminders();
        } catch (\Throwable $e) {
            Log::warning('DtrMailService: Student schedule reminder check error: ' . $e->getMessage());
        }

        $throttleKey = 'dtr_pending_reminder_throttle';
        if (Cache::has($throttleKey)) {
            return $sentTotal;
        }
        Cache::put($throttleKey, true, now()->addMinutes(3));

        $cutoff = now()->subMinutes(30);

        $pendingDtrs = DailyTimeRecord::where(function ($q) {
                $q->where('am_time_in_status', 'pending')
                  ->orWhere('am_time_out_status', 'pending')
                  ->orWhere('pm_time_in_status', 'pending')
                  ->orWhere('pm_time_out_status', 'pending');
            })
            ->where('updated_at', '<=', $cutoff)
            ->with('student')
            ->get();

        foreach ($pendingDtrs as $dtr) {
            $pendingSlot = self::getCurrentPendingSlot($dtr);
            $cacheKey = 'dtr_30min_reminder_sent_' . $dtr->id . '_' . $pendingSlot;
            if (Cache::has($cacheKey)) {
                continue;
            }

            $success = self::send30MinReminder($dtr);
            if ($success) {
                Cache::put($cacheKey, true, now()->addHours(2));
                $sentTotal++;
            }
        }

        return $sentTotal;
    }

    /**
     * Check all active students and send PHPMailer email reminders based on their Company Coordinator's set schedule:
     * - At scheduled AM Time In (dtr_start_time)
     * - 30 minutes before scheduled AM Time Out (dtr_am_out_time, default 12:00)
     * - At scheduled PM Time In (dtr_pm_in_time, default 13:00)
     * - 30 minutes before scheduled PM Time Out (dtr_end_time)
     */
    public static function checkAndSendStudentScheduleReminders(): int
    {
        $throttleKey = 'dtr_student_schedule_reminder_tick';
        if (Cache::has($throttleKey)) {
            return 0;
        }
        Cache::put($throttleKey, true, now()->addSeconds(45));

        User::ensureDtrSettingsColumns();

        $now = Carbon::now('Asia/Manila');
        $todayStr = $now->format('Y-m-d');
        $nowHi = $now->format('H:i');

        // Load persistent ledger of reminders already sent today
        $ledgerPath = storage_path('app/dtr_student_reminders_' . $todayStr . '.json');
        $sentLedger = [];
        if (file_exists($ledgerPath)) {
            $decoded = json_decode((string) @file_get_contents($ledgerPath), true);
            if (is_array($decoded)) {
                $sentLedger = $decoded;
            }
        }

        // Clean up old ledger files from previous days
        foreach (glob(storage_path('app/dtr_student_reminders_*.json')) ?: [] as $oldFile) {
            if (basename($oldFile) !== basename($ledgerPath)) {
                @unlink($oldFile);
            }
        }

        $students = User::where('role', 'student')
            ->where('status', 'active')
            ->whereNotNull('email')
            ->whereDoesntHave('pastOjtRecords')
            ->with([
                'ojtInfo',
                'placements' => fn($q) => $q->where('status', '!=', 'cancelled')->with(['coordinator', 'supervisor', 'company']),
                'dailyTimeRecords' => fn($q) => $q->whereDate('record_date', $todayStr),
            ])
            ->get();

        $sentCount = 0;
        $ledgerModified = false;

        foreach ($students as $student) {
            if (empty($student->email) || !$student->hasAssignedCompany()) {
                continue;
            }

            $coordinator = $student->getAssignedCompanyCoordinator();
            if (!$coordinator || !$coordinator->hasDtrScheduleSet()) {
                continue;
            }

            // Parse Company Coordinator's configured schedule times
            $scheduleType = $coordinator->dtr_schedule_type ?: 'full_day';
            $amInHi  = substr(trim((string) ($coordinator->dtr_start_time ?: '08:00')), 0, 5);
            $amOutHi = substr(trim((string) ($coordinator->dtr_am_out_time ?: '12:00')), 0, 5);
            $pmInHi  = substr(trim((string) ($coordinator->dtr_pm_in_time ?: '13:00')), 0, 5);
            $pmOutHi = substr(trim((string) ($coordinator->dtr_end_time ?: '17:00')), 0, 5);

            try {
                $amInCarbon  = Carbon::createFromFormat('Y-m-d H:i', $todayStr . ' ' . $amInHi, 'Asia/Manila');
                $amOutCarbon = Carbon::createFromFormat('Y-m-d H:i', $todayStr . ' ' . $amOutHi, 'Asia/Manila');
                $pmInCarbon  = Carbon::createFromFormat('Y-m-d H:i', $todayStr . ' ' . $pmInHi, 'Asia/Manila');
                $pmOutCarbon = Carbon::createFromFormat('Y-m-d H:i', $todayStr . ' ' . $pmOutHi, 'Asia/Manila');
            } catch (\Throwable $e) {
                continue;
            }

            $amOutRemindAt = (clone $amOutCarbon)->subMinutes(30);
            $pmOutRemindAt = (clone $pmOutCarbon)->subMinutes(30);

            $todayDtr = $student->dailyTimeRecords->first();

            // Define the 4 reminder checks for today
            $checks = [
                'am_in' => [
                    'due'            => $now->gte($amInCarbon) && $now->lte((clone $amInCarbon)->addMinutes(90)) && $now->lt($amOutRemindAt),
                    'already_logged' => $todayDtr && !empty($todayDtr->time_in),
                    'slot_title'     => 'AM Time In Reminder',
                    'slot_label'     => 'AM Time In (Morning Session)',
                    'scheduled_time' => $amInCarbon->format('h:i A'),
                    'is_before_out'  => false,
                ],
                'am_out_30min' => [
                    'due'            => $now->gte($amOutRemindAt) && $now->lte((clone $amOutCarbon)->addMinutes(15)),
                    'already_logged' => $todayDtr && !empty($todayDtr->time_out),
                    'slot_title'     => 'AM Time Out Reminder (30 Minutes Before)',
                    'slot_label'     => 'AM Time Out (Lunch Break)',
                    'scheduled_time' => $amOutCarbon->format('h:i A'),
                    'is_before_out'  => true,
                ],
                'pm_in' => [
                    'due'            => $now->gte($pmInCarbon) && $now->lte((clone $pmInCarbon)->addMinutes(90)) && $now->lt($pmOutRemindAt),
                    'already_logged' => $todayDtr && !empty($todayDtr->pm_time_in),
                    'slot_title'     => 'PM Time In Reminder',
                    'slot_label'     => 'PM Time In (Afternoon Session)',
                    'scheduled_time' => $pmInCarbon->format('h:i A'),
                    'is_before_out'  => false,
                ],
                'pm_out_30min' => [
                    'due'            => $now->gte($pmOutRemindAt) && $now->lte((clone $pmOutCarbon)->addMinutes(15)),
                    'already_logged' => $todayDtr && !empty($todayDtr->pm_time_out),
                    'slot_title'     => 'PM Time Out Reminder (30 Minutes Before)',
                    'slot_label'     => 'PM Time Out (End of Shift)',
                    'scheduled_time' => $pmOutCarbon->format('h:i A'),
                    'is_before_out'  => true,
                ],
            ];

            foreach ($checks as $key => $cfg) {
                if ($scheduleType === 'half_day_am' && in_array($key, ['pm_in', 'pm_out_30min'], true)) {
                    continue;
                }
                if ($scheduleType === 'half_day_pm' && in_array($key, ['am_in', 'am_out_30min'], true)) {
                    continue;
                }
                if (!$cfg['due'] || $cfg['already_logged']) {
                    continue;
                }

                $ledgerKey = $student->id . '_' . $key . '_' . $todayStr;
                if (!empty($sentLedger[$ledgerKey]) || Cache::has('dtr_stu_rem_' . $ledgerKey)) {
                    continue;
                }

                $sent = self::sendStudentDtrScheduleReminderEmail(
                    student: $student,
                    coordinator: $coordinator,
                    slotTitle: $cfg['slot_title'],
                    slotLabel: $cfg['slot_label'],
                    scheduledTime: $cfg['scheduled_time'],
                    isBeforeOut: $cfg['is_before_out']
                );

                if ($sent) {
                    $sentLedger[$ledgerKey] = $nowHi;
                    Cache::put('dtr_stu_rem_' . $ledgerKey, true, now()->addHours(20));
                    $ledgerModified = true;
                    $sentCount++;
                }
            }
        }

        if ($ledgerModified) {
            @file_put_contents($ledgerPath, json_encode($sentLedger, JSON_PRETTY_PRINT));
        }

        return $sentCount;
    }

    /**
     * Send the PHPMailer DTR reminder email to a student for AM/PM Time In or 30 mins before AM/PM Time Out.
     */
    public static function sendStudentDtrScheduleReminderEmail(
        User $student,
        User $coordinator,
        string $slotTitle,
        string $slotLabel,
        string $scheduledTime,
        bool $isBeforeOut
    ): bool {
        try {
            $studentName = $student->fname . ' ' . $student->lname;
            $companyName = $coordinator->company_name ?: ($student->ojtInfo?->company_name ?: 'Your Assigned Company');
            $dateFormatted = Carbon::now('Asia/Manila')->format('F d, Y (l)');
            $dtrUrl = url('/student/dtr');
            $appName = config('app.name', 'PHILCST CCS OJT System');

            $subject = "OJT DTR Reminder: {$slotTitle} ({$scheduledTime})";

            $messageIntro = $isBeforeOut
                ? "This is a friendly reminder that your scheduled <strong>{$slotLabel}</strong> at <strong>" . htmlspecialchars($companyName) . "</strong> is in <strong>30 minutes ({$scheduledTime})</strong>. Please do not forget to log your Time Out on the OJT System before leaving."
                : "This is a friendly reminder that it is now time for your scheduled <strong>{$slotLabel} ({$scheduledTime})</strong> at <strong>" . htmlspecialchars($companyName) . "</strong>. Please remember to clock in on the OJT System.";

            $body = "
                <div style='font-family: Arial, sans-serif; max-width: 560px; margin: 0 auto; padding: 24px; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff;'>
                    <div style='text-align: center; margin-bottom: 20px; border-bottom: 2px solid #ede9fe; padding-bottom: 16px;'>
                        <span style='background: #ede9fe; color: #5b21b6; font-size: 11px; font-weight: bold; padding: 4px 10px; border-radius: 12px; text-transform: uppercase;'>Daily DTR Reminder</span>
                        <h2 style='color: #4c1d95; margin: 10px 0 4px 0; font-size: 20px;'>" . htmlspecialchars($slotTitle) . "</h2>
                        <p style='color: #64748b; font-size: 13px; margin: 0;'>{$appName}</p>
                    </div>

                    <p style='color: #334155; font-size: 15px;'>Hello <strong>" . htmlspecialchars($studentName) . "</strong>,</p>
                    <p style='color: #334155; font-size: 14px; line-height: 1.55;'>{$messageIntro}</p>

                    <table style='width: 100%; border-collapse: collapse; margin: 18px 0; background: #f5f3ff; border-radius: 8px; overflow: hidden; border: 1px solid #c4b5fd;'>
                        <tr style='border-bottom: 1px solid #ddd6fe;'>
                            <td style='padding: 10px 14px; font-weight: bold; color: #4c1d95; width: 38%;'>DTR Slot:</td>
                            <td style='padding: 10px 14px; color: #1e1b4b; font-weight: 700;'>" . htmlspecialchars($slotLabel) . "</td>
                        </tr>
                        <tr style='border-bottom: 1px solid #ddd6fe;'>
                            <td style='padding: 10px 14px; font-weight: bold; color: #4c1d95;'>Scheduled Time:</td>
                            <td style='padding: 10px 14px; color: #6d28d9; font-weight: 700;'>" . htmlspecialchars($scheduledTime) . "</td>
                        </tr>
                        <tr style='border-bottom: 1px solid #ddd6fe;'>
                            <td style='padding: 10px 14px; font-weight: bold; color: #4c1d95;'>Company:</td>
                            <td style='padding: 10px 14px; color: #1e293b;'>" . htmlspecialchars($companyName) . "</td>
                        </tr>
                        <tr>
                            <td style='padding: 10px 14px; font-weight: bold; color: #4c1d95;'>Date:</td>
                            <td style='padding: 10px 14px; color: #1e293b;'>{$dateFormatted}</td>
                        </tr>
                    </table>

                    <div style='text-align: center; margin: 26px 0;'>
                        <a href='{$dtrUrl}' style='display: inline-block; background: #5b21b6; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 8px; font-weight: bold; font-size: 14px;'>
                            Open My DTR &amp; Clock In / Out
                        </a>
                    </div>

                    <p style='color: #64748b; font-size: 12.5px; line-height: 1.4; text-align: center;'>
                        Make sure your device GPS location is turned on while at your workplace so your DTR is automatically verified.
                    </p>
                    <hr style='border: none; border-top: 1px solid #f1f5f9; margin: 20px 0;' />
                    <p style='color: #94a3b8; font-size: 11px; text-align: center; margin: 0;'>College of Computer Studies &bull; Philippine College of Science and Technology</p>
                </div>
            ";

            return self::sendEmail($student->email, $studentName, $subject, $body);
        } catch (\Throwable $e) {
            Log::error('DtrMailService: Failed sending student schedule reminder: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Find the company coordinator or supervisor for a student.
     */
    public static function getCoordinatorForStudent(User $student): ?array
    {
        // 1. Primary: use User::getAssignedCompanyCoordinator() which prioritizes active placements
        $coordUser = $student->getAssignedCompanyCoordinator();
        if ($coordUser) {
            $email = $coordUser->email ?: $coordUser->company_email;
            if (!empty($email)) {
                return [
                    'email'        => $email,
                    'name'         => $coordUser->full_name ?: ($coordUser->company_name ?: 'Company Coordinator'),
                    'company_name' => $coordUser->company_name,
                ];
            }
        }

        // 2. Fallback: Placement with active or latest status
        $placement = OjtPlacement::where('student_id', $student->id)
            ->where('status', '!=', 'cancelled')
            ->with(['supervisor', 'company', 'coordinator'])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->first();

        if ($placement) {
            foreach ([$placement->coordinator, $placement->supervisor, $placement->company] as $candidate) {
                if ($candidate && (!empty($candidate->email) || !empty($candidate->company_email))) {
                    return [
                        'email'        => $candidate->email ?: $candidate->company_email,
                        'name'         => $candidate->full_name ?? ($candidate->company_name ?? 'Company Coordinator'),
                        'company_name' => $candidate->company_name ?? $placement->company_name,
                    ];
                }
            }
        }

        // 3. Check student's ojtInfo for company_email or company_name
        if ($student->ojtInfo) {
            if (!empty($student->ojtInfo->company_email)) {
                return [
                    'email'        => $student->ojtInfo->company_email,
                    'name'         => $student->ojtInfo->company_name ?? 'Company Coordinator',
                    'company_name' => $student->ojtInfo->company_name,
                ];
            }

            if (!empty($student->ojtInfo->company_name)) {
                $supervisor = User::whereIn('role', ['coordinator', 'supervisor'])
                    ->whereRaw('LOWER(company_name) = ?', [strtolower(trim($student->ojtInfo->company_name))])
                    ->whereNotNull('email')
                    ->first();
                if ($supervisor) {
                    return [
                        'email'        => $supervisor->email,
                        'name'         => $supervisor->full_name ?? $supervisor->name,
                        'company_name' => $supervisor->company_name,
                    ];
                }
            }
        }

        // 4. Check student's own company_email field
        if (!empty($student->company_email)) {
            return [
                'email'        => $student->company_email,
                'name'         => $student->company_name ?? 'Company Coordinator',
                'company_name' => $student->company_name,
            ];
        }

        return null;
    }

    /**
     * Send email using PHPMailer with SSL bypass and fallback to Laravel Mail.
     */
    public static function sendEmail(string $toEmail, string $toName, string $subject, string $htmlBody, ?string $attachmentPath = null): bool
    {
        $appName = config('app.name', 'PHILCST CCS OJT System');

        // Method 1: PHPMailer with Hostinger SSL options
        try {
            if (class_exists(PHPMailer::class)) {
                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->SMTPDebug = 0;

                $host        = config('mail.mailers.smtp.host') ?: env('MAIL_HOST', 'smtp.gmail.com');
                $port        = (int) (config('mail.mailers.smtp.port') ?: env('MAIL_PORT', 465));
                $smtpUser    = config('mail.mailers.smtp.username') ?: env('MAIL_USERNAME');
                $smtpPass    = config('mail.mailers.smtp.password') ?: env('MAIL_PASSWORD');
                $fromAddress = config('mail.from.address') ?: env('MAIL_FROM_ADDRESS', $smtpUser);
                $fromName    = config('mail.from.name') ?: env('MAIL_FROM_NAME', $appName);

                $mail->Host       = $host;
                $mail->SMTPAuth   = true;
                $mail->Username   = $smtpUser;
                $mail->Password   = $smtpPass;
                $mail->CharSet    = 'UTF-8';

                if ($port === 465 || env('MAIL_SCHEME') === 'smtps') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                } else {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                }
                $mail->Port = $port;
                $mail->Timeout = 12;

                $mail->SMTPOptions = [
                    'ssl' => [
                        'verify_peer'       => false,
                        'verify_peer_name'  => false,
                        'allow_self_signed' => true,
                    ],
                ];

                $mail->setFrom($fromAddress, $fromName);
                $mail->addAddress($toEmail, $toName);
                $mail->Subject = $subject;
                $mail->isHTML(true);
                $mail->Body    = $htmlBody;
                $mail->AltBody = strip_tags(str_replace(['<br>', '</tr>', '</p>'], "\n", $htmlBody));

                if ($attachmentPath && file_exists($attachmentPath)) {
                    $mail->addAttachment($attachmentPath);
                }

                $mail->send();
                Log::info("DtrMailService: Sent email via PHPMailer to {$toEmail} ({$subject})");
                return true;
            }
        } catch (\Throwable $e) {
            Log::warning("DtrMailService: PHPMailer failed for {$toEmail}: " . $e->getMessage() . ", falling back to Laravel Mail");
        }

        // Method 2: Fallback to Laravel Mail
        try {
            Mail::html($htmlBody, function ($message) use ($toEmail, $toName, $subject, $attachmentPath) {
                $message->to($toEmail, $toName)->subject($subject);
                if ($attachmentPath && file_exists($attachmentPath)) {
                    $message->attach($attachmentPath);
                }
            });
            Log::info("DtrMailService: Sent email via Mail::html fallback to {$toEmail} ({$subject})");
            return true;
        } catch (\Throwable $e2) {
            Log::error("DtrMailService: Mail fallback also failed for {$toEmail}: " . $e2->getMessage());
            return false;
        }
    }

    public static function getSlotLabel(string $slot): string
    {
        return match ($slot) {
            'am_in'          => 'AM Clock In',
            'am_out'         => 'AM Clock Out',
            'pm_in'          => 'PM Clock In',
            'pm_out'         => 'PM Clock Out',
            'missed_request' => 'Missed DTR Verification Request',
            default          => strtoupper(str_replace('_', ' ', $slot)),
        };
    }

    protected static function getSlotTime(DailyTimeRecord $dtr, string $slot): string
    {
        $raw = match ($slot) {
            'am_in'  => $dtr->time_in,
            'am_out' => $dtr->time_out,
            'pm_in'  => $dtr->pm_time_in,
            'pm_out' => $dtr->pm_time_out,
            default  => null,
        };

        if (!$raw) {
            return date('h:i A');
        }

        if ($raw instanceof Carbon) {
            return $raw->format('h:i A');
        }

        try {
            return Carbon::parse($raw)->format('h:i A');
        } catch (\Throwable $e) {
            return (string) $raw;
        }
    }

    protected static function getSlotAddress(DailyTimeRecord $dtr, string $slot): ?string
    {
        return match ($slot) {
            'am_in'  => $dtr->time_in_address,
            'am_out' => $dtr->time_out_address,
            'pm_in'  => $dtr->pm_time_in_address,
            'pm_out' => $dtr->pm_time_out_address,
            default  => null,
        };
    }

    protected static function getCurrentPendingSlot(DailyTimeRecord $dtr): string
    {
        if ($dtr->am_time_in_status === 'pending') return 'am_in';
        if ($dtr->am_time_out_status === 'pending') return 'am_out';
        if ($dtr->pm_time_in_status === 'pending') return 'pm_in';
        if ($dtr->pm_time_out_status === 'pending') return 'pm_out';
        return 'am_in';
    }
}
