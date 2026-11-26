<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Evaluation;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportController extends Controller
{
    public function index()
    {
        return view('admin.reports');
    }

    public function generate(Request $request)
    {
        $validated = $request->validate([
            'report_type' => 'required|in:trainees_by_course,profile_completion,evaluation_summary,trainee_placement',
            'export_format' => 'required|in:pdf,print',
            'course_filter' => 'nullable|in:BSIT,BSCS',
            'academic_year' => 'nullable|string',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        $reportData = $this->buildReport($validated);
        $fileName = $this->getFileName($validated);

        return $this->exportPdf($reportData, $fileName, $validated['report_type']);
    }

    private function buildReport($filters)
    {
        $query = User::where('role', 'student')->with('ojtInfo', 'evaluationsReceived');

        // Apply course filter
        if (!empty($filters['course_filter'])) {
            $query->whereHas('ojtInfo', function($q) use ($filters) {
                $q->where('course', $filters['course_filter']);
            });
        }

        switch ($filters['report_type']) {
            case 'trainees_by_course':
                return $query->get()->groupBy(function($student) {
                    return $student->ojtInfo?->course ?? 'No Course';
                });

            case 'profile_completion':
                return $query->get()->map(function($student) {
                    $ojt = $student->ojtInfo;
                    return [
                        'name' => $student->full_name,
                        'email' => $student->email,
                        'student_number' => $ojt?->student_number ?? 'Not Set',
                        'course' => $ojt?->course ?? 'Not Set',
                        'company' => $ojt?->company_name ?? 'Incomplete',
                        'supervisor' => $ojt?->supervisor_name ?? 'Not Assigned',
                        'status' => ($ojt?->student_number && $ojt?->company_name) ? 'Complete' : 'Incomplete',
                        'completion_date' => $ojt?->updated_at ? $ojt->updated_at->format('Y-m-d') : 'N/A',
                    ];
                });

            case 'evaluation_summary':
                return $query->get()->map(function($student) {
                    $evaluations = $student->evaluationsReceived;
                    return [
                        'name' => $student->full_name,
                        'email' => $student->email,
                        'student_number' => $student->ojtInfo?->student_number ?? 'Not Set',
                        'course' => $student->ojtInfo?->course ?? 'Not Set',
                        'evaluations_count' => $evaluations->count(),
                        'average_score' => $evaluations->count() > 0 
                            ? round($evaluations->avg('overall_performance'), 2)
                            : 'N/A',
                        'supervisor' => $evaluations->first()?->supervisor?->full_name ?? 'No Evaluations',
                    ];
                });

            case 'trainee_placement':
                return $query->get()->map(function($student) {
                    $ojt = $student->ojtInfo;
                    return [
                        'name' => $student->full_name,
                        'email' => $student->email,
                        'student_no' => $ojt?->student_number ?? 'Not Assigned',
                        'course' => $ojt?->course ?? 'Not Set',
                        'company' => $ojt?->company_name ?? 'Not Assigned',
                        'department' => $ojt?->department ?? 'N/A',
                        'supervisor' => $ojt?->supervisor_name ?? 'Not Assigned',
                        'start_date' => $ojt?->ojt_start_date ? ($ojt->ojt_start_date instanceof \DateTime ? $ojt->ojt_start_date->format('Y-m-d') : $ojt->ojt_start_date) : 'N/A',
                        'end_date' => $ojt?->ojt_end_date ? ($ojt->ojt_end_date instanceof \DateTime ? $ojt->ojt_end_date->format('Y-m-d') : $ojt->ojt_end_date) : 'N/A',
                    ];
                });

            default:
                return [];
        }
    }

    private function getFileName($filters)
    {
        $timestamp = now()->format('Y-m-d_H-i-s');
        $reportType = $filters['report_type'];
        return "report_{$reportType}_{$timestamp}";
    }

    private function exportCsv($reportData, $fileName, $reportType)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}.csv\"",
        ];

        $callback = function() use ($reportData, $reportType) {
            $file = fopen('php://output', 'w');

            // Get headers from first item
            if ($reportType === 'trainees_by_course') {
                // Special handling for grouped data
                foreach ($reportData as $course => $students) {
                    fputcsv($file, ['Course: ' . $course]);
                    fputcsv($file, ['Name', 'Email', 'Student Number', 'Company', 'Supervisor']);
                    foreach ($students as $student) {
                        fputcsv($file, [
                            $student->full_name,
                            $student->email,
                            $student->ojtInfo?->student_number ?? 'Not Set',
                            $student->ojtInfo?->company_name ?? 'Not Assigned',
                            $student->ojtInfo?->supervisor_name ?? 'Not Assigned',
                        ]);
                    }
                    fputcsv($file, []); // blank line between courses
                }
            } else {
                if (count($reportData) > 0) {
                    $firstRow = $reportData[0];
                    fputcsv($file, array_keys($firstRow));
                    foreach ($reportData as $row) {
                        fputcsv($file, array_values($row));
                    }
                }
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function exportXlsx($reportData, $fileName, $reportType)
    {
        // For now, export as CSV and notify user
        // If phpoffice/phpspreadsheet is installed, we can upgrade this
        return $this->exportCsv($reportData, $fileName, $reportType)->header('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')->header('Content-Disposition', "attachment; filename=\"{$fileName}.csv\"");
    }

    private function exportPdf($reportData, $fileName, $reportType)
    {
        $html = $this->generateHtmlReport($reportData, $reportType, 'pdf', $fileName);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
        ]);
    }

    private function generateHtmlReport($reportData, $reportType, $format = 'pdf', $fileName = 'report')
    {
        $timestamp = now()->format('F j, Y \a\t g:i A');
        $safeFileName = $fileName ? (str_ends_with($fileName, '.pdf') ? $fileName : $fileName . '.pdf') : 'OJT_Report.pdf';

        $headerUri = file_exists(public_path('images/print-header.jpg'))
            ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents(public_path('images/print-header.jpg')))
            : asset('images/print-header.jpg');

        $footerUri = file_exists(public_path('images/print-footer.jpg'))
            ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents(public_path('images/print-footer.jpg')))
            : asset('images/print-footer.jpg');
        
        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>OJT System Report</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; color: #333; background: #fff; }
        h1 { color: #1e293b; text-align: center; margin: 8px 0 4px; font-size: 16px; text-transform: uppercase; letter-spacing: 0.4px; }
        h2 { color: #4c1d95; margin-top: 20px; border-bottom: 2px solid #e5e7eb; padding-bottom: 8px; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; font-size: 11px; }
        th { background-color: #4c1d95; color: white; padding: 8px 10px; text-align: left; }
        td { padding: 8px 10px; border-bottom: 1px solid #e5e7eb; }
        tr:nth-child(even) { background-color: #f9fafb; }
        .footer { text-align: center; margin-top: 24px; }
        .no-print-bar { background: #f3f4f6; padding: 12px; text-align: center; margin-bottom: 20px; border-radius: 8px; }
        .btn-act { background: #8b5cf6; color: white; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; cursor: pointer; margin: 0 4px; }
        .btn-sec { background: #4b5563; color: white; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; cursor: pointer; margin: 0 4px; }
        @media print {
            .no-print-bar { display: none !important; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <span>📄 <strong>Report Generated</strong></span>
        <button class="btn-act" onclick="triggerPdfSave()">Download PDF File</button>
        <button class="btn-sec" onclick="window.print()">Print Page</button>
    </div>
    <div id="reportContainer">
        <div style="margin-bottom: 10px; border-bottom: 1.5px solid #4c1d95; padding-bottom: 8px;">
            <img src="{$headerUri}" style="width:100%; height:auto; object-fit:contain; display:block; margin-bottom:6px;" alt="PHILCST Header">
            <h1>College of Computer Studies — Official OJT Report</h1>
            <p style="text-align: center; color: #64748b; font-size: 11px; margin: 0;">Generated on: {$timestamp}</p>
        </div>
HTML;

        if ($reportType === 'trainees_by_course') {
            foreach ($reportData as $course => $students) {
                $html .= "<h2>Course: {$course}</h2>";
                $html .= '<table><thead><tr><th>Name</th><th>Email</th><th>Student Number</th><th>Company</th><th>Supervisor</th></tr></thead><tbody>';
                foreach ($students as $student) {
                    $html .= '<tr>';
                    $html .= '<td>' . htmlspecialchars($student->full_name) . '</td>';
                    $html .= '<td>' . htmlspecialchars($student->email) . '</td>';
                    $html .= '<td>' . htmlspecialchars($student->ojtInfo?->student_number ?? 'Not Set') . '</td>';
                    $html .= '<td>' . htmlspecialchars($student->ojtInfo?->company_name ?? 'Not Assigned') . '</td>';
                    $html .= '<td>' . htmlspecialchars($student->ojtInfo?->supervisor_name ?? 'Not Assigned') . '</td>';
                    $html .= '</tr>';
                }
                $html .= '</tbody></table>';
            }
        } else {
            if (count($reportData) > 0) {
                $firstRow = $reportData[0];
                $headers = array_keys($firstRow);
                $html .= '<table><thead><tr>';
                foreach ($headers as $header) {
                    $html .= '<th>' . htmlspecialchars(ucfirst(str_replace('_', ' ', $header))) . '</th>';
                }
                $html .= '</tr></thead><tbody>';
                
                foreach ($reportData as $row) {
                    $html .= '<tr>';
                    foreach ($row as $value) {
                        $html .= '<td>' . htmlspecialchars($value) . '</td>';
                    }
                    $html .= '</tr>';
                }
                $html .= '</tbody></table>';
            }
        }

        $html .= <<<HTML2
        <div class="footer">
            <img src="{$footerUri}" style="width:100%; height:auto; object-fit:contain; display:block;" alt="PHILCST Footer">
        </div>
    </div>
    <script>
        function triggerPdfSave() {
            const element = document.getElementById('reportContainer');
            const opt = {
                margin:       [0.4, 0.4, 0.4, 0.4],
                filename:     '{$safeFileName}',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2 },
                jsPDF:        { unit: 'in', format: 'letter', orientation: 'landscape' }
            };
            html2pdf().set(opt).from(element).save();
        }
        window.onload = function() {
            setTimeout(triggerPdfSave, 400);
        };
    </script>
</body>
</html>
HTML2;

        return $html;
    }
}
