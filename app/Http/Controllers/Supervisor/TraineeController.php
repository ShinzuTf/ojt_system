<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\DailyTimeRecord;
use App\Models\Evaluation;
use App\Models\OjtPlacement;
use App\Models\User;
use Illuminate\Http\Request;

class TraineeController extends Controller
{
    /**
     * Display list of trainees
     */
    public function index()
    {
        $supervisor = auth()->user();
        
        // Only show trainees assigned to this supervisor via placements
        $trainees = User::where('role', 'student')
            ->whereHas('placements', function ($query) use ($supervisor) {
                $query->where('supervisor_id', $supervisor->id);
            })
            ->with('ojtInfo')
            ->orderBy('users.lname')
            ->orderBy('users.fname')
            ->paginate(15);

        return view('supervisor.trainees.index', compact('trainees', 'supervisor'));
    }

    /**
     * Display trainee details and evaluation history
     */
    public function show($id)
    {
        $supervisor = auth()->user();

        $trainee = User::where('id', $id)
            ->where('role', 'student')
            ->whereHas('placements', function ($query) use ($supervisor) {
                $query->where('supervisor_id', $supervisor->id);
            })
            ->with('ojtInfo')
            ->firstOrFail();

        // Get evaluation history for this trainee by this supervisor
        $evaluations = Evaluation::where('trainee_id', $id)
            ->where('supervisor_id', $supervisor->id)
            ->latest('evaluation_date')
            ->paginate(10);

        // Get the current placement under this supervisor
        $currentPlacement = OjtPlacement::where('student_id', $id)
            ->where('supervisor_id', $supervisor->id)
            ->whereIn('status', ['active', 'completed'])
            ->with('company')
            ->latest('end_date')
            ->first();

        $currentPlacementVerifiedHours = 0;
        if ($currentPlacement) {
            $currentPlacementVerifiedHours = DailyTimeRecord::forStudent($id)
                ->verified()
                ->whereBetween('record_date', [$currentPlacement->start_date, $currentPlacement->end_date])
                ->sum('hours_worked');
        }

        // Calculate evaluation statistics
        $stats = [
            'total_evaluations' => $evaluations->total(),
            'approved' => Evaluation::where('trainee_id', $id)
                ->where('supervisor_id', $supervisor->id)
                ->where('status', 'approved')
                ->count(),
            'pending' => Evaluation::where('trainee_id', $id)
                ->where('supervisor_id', $supervisor->id)
                ->where('status', 'pending')
                ->count(),
            'needs_revision' => Evaluation::where('trainee_id', $id)
                ->where('supervisor_id', $supervisor->id)
                ->where('status', 'needs_revision')
                ->count(),
        ];

        // Determine whether supervisor may create a new evaluation for this trainee
        $canEvaluate = $trainee->placements()
            ->where('supervisor_id', $supervisor->id)
            ->where('status', 'completed')
            ->exists();

        // Calculate average ratings
        $avgRatings = [
            'technical_skills' => Evaluation::where('trainee_id', $id)
                ->where('supervisor_id', $supervisor->id)
                ->where('status', 'approved')
                ->whereNotNull('technical_skills_rating')
                ->avg('technical_skills_rating'),
            'communication' => Evaluation::where('trainee_id', $id)
                ->where('supervisor_id', $supervisor->id)
                ->where('status', 'approved')
                ->whereNotNull('communication_rating')
                ->avg('communication_rating'),
            'teamwork' => Evaluation::where('trainee_id', $id)
                ->where('supervisor_id', $supervisor->id)
                ->where('status', 'approved')
                ->whereNotNull('teamwork_rating')
                ->avg('teamwork_rating'),
            'professionalism' => Evaluation::where('trainee_id', $id)
                ->where('supervisor_id', $supervisor->id)
                ->where('status', 'approved')
                ->whereNotNull('professionalism_rating')
                ->avg('professionalism_rating'),
            'initiative' => Evaluation::where('trainee_id', $id)
                ->where('supervisor_id', $supervisor->id)
                ->where('status', 'approved')
                ->whereNotNull('initiative_rating')
                ->avg('initiative_rating'),
        ];

        return view('supervisor.trainees.show', compact(
            'trainee',
            'supervisor',
            'evaluations',
            'stats',
            'avgRatings',
            'canEvaluate',
            'currentPlacement',
            'currentPlacementVerifiedHours'
        ));
    }
}
