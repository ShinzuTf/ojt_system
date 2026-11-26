<?php

namespace App\Http\Controllers;

use App\Models\DailyTimeRecord;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupervisorDtrController extends Controller
{
    /**
     * List DTRs that have any slot with 'pending' status.
     */
    public function index()
    {
        $user = Auth::user();

        $trainees = $user->supervisedPlacements()->get()->pluck('student_id')->toArray();

        $dtrs = DailyTimeRecord::whereIn('student_id', $trainees)
            ->where(function ($q) {
                $q->where('am_time_in_status', 'pending')
                  ->orWhere('am_time_out_status', 'pending')
                  ->orWhere('pm_time_in_status', 'pending')
                  ->orWhere('pm_time_out_status', 'pending')
                  // Also include legacy records where overall status = pending
                  // and no per-slot statuses are set
                  ->orWhere(function ($q2) {
                      $q2->where('status', 'pending')
                         ->whereNull('am_time_in_status')
                         ->whereNull('am_time_out_status');
                  });
            })
            ->with('student')
            ->paginate(20);

        return view('supervisor.dtr.index', ['dtrs' => $dtrs]);
    }

    /**
     * Approve a specific slot (or the whole record for legacy DTRs).
     * Expects POST param: slot = 'am_in' | 'am_out' | 'pm_in' | 'pm_out'
     */
    public function verify(Request $request, DailyTimeRecord $dtr)
    {
        $user = Auth::user();

        if (!$user->supervisedPlacements()->where('student_id', $dtr->student_id)->exists()) {
            abort(403);
        }

        $slot = $request->input('slot');

        $slotMap = [
            'am_in'  => 'am_time_in_status',
            'am_out' => 'am_time_out_status',
            'pm_in'  => 'pm_time_in_status',
            'pm_out' => 'pm_time_out_status',
        ];

        // Legacy record (no per-slot statuses): verify whole record
        if (!$slot || !isset($slotMap[$slot])) {
            $dtr->update([
                'status'      => 'verified',
                'verified_by' => $user->id,
                'verified_at' => now(),
            ]);
            return back()->with('success', 'DTR entry verified successfully.');
        }

        $statusField = $slotMap[$slot];
        $dtr->update([
            $statusField  => 'verified',
            'verified_by' => $user->id,
            'verified_at' => now(),
        ]);

        // Check if all submitted slots are verified → mark overall as verified
        $dtr->refresh();
        $this->recalculateOverallStatus($dtr);

        ActivityLogService::logDtrApproved($dtr->id, $dtr->student_id, $slot, $dtr->record_date->format('Y-m-d'));

        return back()->with('success', ucfirst(str_replace('_', ' ', $slot)) . ' approved successfully.');
    }

    /**
     * Reject a specific slot.
     * Expects POST param: slot = 'am_in' | 'am_out' | 'pm_in' | 'pm_out'
     */
    public function reject(Request $request, DailyTimeRecord $dtr)
    {
        $user = Auth::user();

        if (!$user->supervisedPlacements()->where('student_id', $dtr->student_id)->exists()) {
            abort(403);
        }

        $slot = $request->input('slot');

        $slotMap = [
            'am_in'  => 'am_time_in_status',
            'am_out' => 'am_time_out_status',
            'pm_in'  => 'pm_time_in_status',
            'pm_out' => 'pm_time_out_status',
        ];

        // Legacy record: reject whole record
        if (!$slot || !isset($slotMap[$slot])) {
            $dtr->update([
                'status'      => 'rejected',
                'verified_by' => $user->id,
                'verified_at' => now(),
            ]);
            return back()->with('error', 'DTR entry rejected.');
        }

        $statusField = $slotMap[$slot];
        $dtr->update([
            $statusField  => 'rejected',
            'status'      => 'rejected',
            'verified_by' => $user->id,
            'verified_at' => now(),
        ]);

        ActivityLogService::logDtrRejected($dtr->id, $dtr->student_id, $slot, $dtr->record_date->format('Y-m-d'));

        return back()->with('error', ucfirst(str_replace('_', ' ', $slot)) . ' rejected.');
    }

    public function show(DailyTimeRecord $dtr)
    {
        return view('supervisor.dtr.show', ['dtr' => $dtr]);
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * After verifying a slot, determine if the overall record is now fully verified.
     * The overall record is verified only when ALL submitted slots are verified.
     */
    private function recalculateOverallStatus(DailyTimeRecord $dtr): void
    {
        // Gather statuses for all slots that have been submitted
        $submitted = [];

        if ($dtr->time_in) {
            $submitted[] = $dtr->am_time_in_status;
        }
        if ($dtr->time_out) {
            $submitted[] = $dtr->am_time_out_status;
        }
        if ($dtr->pm_time_in) {
            $submitted[] = $dtr->pm_time_in_status;
        }
        if ($dtr->pm_time_out) {
            $submitted[] = $dtr->pm_time_out_status;
        }

        if (empty($submitted)) {
            return;
        }

        $allVerified = collect($submitted)->every(fn($s) => $s === 'verified');

        $dtr->calculateHours();

        if ($allVerified && !$dtr->hasPendingSlots()) {
            $dtr->status = 'verified';
        } else {
            $dtr->status = 'pending';
        }
        $dtr->save();
    }
}
