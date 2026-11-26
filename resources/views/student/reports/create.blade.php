@extends('layouts.app')

@section('title', 'Submit Progress Report - OJT System')
@section('page-title', 'Submit Weekly / Monthly Report')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <div>
                        <h5 class="mb-0 text-primary fw-semibold"><i class="bi bi-file-earmark-arrow-up me-1"></i> Submit Progress Report</h5>
                        <small class="text-muted">Upload your weekly or monthly OJT progress report document</small>
                    </div>
                    <a href="{{ route('student.reports.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left"></i> Back to Reports
                    </a>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('student.reports.store') }}" method="POST" enctype="multipart/form-data" id="reportUploadForm">
                        @csrf

                        {{-- Report Type --}}
                        <div class="mb-4">
                            <label for="report_type" class="form-label fw-bold">Report Type <span class="text-danger">*</span></label>
                            <select class="form-select form-select-lg @error('report_type') is-invalid @enderror" id="report_type" name="report_type" required>
                                <option value="">-- Select Report Type --</option>
                                <option value="weekly"  {{ old('report_type') === 'weekly'  ? 'selected' : '' }}>📅 Weekly Progress Report</option>
                                <option value="monthly" {{ old('report_type') === 'monthly' ? 'selected' : '' }}>📆 Monthly Progress Report</option>
                                @if($isOjtCompleted ?? false)
                                    <option value="compilation" {{ old('report_type') === 'compilation' ? 'selected' : '' }}>
                                        📚 OJT Compilation Report ✓ (Available &mdash; {{ number_format($hoursCompleted, 1) }} / {{ $requiredHours }} hrs completed)
                                    </option>
                                @else
                                    <option value="compilation" disabled class="text-muted" style="background: #f1f5f9; color: #94a3b8;">
                                        🔒 OJT Compilation Report (Locked &mdash; Requires {{ $requiredHours ?? 720 }} hrs, Completed: {{ number_format($hoursCompleted ?? 0, 1) }} hrs)
                                    </option>
                                @endif
                            </select>
                            @if(!($isOjtCompleted ?? false))
                                <div class="mt-2 text-muted small d-flex align-items-center gap-1" style="font-size: 0.8rem;">
                                    <i class="bi bi-lock-fill text-warning"></i>
                                    <span><strong>OJT Compilation:</strong> Naka-lock ito hanggang hindi pa natatapos ang iyong <strong>{{ $requiredHours ?? 720 }} hours</strong> (Kasalukuyang oras: <span class="text-primary fw-semibold">{{ number_format($hoursCompleted ?? 0, 1) }} hrs</span>).</span>
                                </div>
                            @else
                                <div class="mt-2 text-success small d-flex align-items-center gap-1" style="font-size: 0.8rem;">
                                    <i class="bi bi-check-circle-fill text-success"></i>
                                    <span><strong>Congratulations!</strong> Nakumpleto mo na ang iyong <strong>{{ number_format($hoursCompleted, 1) }} / {{ $requiredHours }} hours</strong>. Maaari mo nang ipasa ang iyong <strong>OJT Compilation Report</strong>.</span>
                                </div>
                            @endif
                            @error('report_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- ===== WEEKLY: start date + auto Saturday end ===== --}}
                        <div id="weeklyDateFields" class="d-none mb-4">
                            <div class="row">
                                <div class="col-md-6 mb-3 mb-md-0">
                                    <label for="weekly_start" class="form-label fw-bold">
                                        Week Start Date <span class="text-danger">*</span>
                                    </label>
                                    <input type="date" class="form-control" id="weekly_start">
                                    <div class="form-text">Pick any day of the week.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">
                                        Week End Date
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle ms-1" style="font-size:.7rem;">Auto</span>
                                    </label>
                                    <input type="date" class="form-control bg-light" id="weekly_end_display" readonly tabindex="-1">
                                    <div class="form-text"><i class="bi bi-info-circle"></i> Automatically set to the Saturday of the selected week.</div>
                                </div>
                            </div>
                        </div>

                        {{-- ===== MONTHLY: single month picker ===== --}}
                        <div id="monthlyDateFields" class="d-none mb-4">
                            <label for="month_picker" class="form-label fw-bold">
                                Select Month <span class="text-danger">*</span>
                            </label>
                            <input type="month" class="form-control form-control-lg" id="month_picker">
                            <div class="form-text"><i class="bi bi-info-circle"></i> The entire month (1st to last day) will be used as the report period.</div>
                        </div>

                        {{-- ===== COMPILATION: Full OJT Period ===== --}}
                        <div id="compilationDateFields" class="d-none mb-4">
                            <div class="p-3 rounded border bg-light">
                                <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-1">
                                    <i class="bi bi-calendar-check text-primary"></i> OJT Practicum Period Covered
                                </h6>
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label for="compilation_start" class="form-label fw-semibold small mb-1">OJT Start Date <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="compilation_start" value="{{ $placement?->start_date ? $placement->start_date->format('Y-m-d') : ($firstDtrDate ?? date('Y-m-d')) }}">
                                        <div class="form-text" style="font-size: 0.72rem;">Start date of your company placement.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="compilation_end" class="form-label fw-semibold small mb-1">OJT Completion Date <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="compilation_end" value="{{ date('Y-m-d') }}">
                                        <div class="form-text" style="font-size: 0.72rem;">Final completion date of your OJT practicum.</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Hidden fields sent to server --}}
                        <input type="hidden" name="report_period_start" id="report_period_start" value="{{ old('report_period_start') }}">
                        <input type="hidden" name="report_period_end"   id="report_period_end"   value="{{ old('report_period_end') }}">

                        {{-- ===== File Upload ===== --}}
                        <div class="mb-4">
                            <label class="form-label fw-bold">Report Document File <span class="text-danger">*</span></label>
                            <div class="file-upload-card border-2 border-dashed rounded-3 p-4 text-center bg-light"
                                 id="dropZone"
                                 style="border: 2px dashed #cbd5e1; cursor: pointer; transition: all 0.2s ease;">
                                <input type="file" name="report_file" id="report_file"
                                       class="d-none @error('report_file') is-invalid @enderror"
                                       accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                                       required onchange="handleFileSelected(this)">

                                <div id="uploadPrompt">
                                    <div class="mb-2">
                                        <i class="bi bi-cloud-arrow-up text-primary" style="font-size: 3rem;"></i>
                                    </div>
                                    <h6 class="fw-bold mb-1 text-dark">Click to browse or drag and drop your report file</h6>
                                    <p class="text-muted small mb-2">Accepted formats: <strong>PDF, DOC, DOCX</strong> (Max: <strong>100 MB</strong>)</p>
                                    <span class="btn btn-outline-primary btn-sm px-3">Choose File</span>
                                </div>

                                <div id="filePreview" class="d-none mt-2">
                                    <div class="d-inline-flex align-items-center gap-3 p-3 bg-white rounded border shadow-sm text-start" style="max-width: 100%;">
                                        <div id="fileTypeIcon" style="font-size: 2rem;">
                                            <i class="bi bi-file-earmark-pdf-fill text-danger"></i>
                                        </div>
                                        <div class="overflow-hidden" style="max-width: 320px;">
                                            <div class="fw-bold text-truncate text-dark" id="previewFileName">filename.pdf</div>
                                            <div class="text-muted small" id="previewFileSize">0 KB</div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-danger ms-2" onclick="removeSelectedFile(event)">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            @error('report_file')
                                <div class="text-danger small mt-2 d-block">
                                    <i class="bi bi-exclamation-circle me-1"></i> {{ $message }}
                                </div>
                            @enderror
                        </div>

                        {{-- Optional Remarks --}}
                        <div class="mb-4">
                            <label for="report_summary" class="form-label fw-bold">
                                Optional Summary / Remarks <span class="text-muted fw-normal">(Optional)</span>
                            </label>
                            <textarea class="form-control @error('report_summary') is-invalid @enderror"
                                      id="report_summary" name="report_summary" rows="3"
                                      placeholder="Add any brief comments, notable tasks, or key highlights for this period...">{{ old('report_summary') }}</textarea>
                            @error('report_summary')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="alert alert-info py-2 px-3 mb-4 d-flex align-items-center gap-2">
                            <i class="bi bi-info-circle-fill text-primary fs-5"></i>
                            <div class="small">
                                Once submitted, your assigned company supervisor and OJT coordinator can download and review your report file.
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <a href="{{ route('student.reports.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" id="btnSubmit">
                                <i class="bi bi-cloud-upload me-1"></i> Upload &amp; Submit Report
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // ─── Elements ────────────────────────────────────────────────────────────
    const reportTypeSelect  = document.getElementById('report_type');
    const weeklyFields      = document.getElementById('weeklyDateFields');
    const monthlyFields     = document.getElementById('monthlyDateFields');
    const compilationFields = document.getElementById('compilationDateFields');
    const weeklyStartInput  = document.getElementById('weekly_start');
    const weeklyEndDisplay  = document.getElementById('weekly_end_display');
    const compilationStart  = document.getElementById('compilation_start');
    const compilationEnd    = document.getElementById('compilation_end');
    const hiddenStart       = document.getElementById('report_period_start');
    const hiddenEnd         = document.getElementById('report_period_end');
    const monthPicker       = document.getElementById('month_picker');

    // ─── Utility ──────────────────────────────────────────────────────────────
    function toInputDate(date) {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function parseLocalDate(str) {
        // Avoid UTC shift by parsing as local
        const [y, m, d] = str.split('-').map(Number);
        return new Date(y, m - 1, d);
    }

    // ─── Toggle date section based on type ───────────────────────────────────
    function toggleDateFields() {
        const type = reportTypeSelect.value;
        if (weeklyFields) weeklyFields.classList.toggle('d-none', type !== 'weekly');
        if (monthlyFields) monthlyFields.classList.toggle('d-none', type !== 'monthly');
        if (compilationFields) compilationFields.classList.toggle('d-none', type !== 'compilation');

        // Clear hidden values on type switch
        hiddenStart.value = '';
        hiddenEnd.value   = '';
        if (weeklyStartInput) weeklyStartInput.value  = '';
        if (weeklyEndDisplay) weeklyEndDisplay.value  = '';
        if (monthPicker) monthPicker.value            = '';

        if (type === 'compilation' && compilationStart && compilationEnd) {
            hiddenStart.value = compilationStart.value;
            hiddenEnd.value   = compilationEnd.value;
        }
    }

    reportTypeSelect.addEventListener('change', toggleDateFields);

    // ─── Compilation: sync start and end dates ────────────────────────────────
    if (compilationStart) {
        compilationStart.addEventListener('change', function () {
            if (reportTypeSelect.value === 'compilation') {
                hiddenStart.value = this.value;
            }
        });
    }
    if (compilationEnd) {
        compilationEnd.addEventListener('change', function () {
            if (reportTypeSelect.value === 'compilation') {
                hiddenEnd.value = this.value;
            }
        });
    }

    // ─── Weekly: auto-compute Saturday end date ───────────────────────────────
    if (weeklyStartInput) {
        weeklyStartInput.addEventListener('change', function () {
            const val = this.value;
            if (!val) { hiddenStart.value = ''; hiddenEnd.value = ''; weeklyEndDisplay.value = ''; return; }

            const d  = parseLocalDate(val);
            const dow = d.getDay(); // 0=Sun … 6=Sat
            const daysToSat = (6 - dow + 7) % 7; // 0 when already Saturday

            const sat = new Date(d);
            sat.setDate(d.getDate() + daysToSat);

            const endVal = toInputDate(sat);
            weeklyEndDisplay.value = endVal;
            hiddenStart.value      = val;
            hiddenEnd.value        = endVal;
        });
    }

    // ─── Monthly: derive first & last day of month ────────────────────────────
    if (monthPicker) {
        monthPicker.addEventListener('change', function () {
            const val = this.value; // YYYY-MM
            if (!val) { hiddenStart.value = ''; hiddenEnd.value = ''; return; }

            const [year, month] = val.split('-').map(Number);
            const first = new Date(year, month - 1, 1);
            const last  = new Date(year, month, 0); // day 0 = last day of prev month = last day of our month

            hiddenStart.value = toInputDate(first);
            hiddenEnd.value   = toInputDate(last);
        });
    }

    // ─── Restore old() values after validation error ──────────────────────────
    (function () {
        const oldType  = '{{ old("report_type") }}';
        const oldStart = '{{ old("report_period_start") }}';
        const oldEnd   = '{{ old("report_period_end") }}';

        if (!oldType) return;

        reportTypeSelect.value = oldType;
        toggleDateFields();

        if (oldType === 'weekly' && oldStart) {
            if (weeklyStartInput) weeklyStartInput.value = oldStart;
            if (weeklyEndDisplay) weeklyEndDisplay.value = oldEnd;
            hiddenStart.value      = oldStart;
            hiddenEnd.value        = oldEnd;
        } else if (oldType === 'monthly' && oldStart) {
            // Reconstruct YYYY-MM from start date
            if (monthPicker) monthPicker.value = oldStart.substring(0, 7);
            hiddenStart.value = oldStart;
            hiddenEnd.value   = oldEnd;
        } else if (oldType === 'compilation' && oldStart) {
            if (compilationStart) compilationStart.value = oldStart;
            if (compilationEnd) compilationEnd.value     = oldEnd;
            hiddenStart.value = oldStart;
            hiddenEnd.value   = oldEnd;
        }
    })();

    // ─── Client-side validation before submit ─────────────────────────────────
    document.getElementById('reportUploadForm').addEventListener('submit', function (e) {
        const type = reportTypeSelect.value;

        if (type === 'weekly' && weeklyStartInput && !weeklyStartInput.value) {
            e.preventDefault();
            weeklyStartInput.classList.add('is-invalid');
            weeklyStartInput.focus();
            return;
        }
        if (type === 'monthly' && monthPicker && !monthPicker.value) {
            e.preventDefault();
            monthPicker.classList.add('is-invalid');
            monthPicker.focus();
            return;
        }
        if (type === 'compilation') {
            if (compilationStart && !compilationStart.value) {
                e.preventDefault();
                compilationStart.classList.add('is-invalid');
                compilationStart.focus();
                return;
            }
            if (compilationEnd && !compilationEnd.value) {
                e.preventDefault();
                compilationEnd.classList.add('is-invalid');
                compilationEnd.focus();
                return;
            }
            hiddenStart.value = compilationStart.value;
            hiddenEnd.value   = compilationEnd.value;
        }
    });
    if (weeklyStartInput) weeklyStartInput.addEventListener('focus', () => weeklyStartInput.classList.remove('is-invalid'));
    if (monthPicker) monthPicker.addEventListener('focus', () => monthPicker.classList.remove('is-invalid'));
    if (compilationStart) compilationStart.addEventListener('focus', () => compilationStart.classList.remove('is-invalid'));
    if (compilationEnd) compilationEnd.addEventListener('focus', () => compilationEnd.classList.remove('is-invalid'));

    // ─── File Upload / Drag-Drop ──────────────────────────────────────────────
    const dropZone        = document.getElementById('dropZone');
    const fileInput       = document.getElementById('report_file');
    const uploadPrompt    = document.getElementById('uploadPrompt');
    const filePreview     = document.getElementById('filePreview');
    const previewFileName = document.getElementById('previewFileName');
    const previewFileSize = document.getElementById('previewFileSize');
    const fileTypeIcon    = document.getElementById('fileTypeIcon');

    dropZone.addEventListener('click', function (e) {
        if (e.target.closest('button')) return;
        fileInput.click();
    });

    ['dragenter', 'dragover'].forEach(ev => {
        dropZone.addEventListener(ev, e => {
            e.preventDefault();
            dropZone.style.borderColor = '#2563eb';
            dropZone.style.backgroundColor = '#f0f7ff';
        }, false);
    });

    ['dragleave', 'drop'].forEach(ev => {
        dropZone.addEventListener(ev, e => {
            e.preventDefault();
            dropZone.style.borderColor = '#cbd5e1';
            dropZone.style.backgroundColor = '#f8f9fa';
        }, false);
    });

    dropZone.addEventListener('drop', e => {
        const files = e.dataTransfer.files;
        if (files.length) { fileInput.files = files; handleFileSelected(fileInput); }
    });

    function handleFileSelected(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            previewFileName.textContent = file.name;
            previewFileSize.textContent = file.size >= 1024 * 1024
                ? `${(file.size / (1024 * 1024)).toFixed(2)} MB`
                : `${Math.round(file.size / 1024)} KB`;

            const ext = file.name.split('.').pop().toLowerCase();
            fileTypeIcon.innerHTML = ext === 'pdf'
                ? '<i class="bi bi-file-earmark-pdf-fill text-danger"></i>'
                : ['doc','docx'].includes(ext)
                    ? '<i class="bi bi-file-earmark-word-fill text-primary"></i>'
                    : '<i class="bi bi-file-earmark-text-fill text-secondary"></i>';

            uploadPrompt.classList.add('d-none');
            filePreview.classList.remove('d-none');
        }
    }

    function removeSelectedFile(event) {
        event.stopPropagation();
        fileInput.value = '';
        uploadPrompt.classList.remove('d-none');
        filePreview.classList.add('d-none');
    }
</script>
@endpush
