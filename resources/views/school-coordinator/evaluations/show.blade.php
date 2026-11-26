@extends('layouts.app')

@section('title', 'Evaluation Form On-the Job Training (OJT)')
@section('page-title', 'Performance Evaluation Record')

@section('content')
<div class="container-fluid eval-page-container">
    {{-- Header Actions (Screen Only) --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2 no-print">
        <div>
            @if(auth()->check() && auth()->user()->role === 'admin')
                <a href="{{ route('admin.grades.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                    <i class="bi bi-arrow-left me-1"></i> Back to Student Grades
                </a>
            @elseif(auth()->check() && auth()->user()->isSchoolCoordinator())
                <a href="{{ route('school-coordinator.evaluations.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                    <i class="bi bi-arrow-left me-1"></i> Back to Evaluations
                </a>
            @elseif(auth()->check() && auth()->user()->isCoordinator())
                <a href="{{ route('coordinator.evaluations.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                    <i class="bi bi-arrow-left me-1"></i> Back to Evaluations
                </a>
            @elseif(auth()->check() && auth()->user()->role === 'student')
                <a href="{{ route('student.evaluations.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                    <i class="bi bi-arrow-left me-1"></i> Back to My Evaluation
                </a>
            @endif
            <h3 class="fw-bold mb-0 text-dark">Performance Evaluation Record</h3>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-primary" onclick="downloadOfficialPDF()">
                <i class="bi bi-file-earmark-pdf me-1"></i> Download PDF
            </button>
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Print Official Form
            </button>
        </div>
    </div>

    @php
        $indicators = \App\Models\Evaluation::getIndicatorsList();
        $scores = is_array($evaluation->indicator_scores) ? $evaluation->indicator_scores : [];
        $programName = $evaluation->program ?? ($evaluation->trainee?->ojtInfo?->course ?? 'BSIT');
        $traineeName = $evaluation->trainee?->full_name ?? 'N/A';
        $periodFrom = $evaluation->period_from ? \Carbon\Carbon::parse($evaluation->period_from)->format('M d, Y') : '';
        $periodTo = $evaluation->period_to ? \Carbon\Carbon::parse($evaluation->period_to)->format('M d, Y') : '';
        $totalHours = $evaluation->total_hours_work ?? 720;
        $firmName = $evaluation->trainee?->ojtInfo?->company_name ?? ($evaluation->supervisor?->company_name ?? '');
        $firmAddress = $evaluation->trainee?->ojtInfo?->company_address ?? ($evaluation->supervisor?->company_address ?? '');
        $departmentName = $evaluation->department ?? ($evaluation->trainee?->ojtInfo?->department ?? '');
        $avgPercentage = $evaluation->average_percentage
            ? number_format($evaluation->average_percentage, 2) . '%'
            : ($evaluation->average_rating ? number_format(($evaluation->average_rating / 5) * 100, 2) . '%' : '');
        $adjRating = $evaluation->computed_adjectival_rating ?? '';
        $remarksText = trim((string)($evaluation->remarks ?? ($evaluation->overall_comments ?? '')));
        $evaluatorName = $evaluation->supervisor?->full_name ?? '';
        $evaluatorDesignation = $evaluation->supervisor_designation ?? ($evaluation->supervisor?->job_title ?? 'Company Coordinator');
        $evalDateFormatted = $evaluation->evaluation_date ? \Carbon\Carbon::parse($evaluation->evaluation_date)->format('M d, Y') : '';
        $headOfOfficeName = $evaluation->head_of_office_name ?? ($evaluation->supervisor?->company_head ?? '');
        $headOfOfficePos = $evaluation->head_of_office_position ?? ($headOfOfficeName ? 'Head of the Company' : '');
    @endphp

    {{-- Official Evaluation Form Paper (Exact Match to PrintFormat/evaluation form.docx) --}}
    <div class="eval-docx-paper mx-auto" id="printableForm">
        <div class="eval-docx-body">
            {{-- Title Block --}}
            <div class="eval-title-main">Evaluation Form On-the Job Training (OJT)</div>
            <div class="eval-title-sub">(To be filled-up by the Company Representative)</div>

            {{-- Program Line --}}
            <div class="eval-program-row">
                <span class="eval-program-label">Program: </span>
                <span class="eval-program-line">{{ $programName }}</span>
            </div>

            {{-- Table 1: Trainee & Firm Details (Exact 2-column grid matching evaluation form.docx TABLE #4) --}}
            <table class="eval-docx-table eval-info-table" data-philcst-spacer-added="1" data-no-print-spacer="1">
                <colgroup>
                    <col style="width: 57.12%;">
                    <col style="width: 42.88%;">
                </colgroup>
                <tbody>
                    <tr>
                        <td colspan="2">
                            <span class="eval-field-label">Name of Trainee:</span>
                            <span class="eval-field-value">{{ $traineeName }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <span class="eval-field-label">Period of Apprenticeship: From:</span>
                            <span class="eval-field-value">{{ $periodFrom }}</span>
                        </td>
                        <td style="padding-left: 10px;">
                            <span class="eval-field-label">To:</span>
                            <span class="eval-field-value">{{ $periodTo }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <span class="eval-field-label">Total Hours Work:</span>
                            <span class="eval-hours-value">{{ $totalHours }}</span>
                            <span class="eval-field-label">hrs.</span>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <span class="eval-field-label">Name of Firm:</span>
                            <span class="eval-field-value">{{ $firmName }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <span class="eval-field-label">Address:</span>
                            <span class="eval-field-value">{{ $firmAddress }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <span class="eval-field-label">Department/Division/Section:</span>
                            <span class="eval-field-value">{{ $departmentName }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>

            {{-- Direction --}}
            <div class="eval-direction-heading">Direction:</div>
            <div class="eval-direction-text">
                Please evaluate our Student trainee according to your company’s rules and regulation and job specifications and individual performance. Kindly write the specific grade for each item in percentage.
            </div>

            {{-- Table 2: 12 Indicators Table (Exact match to evaluation form.docx TABLE #7) --}}
            <table class="eval-docx-table eval-indicators-table" data-philcst-spacer-added="1" data-no-print-spacer="1">
                <colgroup>
                    <col style="width: 5.60%;">
                    <col style="width: 66.99%;">
                    <col style="width: 17.05%;">
                    <col style="width: 10.36%;">
                </colgroup>
                <thead>
                    <tr>
                        <th class="eval-col-center"></th>
                        <th class="eval-col-center">Indicators</th>
                        <th class="eval-col-center">Grade<br>(Percentage)</th>
                        <th class="eval-col-center">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($indicators as $num => $ind)
                        @php
                            $score = $scores[$num] ?? $scores[(string)$num] ?? null;
                            if ($score === null && isset($evaluation->average_percentage)) {
                                $score = $evaluation->average_percentage;
                            }
                        @endphp
                        <tr>
                            <td class="eval-col-center">{{ $num }}</td>
                            <td class="eval-col-left">
                                <strong>{{ $ind['title'] }}:</strong> {{ $ind['description'] }}
                            </td>
                            <td class="eval-col-center">
                                {{ $score !== null ? number_format((float)$score, 1) . '%' : '' }}
                            </td>
                            <td class="eval-col-center"></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- Average Percentage & Adjectival Rating (Right-aligned block matching P#9, P#10, P#11) --}}
            <div class="eval-averages-wrap">
                <div class="eval-averages-inner">
                    <div class="eval-avg-row">
                        <span class="eval-avg-label">Average Percentage: </span>
                        <span class="eval-avg-line">{{ $avgPercentage }}</span>
                    </div>
                    <div class="eval-avg-row">
                        <span class="eval-avg-label" style="padding-left: 16px;">Adjectival Rating:</span>
                        <span class="eval-avg-line">{{ $adjRating }}</span>
                    </div>
                    <div class="eval-avg-note">(Refer to rating interpretation below)</div>
                </div>
            </div>

            {{-- Remarks Section with 2 Full-Width Lines (Matching P#12, P#13, P#14) --}}
            <div class="eval-remarks-section">
                <div class="eval-remarks-label">Remarks:</div>
                @if($remarksText !== '')
                    <div class="eval-remarks-filled">
                        <span>{{ $remarksText }}</span>
                    </div>
                @else
                    <div class="eval-remarks-line"></div>
                    <div class="eval-remarks-line"></div>
                @endif
            </div>

            {{-- Evaluated by Section with 3 Horizontal Signature Lines (Matching P#16, P#17, P#18) --}}
            <div class="eval-evaluated-by-section">
                <div class="eval-evaluated-by-label">Evaluated by:</div>
                <div class="eval-sig-row">
                    <div class="eval-sig-col">
                        <div class="eval-sig-line">{{ $evaluatorName }}</div>
                        <div class="eval-sig-caption">Signature above printed name</div>
                    </div>
                    <div class="eval-sig-col">
                        <div class="eval-sig-line">{{ $evaluatorDesignation }}</div>
                        <div class="eval-sig-caption">Designation</div>
                    </div>
                    <div class="eval-sig-col">
                        <div class="eval-sig-line">{{ $evalDateFormatted }}</div>
                        <div class="eval-sig-caption">Date</div>
                    </div>
                </div>
            </div>

            {{-- Rating Interpretation & Approved (Head of Office) Section (Matching P#20–P#25) --}}
            <div class="eval-bottom-grid">
                <div class="eval-rating-interp">
                    <div>Rating Interpretation:</div>
                    <div>95 &amp; above – Excellent</div>
                    <div>88 – 94 – Outstanding</div>
                    <div>82 – 87 – Very Satisfactory</div>
                    <div>76 – 81 – Satisfactory</div>
                    <div>70 – 75 – Unsatisfactory</div>
                </div>
                <div class="eval-approved-block">
                    <div class="eval-approved-title">Approved (Head of Office)</div>
                    <div class="eval-approved-line">{{ $headOfOfficeName }}</div>
                    <div class="eval-approved-caption">Signature above printed name</div>
                    <div class="eval-approved-line" style="margin-top: 6px;">{{ $headOfOfficePos }}</div>
                    <div class="eval-approved-caption">Position</div>
                </div>
                {{-- Right vertical purple accent bar from evaluation form.docx --}}
                <div class="eval-right-purple-bar" aria-hidden="true"></div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Screen & Print Official DOCX Styling */
    .eval-docx-paper {
        max-width: 816px; /* 8.5in at 96dpi */
        background: #ffffff;
        color: #000000;
        font-family: 'Times New Roman', Times, serif;
        font-size: 11pt;
        line-height: 1.2;
        border: 1px solid #d1d5db;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        margin-bottom: 2rem;
        position: relative;
    }

    .eval-docx-body {
        padding: 24px 64px 24px 64px;
        font-family: 'Times New Roman', Times, serif;
        color: #000;
    }

    .eval-title-main {
        text-align: center;
        font-size: 11.5pt;
        font-weight: normal;
        margin: 0;
        line-height: 1.2;
    }

    .eval-title-sub {
        text-align: center;
        font-size: 9pt;
        font-weight: normal;
        margin: 0 0 6px 0;
        line-height: 1.2;
    }

    .eval-program-row {
        margin-left: 145px;
        margin-bottom: 8px;
        font-size: 11pt;
    }

    .eval-program-label {
        font-weight: normal;
    }

    .eval-program-line {
        display: inline-block;
        min-width: 210px;
        border-bottom: 1px solid #000;
        padding: 0 6px;
        text-align: center;
    }

    /* DOCX Tables - High Specificity to beat app.css @media print rules */
    #printableForm table.eval-docx-table {
        width: 100% !important;
        border-collapse: collapse !important;
        border: 1px solid #000 !important;
        font-family: 'Times New Roman', Times, serif !important;
        font-size: 10.5pt !important;
        color: #000 !important;
        margin-top: 0 !important;
    }

    #printableForm table.eval-docx-table th,
    #printableForm table.eval-docx-table tbody td,
    #printableForm table.eval-docx-table td {
        border: 1px solid #000 !important;
        padding: 2px 6px !important;
        vertical-align: middle !important;
        font-weight: normal !important;
        background: transparent !important;
        background-color: transparent !important;
        color: #000 !important;
        line-height: 1.18 !important;
        font-size: 10.5pt !important;
    }

    #printableForm table.eval-docx-table .eval-col-center {
        text-align: center !important;
    }

    #printableForm table.eval-docx-table .eval-col-left {
        text-align: left !important;
    }

    .eval-info-table {
        margin-bottom: 4px !important;
    }

    .eval-field-label {
        margin-right: 6px;
    }

    .eval-field-value {
        font-weight: normal;
    }

    .eval-hours-value {
        display: inline-block;
        min-width: 150px;
        text-align: center;
    }

    .eval-direction-heading {
        font-weight: bold;
        font-size: 10.5pt;
        margin-top: 2px;
        margin-bottom: 0;
    }

    .eval-direction-text {
        text-indent: 36pt;
        font-size: 10.5pt;
        margin-bottom: 4px;
        line-height: 1.18;
    }

    .eval-indicators-table {
        margin-bottom: 6px !important;
    }

    #printableForm table.eval-indicators-table td strong {
        font-weight: bold !important;
    }

    /* Average Percentage & Adjectival Rating */
    .eval-averages-wrap {
        display: flex;
        justify-content: flex-end;
        margin-top: 4px;
        margin-bottom: 4px;
    }

    .eval-averages-inner {
        width: 345px;
        font-size: 10.5pt;
    }

    .eval-avg-row {
        display: flex;
        align-items: flex-end;
        margin-bottom: 2px;
    }

    .eval-avg-label {
        white-space: nowrap;
        margin-right: 6px;
    }

    .eval-avg-line {
        flex: 1;
        border-bottom: 1.2px solid #000;
        text-align: center;
        min-height: 16px;
        padding: 0 4px;
    }

    .eval-avg-note {
        font-size: 9.5pt;
        text-align: right;
        padding-right: 12px;
        margin-top: 1px;
    }

    /* Remarks */
    .eval-remarks-section {
        margin-top: 2px;
        margin-bottom: 8px;
        font-size: 10.5pt;
    }

    .eval-remarks-label {
        margin-bottom: 2px;
    }

    .eval-remarks-line {
        border-bottom: 1.2px solid #000;
        height: 16px;
        width: 100%;
    }

    .eval-remarks-filled {
        line-height: 18px;
        min-height: 36px;
        background-image: linear-gradient(to bottom, transparent 16.8px, #000 16.8px, #000 18px);
        background-size: 100% 18px;
        padding: 0 2px;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    /* Evaluated by */
    .eval-evaluated-by-section {
        margin-top: 4px;
        margin-bottom: 8px;
        font-size: 10.5pt;
    }

    .eval-evaluated-by-label {
        margin-bottom: 6px;
    }

    .eval-sig-row {
        display: flex;
        justify-content: space-between;
        gap: 24px;
        padding: 0 12px;
    }

    .eval-sig-col {
        flex: 1;
        text-align: center;
    }

    .eval-sig-line {
        border-bottom: 1px solid #000;
        min-height: 16px;
        padding: 0 4px;
        font-size: 10pt;
    }

    .eval-sig-caption {
        font-size: 9.5pt;
        margin-top: 2px;
    }

    /* Bottom Rating Interpretation & Approved (Head of Office) */
    .eval-bottom-grid {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-top: 4px;
        font-size: 10pt;
        line-height: 1.2;
        position: relative;
    }

    .eval-right-purple-bar {
        position: absolute;
        right: -38px;
        bottom: 4px;
        width: 11px;
        height: 72px;
        background: linear-gradient(180deg, #9333ea 0%, #581c87 100%);
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .eval-rating-interp {
        width: 48%;
    }

    .eval-approved-block {
        width: 44%;
        text-align: center;
        padding-top: 12px;
    }

    .eval-approved-title {
        text-align: center;
        margin-bottom: 4px;
    }

    .eval-approved-line {
        border-bottom: 1px solid #000;
        min-height: 15px;
        padding: 0 4px;
        font-size: 9.5pt;
    }

    .eval-approved-caption {
        font-size: 9.5pt;
        margin-top: 1px;
    }

    /* Hide any auto-injected print spacer inside the evaluation form */
    main.app-content #printableForm table tfoot.philcst-print-tfoot-spacer,
    main.app-content #printableForm table tfoot tr.philcst-print-tfoot-spacer-row,
    main.app-content #printableForm table tfoot.philcst-print-tfoot-spacer td {
        display: none !important;
        height: 0 !important;
        border: none !important;
    }

    @media print {
        @page {
            size: portrait;
            margin: 0;
        }
        html, body {
            display: block !important;
            background: #ffffff !important;
            color: #000000 !important;
            margin: 0 !important;
            padding: 0 !important;
            height: auto !important;
            min-height: 0 !important;
            overflow: visible !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .no-print,
        nav,
        header,
        sidebar,
        .sidebar,
        .sidebar-overlay,
        .navbar,
        footer,
        .topbar {
            display: none !important;
        }
        html body .philcst-official-print-header {
            margin: 0 0 2px 0 !important;
        }
        html body .app-shell,
        html body .app-main,
        html body main.app-content,
        html body .eval-page-container {
            display: block !important;
            margin: 0 !important;
            padding: 0 !important;
            padding-bottom: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            min-height: 0 !important;
            height: auto !important;
            overflow: visible !important;
            position: static !important;
        }
        .eval-docx-paper {
            display: block !important;
            max-width: 100% !important;
            width: 100% !important;
            border: none !important;
            box-shadow: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .eval-docx-body {
            padding: 2px 54px 4px 54px !important;
            font-size: 9.5pt !important;
            line-height: 1.12 !important;
        }
        .eval-title-main {
            font-size: 10.5pt !important;
        }
        .eval-title-sub {
            font-size: 8.5pt !important;
            margin-bottom: 3px !important;
        }
        .eval-program-row {
            margin-bottom: 5px !important;
            font-size: 9.5pt !important;
        }
        #printableForm table.eval-docx-table {
            font-size: 9pt !important;
            margin-top: 0 !important;
        }
        #printableForm table.eval-docx-table th,
        #printableForm table.eval-docx-table tbody td,
        #printableForm table.eval-docx-table td {
            padding: 1.2px 5px !important;
            line-height: 1.1 !important;
            font-size: 9pt !important;
        }
        .eval-direction-heading,
        .eval-direction-text {
            font-size: 9pt !important;
            line-height: 1.12 !important;
            margin-bottom: 3px !important;
        }
        .eval-averages-wrap {
            margin-top: 3px !important;
            margin-bottom: 3px !important;
        }
        .eval-averages-inner,
        .eval-remarks-section,
        .eval-evaluated-by-section,
        .eval-bottom-grid {
            font-size: 9pt !important;
        }
        .eval-remarks-section {
            margin-bottom: 4px !important;
        }
        .eval-remarks-line {
            height: 14px !important;
        }
        .eval-evaluated-by-section {
            margin-top: 3px !important;
            margin-bottom: 4px !important;
        }
        .eval-evaluated-by-label {
            margin-bottom: 3px !important;
        }
        .eval-sig-line,
        .eval-approved-line {
            min-height: 14px !important;
            font-size: 9pt !important;
        }
        .eval-sig-caption,
        .eval-approved-caption {
            font-size: 8.5pt !important;
        }
        .eval-bottom-grid {
            margin-top: 3px !important;
            line-height: 1.12 !important;
        }
        .eval-right-purple-bar {
            right: -30px !important;
            bottom: 2px !important;
            width: 10px !important;
            height: 64px !important;
        }
    }
</style>

<script>
    function downloadOfficialPDF() {
        var element = document.getElementById('printableForm');
        if (typeof html2pdf !== 'undefined' && element) {
            var opt = {
                margin:       0,
                filename:     'Evaluation_Form_{{ Str::slug($evaluation->trainee?->full_name ?? "Student") }}.pdf',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2, useCORS: true, logging: false },
                jsPDF:        { unit: 'in', format: 'letter', orientation: 'portrait' }
            };
            html2pdf().set(opt).from(element).save();
        } else {
            window.print();
        }
    }
</script>
@endsection
