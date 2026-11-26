<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\OjtPlacement;
use Illuminate\Http\Request;

class SchoolCoordinatorHoursController extends Controller
{
    public function index(Request $request)
    {
        $course = $request->query('course');
        $search = $request->query('search');
        $status = $request->query('status');

        $query = User::where('role', 'student')
            ->with([
                'ojtInfo',
                'placements' => function ($q) {
                    $q->orderByDesc('start_date');
                },
            ])
            ->orderBy('lname')
            ->orderBy('fname');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('fname', 'like', "%{$search}%")
                  ->orWhere('lname', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhereHas('ojtInfo', function ($sub) use ($search) {
                      $sub->where('student_number', 'like', "%{$search}%")
                          ->orWhere('company_name', 'like', "%{$search}%");
                  });
            });
        }

        if ($course) {
            $query->whereHas('ojtInfo', function ($q) use ($course) {
                $q->where('course', $course);
            });
        }

        $students = $query->paginate(15)->withQueryString();

        $students->getCollection()->transform(function ($student) {
            $placement = $student->placements->firstWhere('status', 'active') ?? $student->placements->first();
            $requiredHours = $placement ? $placement->total_required_hours
                : (in_array($student->ojtInfo?->course, ['BSCS', 'CS']) ? 240 : 720);
            $verifiedHours = $student->dailyTimeRecords()->verified()->sum('hours_worked');
            $pendingHours = $student->dailyTimeRecords()->where('status', 'pending')->sum('hours_worked');
            $progress = $requiredHours > 0 ? min(100, round(($verifiedHours / $requiredHours) * 100, 1)) : 0;

            $student->currentPlacement = $placement;
            $student->requiredHours = $requiredHours;
            $student->verifiedHours = $verifiedHours;
            $student->pendingHours = $pendingHours;
            $student->progressPercentage = $progress;

            return $student;
        });

        // Overall stats
        $totalStudents = User::where('role', 'student')->count();
        $totalVerifiedHours = \App\Models\DailyTimeRecord::verified()->sum('hours_worked');
        $completedStudents = User::where('role', 'student')
            ->whereHas('dailyTimeRecords', function ($q) {
                $q->where('status', 'verified');
            }, '>=', 1)
            ->get()
            ->filter(function ($s) {
                $required = in_array($s->ojtInfo?->course, ['BSCS', 'CS']) ? 240 : 720;
                return $s->dailyTimeRecords()->verified()->sum('hours_worked') >= $required;
            })
            ->count();

        return view('school-coordinator.hours.index', [
            'students' => $students,
            'course' => $course,
            'search' => $search,
            'status' => $status,
            'totalStudents' => $totalStudents,
            'totalVerifiedHours' => $totalVerifiedHours,
            'completedStudents' => $completedStudents,
        ]);
    }
}
