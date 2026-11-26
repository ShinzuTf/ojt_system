<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Models\OjtPlacement;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;

class CoordinatorEvaluationController extends Controller
{
    public function index()
    {
        $placements = $this->eligiblePlacements()->with('student')->get();
        $evaluations = Evaluation::where('supervisor_id', auth()->id())
            ->with('trainee')
            ->latest('evaluation_date')
            ->paginate(20);

        return view('coordinator.evaluations.index', compact('placements', 'evaluations'));
    }

    public function create(User $student)
    {
        $placement = $this->eligiblePlacements()->where('student_id', $student->id)->with(['student.ojtInfo', 'coordinator', 'supervisor', 'company'])->firstOrFail();

        // Determine the exact date when the student completed their required OJT hours
        $course = $placement->student?->course ?? $placement->student?->ojtInfo?->course;
        $requiredHours = (float) ($placement->total_required_hours ?? (in_array($course, ['BSCS', 'CS']) ? 240 : 720));
        $completedHoursDate = null;

        $verifiedDtrs = $student->dailyTimeRecords()
            ->where('status', 'verified')
            ->orderBy('record_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $runningHours = 0.0;
        foreach ($verifiedDtrs as $dtr) {
            $runningHours += (float) ($dtr->hours_worked ?? 0);
            if ($runningHours >= $requiredHours && $dtr->record_date) {
                $completedHoursDate = $dtr->record_date->format('Y-m-d');
                break;
            }
        }

        if (!$completedHoursDate && $placement->end_date) {
            $completedHoursDate = \Carbon\Carbon::parse($placement->end_date)->format('Y-m-d');
        }

        // Auto-fill Head of the Company set by Admin
        $coord = auth()->user();
        $headOfOffice = $coord?->company_head
            ?: ($placement->coordinator?->company_head
                ?? $placement->supervisor?->company_head
                ?? $placement->company?->company_head);

        $companyName = strtolower(trim((string) ($coord?->company_name ?? $placement->student?->ojtInfo?->company_name ?? '')));
        if (empty($headOfOffice) && $companyName === 'office') {
            $headOfOffice = 'Rizal De Leon';
        }

        return view('coordinator.evaluations.create', compact('placement', 'completedHoursDate', 'headOfOffice'));
    }

    public function show(Evaluation $evaluation)
    {
        $evaluation->load(['trainee.ojtInfo', 'supervisor']);
        return view('coordinator.evaluations.show', compact('evaluation'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:users,id,role,student',
            'evaluation_date' => 'required|date|before_or_equal:today',
            'program' => 'nullable|string|max:255',
            'period_from' => 'nullable|date',
            'period_to' => 'nullable|date',
            'total_hours_work' => 'nullable|numeric|min:0',
            'department' => 'nullable|string|max:255',
            'remarks' => 'nullable|string|max:2500',
            'supervisor_designation' => 'nullable|string|max:255',
            'head_of_office_name' => 'nullable|string|max:255',
            'head_of_office_position' => 'nullable|string|max:255',
            'strengths' => 'nullable|string',
            'areas_for_improvement' => 'nullable|string',
            'skills_to_develop' => 'nullable|string',
            'overall_comments' => 'nullable|string|max:1500',

            // Percentage indicators (1 to 12)
            'indicator_1' => 'required|numeric|min:0|max:100',
            'indicator_2' => 'required|numeric|min:0|max:100',
            'indicator_3' => 'required|numeric|min:0|max:100',
            'indicator_4' => 'required|numeric|min:0|max:100',
            'indicator_5' => 'required|numeric|min:0|max:100',
            'indicator_6' => 'required|numeric|min:0|max:100',
            'indicator_7' => 'required|numeric|min:0|max:100',
            'indicator_8' => 'required|numeric|min:0|max:100',
            'indicator_9' => 'required|numeric|min:0|max:100',
            'indicator_10' => 'required|numeric|min:0|max:100',
            'indicator_11' => 'required|numeric|min:0|max:100',
            'indicator_12' => 'required|numeric|min:0|max:100',
        ]);

        $this->eligiblePlacements()->where('student_id', $validated['student_id'])->firstOrFail();

        // Calculate scores from 12 indicators
        $scores = [];
        $sum = 0;
        for ($i = 1; $i <= 12; $i++) {
            $val = (float) $request->input("indicator_{$i}");
            $scores[$i] = $val;
            $sum += $val;
        }

        $avgPct = round($sum / 12, 2);
        $adjectival = Evaluation::computeAdjectivalRating($avgPct);

        $validated['indicator_scores'] = $scores;
        $validated['average_percentage'] = $avgPct;
        $validated['adjectival_rating'] = $adjectival;

        // Legacy 1-5 compatibility ratings mapping
        $validated['technical_skills_rating'] = (int) round(($scores[11] / 100) * 5); // Quality of work
        $validated['communication_rating'] = (int) round(($scores[9] / 100) * 5); // Self-expression
        $validated['teamwork_rating'] = (int) round(($scores[4] / 100) * 5); // Cooperation
        $validated['professionalism_rating'] = (int) round(($scores[1] / 100) * 5); // Appearance
        $validated['initiative_rating'] = (int) round(($scores[7] / 100) * 5); // Aptitude for learning

        $eval = Evaluation::updateOrCreate(
            [
                'trainee_id' => $validated['student_id'],
                'supervisor_id' => auth()->id(),
                'evaluation_date' => $validated['evaluation_date'],
            ],
            [...$validated, 'trainee_id' => $validated['student_id'], 'supervisor_id' => auth()->id(), 'status' => 'approved', 'approved_at' => now()]
        );

        ActivityLogService::logEvaluationSubmission($eval->id, $validated['student_id'], auth()->id());

        return redirect()->route('coordinator.evaluations.index')->with('success', 'Student evaluation saved.');
    }

    private function eligiblePlacements()
    {
        // Get student IDs already evaluated by this coordinator
        $alreadyEvaluatedStudentIds = Evaluation::where('supervisor_id', auth()->id())
            ->pluck('trainee_id');

        return OjtPlacement::where(function ($query) {
            $query->where('coordinator_id', auth()->id())
                ->orWhere('supervisor_id', auth()->id())
                ->orWhere('company_id', auth()->id());
            })
            ->where(function ($query) {
                $query->where('status', 'completed')
                    ->orWhereHas('student.dailyTimeRecords', function ($dtr) {
                        $dtr->where('status', 'verified')
                            ->selectRaw('student_id, SUM(hours_worked) as total_hours')
                            ->groupBy('student_id')
                            ->havingRaw('SUM(hours_worked) >= ojt_placements.total_required_hours');
                    });
            })
            ->whereNotIn('student_id', $alreadyEvaluatedStudentIds);
    }
}
