<?php

namespace App\Http\Controllers;

use App\Models\DailyTimeRecord;
use App\Models\OjtInfo;
use App\Models\OjtPlacement;
use App\Models\User;
use Illuminate\Http\Request;

class CoordinatorDtrController extends Controller
{
    public function index()
    {
        User::ensureDtrSettingsColumns();
        try {
            \App\Services\DtrMailService::checkAndSendPendingReminders();
        } catch (\Throwable $e) {}

        $coordinator = auth()->user();

        $studentIds = OjtPlacement::where('status', '!=', 'cancelled')->where(function ($query) {
            $query->where('coordinator_id', auth()->id())
                ->orWhere('supervisor_id', auth()->id())
                ->orWhere('company_id', auth()->id());
        })->pluck('student_id');
        $dtrs = DailyTimeRecord::whereIn('student_id', $studentIds)
            ->with(['student.ojtInfo', 'student.placements.company'])
            ->latest('record_date')
            ->paginate(20);

        return view('coordinator.dtr.index', compact('dtrs', 'coordinator'));
    }

    /**
     * Save Company Coordinator's Office Location (GPS Geofence) and Daily OJT Hours Schedule.
     */
    public function updateSettings(Request $request)
    {
        User::ensureDtrSettingsColumns();

        $scheduleType = $request->input('dtr_schedule_type', 'full_day');

        $rules = [
            'dtr_schedule_type'    => 'required|in:full_day,half_day_am,half_day_pm',
            'max_hours_per_day'    => 'required|numeric|min:0.5|max:24',
            'office_latitude'      => 'required|numeric|between:-90,90',
            'office_longitude'     => 'required|numeric|between:-180,180',
            'office_radius_meters' => 'required|integer|min:20|max:5000',
            'company_address'      => 'nullable|string|max:500',
        ];

        if ($scheduleType === 'half_day_am') {
            $rules['dtr_start_time']  = 'required|date_format:H:i';
            $rules['dtr_am_out_time'] = 'required|date_format:H:i|after:dtr_start_time';
            $rules['dtr_pm_in_time']  = 'nullable|date_format:H:i';
            $rules['dtr_end_time']    = 'nullable|date_format:H:i';
        } elseif ($scheduleType === 'half_day_pm') {
            $rules['dtr_start_time']  = 'nullable|date_format:H:i';
            $rules['dtr_am_out_time'] = 'nullable|date_format:H:i';
            $rules['dtr_pm_in_time']  = 'required|date_format:H:i';
            $rules['dtr_end_time']    = 'required|date_format:H:i|after:dtr_pm_in_time';
        } else {
            $rules['dtr_start_time']  = 'required|date_format:H:i';
            $rules['dtr_am_out_time'] = 'required|date_format:H:i|after:dtr_start_time';
            $rules['dtr_pm_in_time']  = 'required|date_format:H:i';
            $rules['dtr_end_time']    = 'required|date_format:H:i|after:dtr_start_time';
        }

        $validated = $request->validate($rules, [
            'dtr_am_out_time.after'     => 'AM Time Out must be later than AM Time In.',
            'dtr_end_time.after'        => 'The End Time must be later than the Start Time.',
            'office_latitude.required'  => 'Please pin the office location on the map.',
            'office_longitude.required' => 'Please pin the office location on the map.',
        ]);

        $coordinator = auth()->user();
        $coordinator->update([
            'dtr_schedule_type'    => $validated['dtr_schedule_type'],
            'dtr_start_time'       => $scheduleType === 'half_day_pm' ? null : $validated['dtr_start_time'],
            'dtr_am_out_time'      => $scheduleType === 'half_day_pm' ? null : ($validated['dtr_am_out_time'] ?: '12:00'),
            'dtr_pm_in_time'       => $scheduleType === 'half_day_am' ? null : ($validated['dtr_pm_in_time'] ?: '13:00'),
            'dtr_end_time'         => $scheduleType === 'half_day_am' ? null : $validated['dtr_end_time'],
            'max_hours_per_day'    => $validated['max_hours_per_day'],
            'office_latitude'      => $validated['office_latitude'],
            'office_longitude'     => $validated['office_longitude'],
            'office_radius_meters' => $validated['office_radius_meters'],
            'company_address'      => $validated['company_address'] ?? $coordinator->company_address,
        ]);

        // Sync company address to assigned students' OJT Info
        if (!empty($validated['company_address'])) {
            $studentIds = OjtPlacement::where('status', '!=', 'cancelled')->where(function ($query) use ($coordinator) {
                $query->where('coordinator_id', $coordinator->id)
                    ->orWhere('supervisor_id', $coordinator->id)
                    ->orWhere('company_id', $coordinator->id);
            })->pluck('student_id');

            if ($studentIds->isNotEmpty()) {
                OjtInfo::whereIn('user_id', $studentIds)->update([
                    'company_address' => $validated['company_address'],
                ]);
            }
        }

        try {
            \Illuminate\Support\Facades\Cache::forget('dtr_student_schedule_reminder_tick');
            \App\Services\DtrMailService::checkAndSendStudentScheduleReminders();
        } catch (\Throwable $e) {}

        return back()->with('success', 'Office location and Daily OJT DTR schedule saved successfully! Students will receive automated email reminders for their AM/PM Time In and 30 minutes before AM/PM Time Out.');
    }

    public function verify(DailyTimeRecord $dtr)
    {
        $this->authorizeDtr($dtr);

        $updates = [
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ];

        // Approve all currently pending slots
        if ($dtr->time_in && $dtr->am_time_in_status === 'pending') {
            $updates['am_time_in_status'] = 'verified';
        }
        if ($dtr->time_out && $dtr->am_time_out_status === 'pending') {
            $updates['am_time_out_status'] = 'verified';
        }
        if ($dtr->pm_time_in && $dtr->pm_time_in_status === 'pending') {
            $updates['pm_time_in_status'] = 'verified';
        }
        if ($dtr->pm_time_out && $dtr->pm_time_out_status === 'pending') {
            $updates['pm_time_out_status'] = 'verified';
        }

        $dtr->update($updates);
        $dtr->refresh();

        // Always calculate hours whenever sessions exist
        if (method_exists($dtr, 'calculateHours')) {
            $dtr->calculateHours();
        }

        // If all submitted slots are approved (no more pending slots), mark overall record as verified
        $hasPending = method_exists($dtr, 'hasPendingSlots')
            ? $dtr->hasPendingSlots()
            : (
                $dtr->am_time_in_status === 'pending'
                || $dtr->am_time_out_status === 'pending'
                || $dtr->pm_time_in_status === 'pending'
                || $dtr->pm_time_out_status === 'pending'
                || ($dtr->status === 'pending' && is_null($dtr->am_time_in_status))
            );

        if (!$hasPending) {
            $dtr->status = 'verified';
        } else {
            $dtr->status = 'pending';
        }
        $dtr->save();

        return back()->with('success', 'DTR entry accepted.');
    }

    public function reject(Request $request, DailyTimeRecord $dtr)
    {
        $this->authorizeDtr($dtr);

        $updates = [
            'status'             => 'rejected',
            'verified_by'        => auth()->id(),
            'verified_at'        => now(),
            'supervisor_remarks' => $request->input('remarks'),
        ];

        // Mark all pending slots as rejected so student view shows correct state
        if ($dtr->time_in && $dtr->am_time_in_status === 'pending') {
            $updates['am_time_in_status'] = 'rejected';
        }
        if ($dtr->time_out && $dtr->am_time_out_status === 'pending') {
            $updates['am_time_out_status'] = 'rejected';
        }
        if ($dtr->pm_time_in && $dtr->pm_time_in_status === 'pending') {
            $updates['pm_time_in_status'] = 'rejected';
        }
        if ($dtr->pm_time_out && $dtr->pm_time_out_status === 'pending') {
            $updates['pm_time_out_status'] = 'rejected';
        }

        $dtr->update($updates);

        return back()->with('success', 'DTR entry rejected.');
    }

    private function authorizeDtr(DailyTimeRecord $dtr): void
    {
        abort_unless(OjtPlacement::where('student_id', $dtr->student_id)
            ->where('status', '!=', 'cancelled')
            ->where(function ($query) {
                $query->where('coordinator_id', auth()->id())
                    ->orWhere('supervisor_id', auth()->id())
                    ->orWhere('company_id', auth()->id());
            })->exists(), 403);
    }
}
