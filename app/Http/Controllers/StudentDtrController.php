<?php

namespace App\Http\Controllers;

use App\Models\DailyTimeRecord;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentDtrController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // Check and send any pending 30-min reminders automatically
        try {
            \App\Services\DtrMailService::checkAndSendPendingReminders();
        } catch (\Throwable $e) {}

        $dtrs = $user->dailyTimeRecords()->orderBy('record_date', 'desc')->paginate(15);
        $allDtrs = $user->dailyTimeRecords()->orderBy('record_date', 'asc')->get();

        $totalHours    = $user->dailyTimeRecords()->get()->sum(fn($d) => $d->hours_worked ?? 0);
        $verifiedCount = $user->dailyTimeRecords()->where('status', 'verified')->count();
        $pendingCount  = $user->dailyTimeRecords()->where('status', 'pending')->count();

        // Check if student has completed required hours (verified hours only)
        $ojtInfo = $user->ojtInfo;
        $verifiedHours = $user->dailyTimeRecords()->where('status', 'verified')->sum('hours_worked');
        $hoursCompleted = $ojtInfo && $ojtInfo->required_hours > 0
            && $verifiedHours >= $ojtInfo->required_hours;

        return view('student.dtr.index', [
            'dtrs'           => $dtrs,
            'allDtrs'        => $allDtrs,
            'totalHours'     => $totalHours,
            'verifiedCount'  => $verifiedCount,
            'pendingCount'   => $pendingCount,
            'hasCompany'     => $user->hasAssignedCompany(),
            'hoursCompleted' => $hoursCompleted,
        ]);
    }

    public function create()
    {
        $user = Auth::user();

        // Inactive students are in view-only mode
        if ($user->status === 'inactive') {
            return redirect()->route('student.dtr.index')
                ->with('warning', 'Your OJT batch has ended. Your account is in view-only mode — no new DTR entries can be created.');
        }

        if (!$user->hasAssignedCompany()) {
            return redirect()->route('student.dtr.index')
                ->with('error', 'You cannot create DTR entries yet because you do not have an assigned company. Please contact your coordinator to assign you to a company.');
        }

        // Block if student has already completed their required OJT hours
        $ojtInfo = $user->ojtInfo;
        if ($ojtInfo && $ojtInfo->required_hours > 0) {
            $totalRendered = $user->dailyTimeRecords()
                ->where('status', 'verified')
                ->sum('hours_worked');

            if ($totalRendered >= $ojtInfo->required_hours) {
                return redirect()->route('student.dtr.index')
                    ->with('info', "You have already completed your required {$ojtInfo->required_hours} OJT hours ({$totalRendered} hrs rendered). No further DTR entries are needed.");
            }
        }

        $todayDtr = $user->dailyTimeRecords()->whereDate('record_date', today())->first();

        if ($todayDtr) {
            $nextAction = $todayDtr->nextAction();

            if ($nextAction === 'blocked') {
                return redirect()->route('student.dtr.show', $todayDtr->id)
                    ->with('warning', 'Your previous time entry is awaiting supervisor approval. Please wait before clocking in/out again.');
            }

            if ($nextAction === 'complete') {
                return redirect()->route('student.dtr.show', $todayDtr->id)
                    ->with('info', "Today's DTR is complete.");
            }

            // For am_out / pm_in / pm_out, redirect to show page (forms are there)
            if ($nextAction !== 'am_in') {
                return redirect()->route('student.dtr.show', $todayDtr->id);
            }
        }

        // No today's record, or was rejected — show the AM Time In (or PM Time In if >= 1:00 PM) form
        \App\Models\User::ensureDtrSettingsColumns();
        $coordinator = $user->getAssignedCompanyCoordinator();
        $isPmSession = now()->format('H:i') >= '13:00';

        return view('student.dtr.create', compact('coordinator', 'isPmSession'));
    }

    /**
     * Handles initial AM Time In (Slot 1) or initial PM Time In (Slot 3 if >= 1:00 PM with no AM record).
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        \App\Models\User::ensureDtrSettingsColumns();

        if (!$user->hasAssignedCompany()) {
            return redirect()->route('student.dtr.index')
                ->with('error', 'Your coordinator must formally assign you to a company before you can create DTR entries. Please contact your coordinator.');
        }

        $coordinator = $user->getAssignedCompanyCoordinator();
        if (!$coordinator || !$coordinator->hasDtrScheduleSet() || !$coordinator->hasOfficeLocationSet()) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Your Company Coordinator has not yet configured the company Office Location and Daily OJT Schedule. Please contact your Company Coordinator first.');
        }

        $isWfh = $request->input('work_mode') === 'wfh';

        $validated = $request->validate([
            'date'      => 'required|date',
            'time_in'   => 'required|date_format:H:i',
            'latitude'  => ($isWfh ? 'nullable' : 'required') . '|numeric|between:-90,90',
            'longitude' => ($isWfh ? 'nullable' : 'required') . '|numeric|between:-180,180',
            'address'   => 'nullable|string|max:500',
        ], [
            'date.required'      => 'Date is required.',
            'time_in.required'   => 'Time In is required.',
            'latitude.required'  => 'GPS location is required before you can clock in. Please enable location on your device/browser.',
            'longitude.required' => 'GPS location is required before you can clock in. Please enable location on your device/browser.',
        ]);

        // Enforce Company Coordinator's Allowed Daily OJT Hours Window
        $nowTimeHi = now()->format('H:i');
        if (!$coordinator->isWithinDtrSchedule($validated['time_in']) || !$coordinator->isWithinDtrSchedule($nowTimeHi)) {
            [$winStart, $winEnd] = $coordinator->effectiveDtrWindow();
            $startFmt = \Carbon\Carbon::createFromFormat('H:i', $winStart)->format('g:i A');
            $endFmt   = \Carbon\Carbon::createFromFormat('H:i', $winEnd)->format('g:i A');
            return redirect()->back()
                ->withInput()
                ->with('error', "Clock-in is not allowed at this time. You can only log DTR entries within your company's scheduled OJT hours ({$startFmt} – {$endFmt}).");
        }

        // Geofence Check: Auto-Accept if inside office radius, Auto-Reject if outside (skipped for Work From Home)
        $distance      = $isWfh ? null : $coordinator->calculateDistanceFromOffice((float) ($validated['latitude'] ?? 0), (float) ($validated['longitude'] ?? 0));
        $allowedRadius = (int) ($coordinator->office_radius_meters ?: 200);
        $isInside      = (!$isWfh && $distance !== null && $distance <= $allowedRadius);

        if ($isWfh) {
            $validated['latitude']  = null;
            $validated['longitude'] = null;
            $validated['address']   = 'Work From Home (WFH)';
            $slotStatus = 'pending';
            $remarks    = 'Work From Home (WFH): Awaiting end-of-day proof and coordinator approval.';
        } else {
            $slotStatus = $isInside ? 'verified' : 'rejected';
            $remarks    = $isInside
                ? "Auto-Accepted: Within office location ({$distance}m from office)."
                : "Auto-Rejected: Outside designated office location ({$distance}m away from office; allowed radius: {$allowedRadius}m).";
        }

        // Determine if this entry is for PM Time In (Half Day PM, or 1:00 PM / 13:00 onwards)
        $isPmEntry = ($coordinator->dtr_schedule_type === 'half_day_pm') || ($nowTimeHi >= '13:00') || ($validated['time_in'] >= '13:00') || ($request->input('slot') === 'pm_in');

        $existingDtr = $user->dailyTimeRecords()->whereDate('record_date', $validated['date'])->first();

        if ($existingDtr) {
            $nextAction = $existingDtr->nextAction();

            // If it's 1:00 PM onwards (or nextAction is pm_in), record into Slot 3 (PM Time In)
            if ($isPmEntry || $nextAction === 'pm_in') {
                $existingDtr->update([
                    'pm_time_in'            => $validated['date'] . ' ' . $validated['time_in'],
                    'pm_time_in_latitude'   => $validated['latitude'] ?? null,
                    'pm_time_in_longitude'  => $validated['longitude'] ?? null,
                    'pm_time_in_address'    => $validated['address'] ?? null,
                    'pm_time_in_status'     => $slotStatus,
                    'pm_time_out'           => null,
                    'pm_time_out_latitude'  => null,
                    'pm_time_out_longitude' => null,
                    'pm_time_out_address'   => null,
                    'pm_time_out_status'    => null,
                    'is_wfh'                => $isWfh || (bool) $existingDtr->is_wfh,
                    'status'                => $slotStatus,
                    'verified_by'           => $coordinator->id,
                    'supervisor_remarks'    => $remarks,
                    'verified_at'           => $isWfh ? null : now(),
                ]);

                if (!$isWfh) {
                    try {
                        \App\Services\DtrMailService::notifyCoordinatorOfClockEvent($existingDtr, 'pm_in');
                    } catch (\Throwable $e) {}
                }

                $this->safelyLogDtrSubmit($existingDtr->id, $user->id, 'pm_in', $validated['date']);

                if ($isWfh) {
                    return redirect()->route('student.dtr.show', $existingDtr->id)
                        ->with('success', 'PM Clock In recorded (Work From Home mode). Please upload your 1 WFH Proof at PM Clock Out.');
                }
                if ($isInside) {
                    return redirect()->route('student.dtr.show', $existingDtr->id)
                        ->with('success', "PM Clock In Auto-Accepted! You are within the office location ({$distance}m from office).");
                }
                return redirect()->route('student.dtr.show', $existingDtr->id)
                    ->with('error', "PM Clock In Auto-Rejected! You are outside the company's designated office location (Your distance: {$distance}m, Allowed radius: {$allowedRadius}m).");
            }

            // Allow re-submission only if slot 1 (AM In) was rejected
            if ($nextAction === 'am_in' && $existingDtr->am_time_in_status === 'rejected') {
                $existingDtr->update([
                    'time_in'              => $validated['date'] . ' ' . $validated['time_in'],
                    'time_in_latitude'     => $validated['latitude'] ?? null,
                    'time_in_longitude'    => $validated['longitude'] ?? null,
                    'time_in_address'      => $validated['address'] ?? null,
                    'am_time_in_status'    => $slotStatus,
                    'is_wfh'               => $isWfh,
                    // Reset all subsequent slots
                    'am_time_out_status'   => null,
                    'time_out'             => null,
                    'time_out_latitude'    => null,
                    'time_out_longitude'   => null,
                    'time_out_address'     => null,
                    'pm_time_in'           => null,
                    'pm_time_in_latitude'  => null,
                    'pm_time_in_longitude' => null,
                    'pm_time_in_address'   => null,
                    'pm_time_in_status'    => null,
                    'pm_time_out'          => null,
                    'pm_time_out_latitude' => null,
                    'pm_time_out_longitude'=> null,
                    'pm_time_out_address'  => null,
                    'pm_time_out_status'   => null,
                    'hours_worked'         => null,
                    'status'               => $slotStatus,
                    'verified_by'          => $coordinator->id,
                    'supervisor_remarks'   => $remarks,
                    'verified_at'          => $isWfh ? null : now(),
                ]);

                if ($isWfh) {
                    return redirect()->route('student.dtr.show', $existingDtr->id)
                        ->with('success', 'AM Clock In recorded (Work From Home mode). Proceed with your AM Out and PM In/Out, then upload 1 Proof at the end of your shift.');
                }
                if ($isInside) {
                    return redirect()->route('student.dtr.show', $existingDtr->id)
                        ->with('success', "AM Clock In Auto-Accepted! You are within the office location ({$distance}m from office).");
                }
                return redirect()->route('student.dtr.show', $existingDtr->id)
                    ->with('error', "AM Clock In Auto-Rejected! You are outside the company's designated office location (Your distance: {$distance}m, Allowed radius: {$allowedRadius}m).");
            }

            if ($nextAction === 'blocked') {
                return redirect()->route('student.dtr.show', $existingDtr->id)
                    ->with('warning', 'Your time entry is awaiting supervisor approval. Please wait.');
            }

            return redirect()->back()->with('error', 'A DTR entry already exists for that date.');
        }

        // If 1:00 PM (13:00) or later and no morning record exists, create DTR directly at PM Time In (Slot 3)
        if ($isPmEntry) {
            $dtr = DailyTimeRecord::create([
                'student_id'          => $user->id,
                'record_date'         => $validated['date'],
                'time_in'             => null,
                'time_out'            => null,
                'pm_time_in'          => $validated['date'] . ' ' . $validated['time_in'],
                'pm_time_in_latitude' => $validated['latitude'] ?? null,
                'pm_time_in_longitude'=> $validated['longitude'] ?? null,
                'pm_time_in_address'  => $validated['address'] ?? null,
                'pm_time_in_status'   => $slotStatus,
                'is_wfh'              => $isWfh,
                'status'              => $slotStatus,
                'verified_by'         => $coordinator->id,
                'supervisor_remarks'  => $remarks,
                'verified_at'         => $isWfh ? null : now(),
            ]);

            if (!$isWfh) {
                try {
                    \App\Services\DtrMailService::notifyCoordinatorOfClockEvent($dtr, 'pm_in');
                } catch (\Throwable $e) {}
            }

            $this->safelyLogDtrSubmit($dtr->id, $user->id, 'pm_in', $validated['date']);

            if ($isWfh) {
                return redirect()->route('student.dtr.show', $dtr->id)
                    ->with('success', 'PM Clock In recorded (Work From Home mode). Please upload your 1 WFH Proof at PM Clock Out.');
            }
            if ($isInside) {
                return redirect()->route('student.dtr.show', $dtr->id)
                    ->with('success', "PM Clock In Auto-Accepted! You are within the office location ({$distance}m from office).");
            }

            return redirect()->route('student.dtr.show', $dtr->id)
                ->with('error', "PM Clock In Auto-Rejected! You are outside the company's designated office location (Your distance: {$distance}m, Allowed radius: {$allowedRadius}m).");
        }

        $dtr = DailyTimeRecord::create([
            'student_id'         => $user->id,
            'record_date'        => $validated['date'],
            'time_in'            => $validated['date'] . ' ' . $validated['time_in'],
            'time_in_latitude'   => $validated['latitude'] ?? null,
            'time_in_longitude'  => $validated['longitude'] ?? null,
            'time_in_address'    => $validated['address'] ?? null,
            'am_time_in_status'  => $slotStatus,
            'is_wfh'             => $isWfh,
            'status'             => $slotStatus,
            'verified_by'        => $coordinator->id,
            'supervisor_remarks' => $remarks,
            'verified_at'        => $isWfh ? null : now(),
        ]);

        // Send instant email notification to company coordinator via PHPMailer (only for On-Site; WFH notifies once proof is submitted)
        if (!$isWfh) {
            try {
                \App\Services\DtrMailService::notifyCoordinatorOfClockEvent($dtr, 'am_in');
            } catch (\Throwable $e) {}
        }

        $this->safelyLogDtrSubmit($dtr->id, $user->id, 'am_in', $validated['date']);

        if ($isWfh) {
            return redirect()->route('student.dtr.show', $dtr->id)
                ->with('success', 'AM Clock In recorded (Work From Home mode). You can continue clocking AM Out and PM In/Out without uploading proof until the end of your shift.');
        }
        if ($isInside) {
            return redirect()->route('student.dtr.show', $dtr->id)
                ->with('success', "AM Clock In Auto-Accepted! You are within the office location ({$distance}m from office).");
        }

        return redirect()->route('student.dtr.show', $dtr->id)
            ->with('error', "AM Clock In Auto-Rejected! You are outside the company's designated office location (Your distance: {$distance}m, Allowed radius: {$allowedRadius}m).");
    }

    public function show(DailyTimeRecord $dtr)
    {
        try {
            if ($dtr->student_id !== Auth::id()) {
                abort(403);
            }

            $dtr->load('student.ojtInfo');
            $nextAction = $dtr->nextAction();
            $coordinator = Auth::user()->getAssignedCompanyCoordinator();

            // Inactive students or past-date records are in view-only mode — no real-time clock actions allowed
            if (Auth::user()->status === 'inactive' || ($dtr->record_date && !$dtr->record_date->isToday())) {
                $nextAction = 'complete';
            }

            return view('student.dtr.show', [
                'dtr'         => $dtr,
                'nextAction'  => $nextAction,
                'coordinator' => $coordinator,
            ]);
        } catch (\Throwable $e) {
            return response(
                "<div style='font-family:sans-serif;padding:30px;background:#fee2e2;border:2px solid #ef4444;border-radius:8px;margin:20px;'>" .
                "<h2 style='color:#b91c1c;margin-top:0;'>⚠️ Error in DTR Show: " . htmlspecialchars($e->getMessage()) . "</h2>" .
                "<p><strong>Location:</strong> " . htmlspecialchars($e->getFile()) . " on line <strong>" . $e->getLine() . "</strong></p>" .
                "<pre style='background:#fff;padding:15px;border:1px solid #fca5a5;border-radius:4px;overflow-x:auto;font-size:12px;'>" . htmlspecialchars($e->getTraceAsString()) . "</pre>" .
                "</div>",
                500
            );
        }
    }

    /**
     * Handles AM Time Out (slot 2), PM Time In (slot 3), PM Time Out (slot 4).
     * Expects a hidden `slot` field: 'am_out' | 'pm_in' | 'pm_out'
     */
    public function update(Request $request, DailyTimeRecord $dtr)
    {
        try {
            if ($dtr->student_id !== Auth::id()) {
                abort(403);
            }

            $user = Auth::user();
            \App\Models\User::ensureDtrSettingsColumns();
            $slot = $request->input('slot');

            if (!in_array($slot, ['am_out', 'pm_in', 'pm_out', 'wfh_proof'])) {
                return redirect()->back()->with('error', 'Invalid time slot specified.');
            }

            // Handle standalone Half-Day WFH Proof submission (after AM Out was already logged earlier)
            if ($slot === 'wfh_proof') {
                if (!$dtr->is_wfh) {
                    return redirect()->back()->with('error', 'WFH proof submission is only for Work From Home records.');
                }
                $request->validate([
                    'proof_file' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
                    'wfh_notes'  => 'nullable|string|max:1000',
                ], [
                    'proof_file.required' => 'Please upload your WFH proof (screenshot, photo, or PDF).',
                ]);

                $proofRelativePath = $this->storeDtrProofFile($request, $user->id, 'wfh_proof');
                $dtr->update([
                    'proof_path' => $proofRelativePath,
                    'notes'      => $request->filled('wfh_notes') ? trim($request->input('wfh_notes')) : ($dtr->notes ?: 'Work From Home (Half-Day AM)'),
                    'status'     => 'pending',
                ]);

                try {
                    \App\Services\DtrMailService::notifyCoordinatorOfClockEvent($dtr, 'am_out');
                } catch (\Throwable $e) {}

                return redirect()->route('student.dtr.show', $dtr->id)
                    ->with('success', 'Your Half-Day WFH Proof has been submitted! Your DTR is now ready for Company Coordinator approval.');
            }

            // Map slot to expected nextAction value
            $slotToAction = [
                'am_out' => 'am_out',
                'pm_in'  => 'pm_in',
                'pm_out' => 'pm_out',
            ];

            $nextAction = $dtr->nextAction();

            if ($nextAction === 'blocked') {
                return redirect()->back()->with('warning', 'Your previous time entry is awaiting supervisor approval. Please wait.');
            }

            if ($nextAction !== $slotToAction[$slot]) {
                return redirect()->back()->with('error', 'This time entry is not available yet. Please follow the correct order.');
            }

            // Determine the time field name in request
            $timeFieldMap = [
                'am_out' => 'time_out',
                'pm_in'  => 'pm_time_in',
                'pm_out' => 'pm_time_out',
            ];
            $timeField = $timeFieldMap[$slot];

            $isWfh = (bool) $dtr->is_wfh;
            $isWfhHalfDay = $isWfh && $slot === 'am_out' && $request->boolean('wfh_halfday');
            $requiresWfhProof = $isWfh && ($slot === 'pm_out' || $isWfhHalfDay);

            $rules = [
                $timeField   => 'required|date_format:H:i',
                'latitude'   => ($isWfh ? 'nullable' : 'required') . '|numeric|between:-90,90',
                'longitude'  => ($isWfh ? 'nullable' : 'required') . '|numeric|between:-180,180',
                'address'    => 'nullable|string|max:500',
                'wfh_notes'  => 'nullable|string|max:1000',
            ];
            if ($requiresWfhProof) {
                $rules['proof_file'] = 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120';
            } else {
                $rules['proof_file'] = 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120';
            }

            $validated = $request->validate($rules, [
                "{$timeField}.required" => 'Time is required.',
                'latitude.required'     => 'GPS location is required. Please enable location on your device/browser.',
                'longitude.required'    => 'GPS location is required. Please enable location on your device/browser.',
                'proof_file.required'   => 'Please upload 1 WFH Proof / Accomplishment before submitting.',
                'proof_file.mimes'      => 'The proof file must be a JPG, PNG, WEBP, or PDF.',
                'proof_file.max'        => 'The proof file must not exceed 5MB.',
            ]);

            $coordinator = $user->getAssignedCompanyCoordinator();
            if (!$coordinator || !$coordinator->hasDtrScheduleSet() || !$coordinator->hasOfficeLocationSet()) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Your Company Coordinator has not yet configured the company Office Location and Daily OJT Schedule. Please contact your Company Coordinator first.');
            }

            $nowTimeHi = now()->format('H:i');

            // Enforce 1-hour minimum interval between Time In and Time Out
            if ($slot === 'am_out' && $dtr->time_in) {
                $minAmOut = $dtr->time_in->copy()->addHour();
                $submittedAmOut = \Carbon\Carbon::parse($dtr->record_date->format('Y-m-d') . ' ' . $validated[$timeField]);
                if (now()->lt($minAmOut) || $submittedAmOut->lt($minAmOut)) {
                    return redirect()->back()
                        ->withInput()
                        ->with('error', 'You cannot AM Time Out yet. At least 1 hour must pass from your AM Time In (' . $dtr->time_in->format('g:i A') . '). You may Time Out starting at ' . $minAmOut->format('g:i A') . '.');
                }
            }

            if ($slot === 'pm_out' && $dtr->pm_time_in) {
                $minPmOut = $dtr->pm_time_in->copy()->addHour();
                $submittedPmOut = \Carbon\Carbon::parse($dtr->record_date->format('Y-m-d') . ' ' . $validated[$timeField]);
                if (now()->lt($minPmOut) || $submittedPmOut->lt($minPmOut)) {
                    return redirect()->back()
                        ->withInput()
                        ->with('error', 'You cannot PM Time Out yet. At least 1 hour must pass from your PM Time In (' . $dtr->pm_time_in->format('g:i A') . '). You may Time Out starting at ' . $minPmOut->format('g:i A') . '.');
                }
            }

            $isOvertimeChosen = ($slot === 'pm_out') && $request->boolean('is_overtime');
            $allowPastEndWindow = ($slot === 'pm_out');

            // If student chose Regular PM Time Out (not Overtime) past the company's scheduled end time,
            // automatically cap their recorded PM Time Out to the company's scheduled end time.
            if ($slot === 'pm_out' && !$isOvertimeChosen && $coordinator->isOvertime($validated[$timeField])) {
                $validated[$timeField] = substr(trim($coordinator->dtr_end_time), 0, 5);
            }

            if (!$coordinator->isWithinDtrSchedule($validated[$timeField], $allowPastEndWindow) || !$coordinator->isWithinDtrSchedule($nowTimeHi, $allowPastEndWindow)) {
                [$winStart, $winEnd] = $coordinator->effectiveDtrWindow();
                $startFmt = \Carbon\Carbon::createFromFormat('H:i', $winStart)->format('g:i A');
                $endFmt   = \Carbon\Carbon::createFromFormat('H:i', $winEnd)->format('g:i A');
                return redirect()->back()
                    ->withInput()
                    ->with('error', "Clocking in/out is not allowed at this time. You can only log DTR entries within your company's scheduled OJT hours ({$startFmt} – {$endFmt}).");
            }

            // Geofence Check: Auto-Accept if inside office radius, Auto-Reject if outside (skipped for WFH)
            $distance      = $isWfh ? null : $coordinator->calculateDistanceFromOffice((float) ($validated['latitude'] ?? 0), (float) ($validated['longitude'] ?? 0));
            $allowedRadius = (int) ($coordinator->office_radius_meters ?: 200);
            $isInside      = (!$isWfh && $distance !== null && $distance <= $allowedRadius);
            $isOvertimeSlot = ($slot === 'pm_out' && ($isOvertimeChosen || $coordinator->isOvertime($validated[$timeField])));
            $overtimeNote   = $isOvertimeSlot ? ' [Overtime]' : '';

            if ($isWfh) {
                $validated['latitude']  = null;
                $validated['longitude'] = null;
                $validated['address']   = 'Work From Home (WFH)';
                $slotStatus = 'pending';
                $remarks    = $requiresWfhProof
                    ? "Work From Home (WFH){$overtimeNote}: Proof submitted; awaiting coordinator verification."
                    : "Work From Home (WFH): In progress; awaiting end-of-day proof.";
            } else {
                $slotStatus = $isInside ? 'verified' : 'rejected';
                $overtimeSuffix = $isOvertimeSlot ? ' [Overtime Verified at Office]' : '';
                $remarks    = $isInside
                    ? "Auto-Accepted{$overtimeSuffix}: Within office location ({$distance}m from office)."
                    : "Auto-Rejected: Outside designated office location ({$distance}m away from office; allowed radius: {$allowedRadius}m).";
            }

            $proofRelativePath = $request->hasFile('proof_file')
                ? $this->storeDtrProofFile($request, $user->id, 'wfh_proof')
                : null;

            // Determine the base date from time_in or record_date
            $date = $dtr->time_in instanceof \Carbon\Carbon
                ? $dtr->time_in->format('Y-m-d')
                : ($dtr->record_date ? \Carbon\Carbon::parse($dtr->record_date)->format('Y-m-d') : date('Y-m-d'));

            switch ($slot) {
                case 'am_out':
                    $amOutPayload = [
                        'time_out'           => $date . ' ' . $validated['time_out'],
                        'time_out_latitude'  => $validated['latitude'] ?? null,
                        'time_out_longitude' => $validated['longitude'] ?? null,
                        'time_out_address'   => $validated['address'] ?? null,
                        'am_time_out_status' => $slotStatus,
                        'status'             => $slotStatus,
                        'verified_by'        => $coordinator->id,
                        'supervisor_remarks' => $remarks,
                        'verified_at'        => $isWfh ? null : now(),
                    ];
                    if ($proofRelativePath) {
                        $amOutPayload['proof_path'] = $proofRelativePath;
                        $amOutPayload['notes'] = $request->filled('wfh_notes')
                            ? trim($request->input('wfh_notes'))
                            : 'Work From Home (Half-Day AM)';
                    }
                    $dtr->update($amOutPayload);
                    $dtr->refresh();
                    if ($isInside && !$isWfh) {
                        $dtr->calculateHours();
                        $dtr->save();
                    }
                    if (!$isWfh || $isWfhHalfDay) {
                        try {
                            \App\Services\DtrMailService::notifyCoordinatorOfClockEvent($dtr, 'am_out');
                        } catch (\Throwable $e) {}
                    }
                    $this->safelyLogDtrSubmit($dtr->id, $user->id, 'am_out', $date);
                    if ($isWfhHalfDay) {
                        return redirect()->route('student.dtr.show', $dtr->id)
                            ->with('success', 'Half-Day WFH AM Clock Out & Proof submitted! Your DTR is now awaiting Company Coordinator approval.');
                    }
                    if ($isWfh) {
                        return redirect()->route('student.dtr.show', $dtr->id)
                            ->with('success', 'WFH AM Clock Out recorded! You may proceed to PM Clock In later without uploading proof yet.');
                    }
                    if ($isInside) {
                        return redirect()->route('student.dtr.show', $dtr->id)
                            ->with('success', "AM Clock Out Auto-Accepted! You are within the office location ({$distance}m from office).");
                    }
                    return redirect()->route('student.dtr.show', $dtr->id)
                        ->with('error', "AM Clock Out Auto-Rejected! You are outside the company's designated office location (Your distance: {$distance}m, Allowed radius: {$allowedRadius}m).");

                case 'pm_in':
                    $dtr->update([
                        'pm_time_in'           => $date . ' ' . $validated['pm_time_in'],
                        'pm_time_in_latitude'  => $validated['latitude'] ?? null,
                        'pm_time_in_longitude' => $validated['longitude'] ?? null,
                        'pm_time_in_address'   => $validated['address'] ?? null,
                        'pm_time_in_status'    => $slotStatus,
                        'status'               => $slotStatus,
                        'verified_by'          => $coordinator->id,
                        'supervisor_remarks'   => $remarks,
                        'verified_at'          => $isWfh ? null : now(),
                    ]);
                    if (!$isWfh) {
                        try {
                            \App\Services\DtrMailService::notifyCoordinatorOfClockEvent($dtr, 'pm_in');
                        } catch (\Throwable $e) {}
                    }
                    $this->safelyLogDtrSubmit($dtr->id, $user->id, 'pm_in', $date);
                    if ($isWfh) {
                        return redirect()->route('student.dtr.show', $dtr->id)
                            ->with('success', 'WFH PM Clock In recorded! Please upload your 1 WFH Proof at PM Clock Out.');
                    }
                    if ($isInside) {
                        return redirect()->route('student.dtr.show', $dtr->id)
                            ->with('success', "PM Clock In Auto-Accepted! You are within the office location ({$distance}m from office).");
                    }
                    return redirect()->route('student.dtr.show', $dtr->id)
                        ->with('error', "PM Clock In Auto-Rejected! You are outside the company's designated office location (Your distance: {$distance}m, Allowed radius: {$allowedRadius}m).");

                case 'pm_out':
                    $pmOutPayload = [
                        'pm_time_out'           => $date . ' ' . $validated['pm_time_out'],
                        'pm_time_out_latitude'  => $validated['latitude'] ?? null,
                        'pm_time_out_longitude' => $validated['longitude'] ?? null,
                        'pm_time_out_address'   => $validated['address'] ?? null,
                        'pm_time_out_status'    => $slotStatus,
                        'is_overtime'           => $isOvertimeSlot,
                        'status'                => $slotStatus,
                        'verified_by'           => $coordinator->id,
                        'supervisor_remarks'    => $remarks,
                        'verified_at'           => $isWfh ? null : now(),
                    ];
                    if ($proofRelativePath) {
                        $pmOutPayload['proof_path'] = $proofRelativePath;
                        $pmOutPayload['notes'] = $request->filled('wfh_notes')
                            ? trim($request->input('wfh_notes'))
                            : 'Work From Home (WFH) Daily Proof';
                    }
                    $dtr->update($pmOutPayload);
                    // Calculate total hours now that we have all 4 slots
                    $dtr->refresh();
                    if ($dtr->hasPendingSlots()) {
                        $dtr->status = 'pending';
                    }
                    if ($isInside && !$isWfh) {
                        $dtr->calculateHours();
                        $dtr->save();
                    } elseif ($dtr->hasPendingSlots()) {
                        $dtr->save();
                    }
                    try {
                        \App\Services\DtrMailService::notifyCoordinatorOfClockEvent($dtr, 'pm_out');
                    } catch (\Throwable $e) {}
                    $this->safelyLogDtrSubmit($dtr->id, $user->id, 'pm_out', $date);
                    if ($isWfh) {
                        return redirect()->route('student.dtr.show', $dtr->id)
                            ->with('success', 'WFH PM Clock Out & Proof submitted! Your DTR is now awaiting Company Coordinator approval.');
                    }
                    if ($isInside) {
                        $otMsg = $isOvertimeSlot ? ' (Overtime Accepted & Verified)' : '';
                        return redirect()->route('student.dtr.show', $dtr->id)
                            ->with('success', "PM Clock Out Auto-Accepted{$otMsg}! Your DTR for today is complete and verified ({$distance}m from office).");
                    }
                    return redirect()->route('student.dtr.show', $dtr->id)
                        ->with('error', "PM Clock Out Auto-Rejected! You are outside the company's designated office location (Your distance: {$distance}m, Allowed radius: {$allowedRadius}m).");
            }
        } catch (\Throwable $e) {
            return response(
                "<div style='font-family:sans-serif;padding:30px;background:#fee2e2;border:2px solid #ef4444;border-radius:8px;margin:20px;'>" .
                "<h2 style='color:#b91c1c;margin-top:0;'>⚠️ Error in DTR Update: " . htmlspecialchars($e->getMessage()) . "</h2>" .
                "<p><strong>Location:</strong> " . htmlspecialchars($e->getFile()) . " on line <strong>" . $e->getLine() . "</strong></p>" .
                "<pre style='background:#fff;padding:15px;border:1px solid #fca5a5;border-radius:4px;overflow-x:auto;font-size:12px;'>" . htmlspecialchars($e->getTraceAsString()) . "</pre>" .
                "</div>",
                500
            );
        }
    }

    /**
     * Option 1: Student submits a Missed DTR / Time Adjustment Request with Reason + Proof
     * for verification and approval by the Company Coordinator.
     */
    public function submitMissedDtr(Request $request)
    {
        $user = Auth::user();
        \App\Models\User::ensureDtrSettingsColumns();

        if ($user->status === 'inactive') {
            return redirect()->route('student.dtr.index')
                ->with('warning', 'Your OJT batch has ended. Your account is in view-only mode.');
        }

        if (!$user->hasAssignedCompany()) {
            return redirect()->route('student.dtr.index')
                ->with('error', 'You are not yet assigned to a company, so you cannot submit a DTR request.');
        }

        $validated = $request->validate([
            'record_date' => 'required|date|before_or_equal:today',
            'am_time_in'  => 'nullable|date_format:H:i',
            'am_time_out' => 'nullable|date_format:H:i',
            'pm_time_in'  => 'nullable|date_format:H:i',
            'pm_time_out' => 'nullable|date_format:H:i',
            'reason'      => 'required|string|max:1000',
            'proof_file'  => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ], [
            'record_date.required'        => 'Please select the date of the missed DTR.',
            'record_date.before_or_equal' => 'You cannot request a Missed DTR for a future date.',
            'reason.required'             => 'Please provide the reason why you missed logging your time in/out.',
            'proof_file.required'         => 'Please upload supporting proof (an image or PDF such as a logbook or workplace photo).',
            'proof_file.mimes'            => 'The proof file must be a JPG, PNG, WEBP, or PDF.',
            'proof_file.max'              => 'The proof file must not exceed 5MB.',
        ]);

        if (
            empty($validated['am_time_in']) &&
            empty($validated['am_time_out']) &&
            empty($validated['pm_time_in']) &&
            empty($validated['pm_time_out'])
        ) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Please fill in at least one missed time slot (AM Time In, AM Time Out, PM Time In, or PM Time Out).');
        }

        // Upload proof file to public/uploads/dtr_proofs
        $proofRelativePath = null;
        if ($request->hasFile('proof_file')) {
            $file = $request->file('proof_file');
            $destDir = public_path('uploads/dtr_proofs');
            if (!is_dir($destDir)) {
                @mkdir($destDir, 0755, true);
            }
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $filename = 'dtr_proof_' . $user->id . '_' . time() . '_' . uniqid() . '.' . $ext;
            $file->move($destDir, $filename);
            $proofRelativePath = 'uploads/dtr_proofs/' . $filename;
        }

        $dateStr = \Carbon\Carbon::parse($validated['record_date'])->format('Y-m-d');
        $dtr = $user->dailyTimeRecords()->whereDate('record_date', $dateStr)->first();

        if (
            $dtr &&
            !empty($dtr->time_in) && $dtr->am_time_in_status === 'verified' &&
            !empty($dtr->time_out) && $dtr->am_time_out_status === 'verified' &&
            !empty($dtr->pm_time_in) && $dtr->pm_time_in_status === 'verified' &&
            !empty($dtr->pm_time_out) && $dtr->pm_time_out_status === 'verified'
        ) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'You already have a complete, verified DTR for that date. You can only request a Missed DTR for dates with missing or unverified time slots.');
        }

        if (!$dtr) {
            $dtr = new DailyTimeRecord([
                'student_id'  => $user->id,
                'record_date' => $dateStr,
            ]);
        }

        $updatedAnySlot = false;
        $requestedSlots = [];

        // Only populate slots that were requested and are NOT already verified
        if (!empty($validated['am_time_in']) && $dtr->am_time_in_status !== 'verified') {
            $dtr->time_in = $dateStr . ' ' . $validated['am_time_in'];
            $dtr->am_time_in_status = 'pending';
            $requestedSlots['AM Time In'] = \Carbon\Carbon::parse($dateStr . ' ' . $validated['am_time_in'])->format('h:i A');
            $updatedAnySlot = true;
        }

        if (!empty($validated['am_time_out']) && $dtr->am_time_out_status !== 'verified') {
            $dtr->time_out = $dateStr . ' ' . $validated['am_time_out'];
            $dtr->am_time_out_status = 'pending';
            $requestedSlots['AM Time Out'] = \Carbon\Carbon::parse($dateStr . ' ' . $validated['am_time_out'])->format('h:i A');
            $updatedAnySlot = true;
        }

        if (!empty($validated['pm_time_in']) && $dtr->pm_time_in_status !== 'verified') {
            $dtr->pm_time_in = $dateStr . ' ' . $validated['pm_time_in'];
            $dtr->pm_time_in_status = 'pending';
            $requestedSlots['PM Time In'] = \Carbon\Carbon::parse($dateStr . ' ' . $validated['pm_time_in'])->format('h:i A');
            $updatedAnySlot = true;
        }

        if (!empty($validated['pm_time_out']) && $dtr->pm_time_out_status !== 'verified') {
            $dtr->pm_time_out = $dateStr . ' ' . $validated['pm_time_out'];
            $dtr->pm_time_out_status = 'pending';
            $isMissedOvertime = $request->boolean('is_overtime');
            $dtr->is_overtime = $isMissedOvertime;
            $otSuffix = $isMissedOvertime ? ' (Overtime)' : '';
            $requestedSlots['PM Time Out'] = \Carbon\Carbon::parse($dateStr . ' ' . $validated['pm_time_out'])->format('h:i A') . $otSuffix;
            $updatedAnySlot = true;
        }

        if (!$updatedAnySlot) {
            return redirect()->back()
                ->with('info', 'The selected time slot(s) for that date are already verified.');
        }

        $dtr->notes = trim($validated['reason']);
        if ($proofRelativePath) {
            $dtr->proof_path = $proofRelativePath;
        }
        $dtr->status = 'pending';
        $dtr->save();

        try {
            \App\Services\DtrMailService::notifyCoordinatorOfMissedDtrRequest($dtr, $requestedSlots);
        } catch (\Throwable $e) {}

        return redirect()->route('student.dtr.index')
            ->with('success', 'Your Missed DTR Request has been submitted successfully! It is now marked as Pending and awaiting verification and approval from your Company Coordinator.');
    }

    private function storeDtrProofFile(Request $request, int $userId, string $prefix = 'dtr_proof'): ?string
    {
        if (!$request->hasFile('proof_file')) {
            return null;
        }
        $file = $request->file('proof_file');
        $destDir = public_path('uploads/dtr_proofs');
        if (!is_dir($destDir)) {
            @mkdir($destDir, 0755, true);
        }
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = $prefix . '_' . $userId . '_' . time() . '_' . uniqid() . '.' . $ext;
        $file->move($destDir, $filename);
        return 'uploads/dtr_proofs/' . $filename;
    }

    /**
     * Safely log DTR submission (temporarily disabled to ensure clean execution).
     */
    private function safelyLogDtrSubmit(int $dtrId, int $userId, string $slot, string $date): void
    {
        // Temporarily disabled
    }
}
