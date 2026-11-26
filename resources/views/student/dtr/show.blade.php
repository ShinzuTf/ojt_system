@extends('layouts.app')

@section('title', 'Time Record - OJT System')
@section('page-title', 'Time Record Details')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <h5 class="mb-0 text-primary fw-semibold d-flex align-items-center gap-2 flex-wrap">
                        <span>
                            <i class="bi bi-calendar3"></i>
                            {{ $dtr->record_date->format('l, F d, Y') }}
                        </span>
                        @if($dtr->is_wfh)
                            <span class="badge" style="background:#f5f3ff; color:#5b21b6; border:1px solid #c4b5fd; font-size:0.75rem;">
                                <i class="bi bi-house-laptop me-1"></i> Work From Home (WFH)
                            </span>
                        @endif
                    </h5>
                    <a href="{{ route('student.dtr.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left"></i> Back to DTR
                    </a>
                </div>
                <div class="card-body p-4">

                    {{-- Company Schedule & Geofence Banner --}}
                    @if(isset($coordinator) && $coordinator && $coordinator->hasDtrScheduleSet())
                        <div class="alert alert-primary py-2 mb-3 small">
                            <i class="bi bi-clock-fill me-1"></i>
                            <strong>Allowed OJT Schedule:</strong>
                            {{ \Carbon\Carbon::parse($coordinator->dtr_start_time)->format('h:i A') }} –
                            {{ \Carbon\Carbon::parse($coordinator->dtr_end_time)->format('h:i A') }}
                            ({{ number_format((float)($coordinator->max_hours_per_day ?? 8), 1) }} hrs/day)
                            &bull; <strong>Overtime (PM Out):</strong> Accepted past {{ \Carbon\Carbon::parse($coordinator->dtr_end_time)->format('h:i A') }} if GPS is verified inside the company location
                            @if($coordinator->hasOfficeLocationSet())
                                ({{ $coordinator->office_radius_meters ?? 200 }}m radius)
                            @endif
                        </div>
                    @endif

                    {{-- Overall status banner --}}
                    <div class="mb-4">
                        @if($dtr->status === 'verified' && ($nextAction === 'complete' || (is_null($dtr->am_time_in_status) && is_null($dtr->pm_time_in_status))))
                            <div class="alert alert-success py-2 mb-0">
                                <i class="bi bi-check-circle-fill me-1"></i>
                                <strong>Fully Verified</strong> — All time slots have been verified.
                                @if($dtr->hours_worked)
                                    <span class="ms-2 badge bg-success">{{ formatHoursMinutes($dtr->hours_worked) }} total</span>
                                @endif
                            </div>
                        @elseif($dtr->status === 'rejected')
                            <div class="alert alert-danger py-2 mb-0">
                                <i class="bi bi-x-circle-fill me-1"></i>
                                <strong>Auto-Rejected / Rejected</strong>
                                @if($dtr->supervisor_remarks)
                                    — {{ $dtr->supervisor_remarks }}
                                @endif
                            </div>
                        @elseif($dtr->is_wfh && empty($dtr->proof_path))
                            <div class="alert py-2 mb-0" style="background:#f5f3ff; border:1px solid #c4b5fd; color:#4c1d95;">
                                <i class="bi bi-house-laptop me-1"></i>
                                <strong>Work From Home (In Progress)</strong> — Continue logging your time slots below. Upload <strong>1 WFH Proof</strong> at <strong>PM Time Out</strong> (or check <strong>Half-Day</strong> at AM Time Out) to submit for Company Coordinator approval.
                            </div>
                        @elseif($dtr->is_wfh && !empty($dtr->proof_path) && $dtr->status === 'pending')
                            <div class="alert alert-warning py-2 mb-0">
                                <i class="bi bi-hourglass-split me-1"></i>
                                <strong>WFH Proof Submitted</strong> — Awaiting Company Coordinator verification and approval.
                            </div>
                        @else
                            <div class="alert alert-warning py-2 mb-0">
                                <i class="bi bi-clock-history me-1"></i>
                                <strong>In Progress</strong> —
                                @if($nextAction === 'blocked')
                                    Awaiting supervisor approval before you can continue.
                                @elseif($nextAction === 'complete')
                                    All required slots submitted.
                                @else
                                    Follow the steps below to complete today's attendance.
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- ═══════════════════════════════════════════════════════
                         SLOT 1 — AM Time In
                    ═══════════════════════════════════════════════════════ --}}
                    <div class="mb-4 pb-4 border-bottom">
                        <div class="d-flex align-items-start gap-3">
                            <div style="width:52px;height:52px;background:#e8f0ff;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <i class="bi bi-box-arrow-in-right" style="font-size:1.6rem;color:#2563eb;"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-muted small fw-semibold text-uppercase">AM Time In (Slot 1)</span>
                                    @if($dtr->time_in)
                                        @if($dtr->am_time_in_status === 'verified')
                                            <span class="badge bg-success px-2 py-1"><i class="bi bi-check-circle-fill me-1"></i>Auto-Accepted</span>
                                        @elseif($dtr->am_time_in_status === 'rejected')
                                            <span class="badge bg-danger px-2 py-1"><i class="bi bi-x-circle-fill me-1"></i>Auto-Rejected</span>
                                        @elseif($dtr->am_time_in_status === 'pending')
                                            <span class="badge bg-warning text-dark px-2 py-1"><i class="bi bi-clock-history me-1"></i>Pending Approval</span>
                                        @else
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">Logged</span>
                                        @endif
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1">No AM Time In</span>
                                    @endif
                                </div>
                                @if($dtr->time_in)
                                    <div style="font-size:1.7rem;font-weight:700;color:#1e293b;">
                                        {{ $dtr->time_in->format('h:i A') }}
                                    </div>
                                    <div class="mt-2 p-2 rounded bg-light border">
                                        <div class="d-flex align-items-start gap-2">
                                            <i class="bi bi-geo-alt-fill text-danger mt-1"></i>
                                            <div class="small">
                                                @if($dtr->hasTimeInLocation())
                                                    <div class="fw-semibold text-dark">{{ $dtr->time_in_address ?? 'GPS Location Verified' }}</div>
                                                    <div class="text-muted" style="font-family:monospace;font-size:0.82rem;">
                                                        Lat: {{ number_format($dtr->time_in_latitude, 6) }}, Lng: {{ number_format($dtr->time_in_longitude, 6) }}
                                                    </div>
                                                    <a href="{{ $dtr->time_in_map_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-link p-0 text-decoration-none mt-1">
                                                        <i class="bi bi-box-arrow-up-right me-1"></i> Open in Google Maps
                                                    </a>
                                                @else
                                                    <span class="text-muted">No GPS coordinates recorded.</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    @if($dtr->am_time_in_status === 'rejected' && $nextAction === 'am_in')
                                        <div class="mt-3">
                                            <a href="{{ route('student.dtr.create') }}" class="btn btn-danger btn-sm fw-semibold">
                                                <i class="bi bi-arrow-repeat me-1"></i> Re-Submit AM Clock In at Office Location
                                            </a>
                                        </div>
                                    @endif
                                @else
                                    <div class="text-muted small fst-italic mt-1">
                                        <i class="bi bi-dash-circle me-1"></i> Not recorded (Started in PM session)
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- ═══════════════════════════════════════════════════════
                         SLOT 2 — AM Time Out
                    ═══════════════════════════════════════════════════════ --}}
                    <div class="mb-4 pb-4 border-bottom">
                        <div class="d-flex align-items-start gap-3">
                            <div style="width:52px;height:52px;background:#f0fdf4;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <i class="bi bi-box-arrow-right" style="font-size:1.6rem;color:#059669;"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-muted small fw-semibold text-uppercase">AM Time Out / Lunch Break (Slot 2)</span>
                                    @if($dtr->time_out)
                                        @if($dtr->am_time_out_status === 'verified')
                                            <span class="badge bg-success px-2 py-1"><i class="bi bi-check-circle-fill me-1"></i>Auto-Accepted</span>
                                        @elseif($dtr->am_time_out_status === 'rejected')
                                            <span class="badge bg-danger px-2 py-1"><i class="bi bi-x-circle-fill me-1"></i>Auto-Rejected</span>
                                        @else
                                            <span class="badge bg-warning text-dark px-2 py-1"><i class="bi bi-clock-history me-1"></i>Pending Approval</span>
                                        @endif
                                    @endif
                                </div>

                                @if($dtr->time_out && $dtr->am_time_out_status !== 'rejected')
                                    {{-- Already clocked AM out --}}
                                    <div style="font-size:1.7rem;font-weight:700;color:#1e293b;">
                                        {{ $dtr->time_out->format('h:i A') }}
                                    </div>
                                    <div class="mt-2 p-2 rounded bg-light border">
                                        <div class="d-flex align-items-start gap-2">
                                            <i class="bi bi-geo-alt-fill text-success mt-1"></i>
                                            <div class="small">
                                                @if($dtr->hasTimeOutLocation())
                                                    <div class="fw-semibold text-dark">{{ $dtr->time_out_address ?? 'GPS Location Verified' }}</div>
                                                    <div class="text-muted" style="font-family:monospace;font-size:0.82rem;">
                                                        Lat: {{ number_format($dtr->time_out_latitude, 6) }}, Lng: {{ number_format($dtr->time_out_longitude, 6) }}
                                                    </div>
                                                    <a href="{{ $dtr->time_out_map_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-link p-0 text-decoration-none mt-1">
                                                        <i class="bi bi-box-arrow-up-right me-1"></i> Open in Google Maps
                                                    </a>
                                                @else
                                                    <span class="text-muted">No GPS coordinates recorded.</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                @if($dtr->is_wfh && $dtr->time_out && !$dtr->pm_time_in && empty($dtr->proof_path) && $dtr->record_date && $dtr->record_date->isToday())
                                    <div class="mt-3 p-3 rounded-3" style="background:#f5f3ff; border:1px solid #c4b5fd;">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <div class="small" style="color:#4c1d95;">
                                                <strong><i class="bi bi-house-laptop me-1"></i>Half-Day WFH Only?</strong>
                                                Not returning for the afternoon session? Upload your 1 WFH Proof now so your coordinator can verify your AM hours.
                                            </div>
                                            <button type="button" class="btn btn-sm fw-semibold" style="background:#6d28d9; color:#fff;"
                                                    onclick="document.getElementById('standaloneWfhProofForm').classList.toggle('d-none')">
                                                <i class="bi bi-upload me-1"></i> Submit Half-Day Proof
                                            </button>
                                        </div>
                                        <form id="standaloneWfhProofForm" action="{{ route('student.dtr.update', $dtr->id) }}" method="POST" enctype="multipart/form-data" class="mt-3 d-none">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="slot" value="wfh_proof">
                                            <div class="mb-2">
                                                <label class="form-label fw-bold small" style="color:#4c1d95;">WFH Proof (JPG, PNG, WEBP, or PDF) <span class="text-danger">*</span></label>
                                                <input type="file" class="form-control form-control-sm" name="proof_file" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label fw-semibold small text-dark">Task Summary (Optional)</label>
                                                <textarea class="form-control form-control-sm" name="wfh_notes" rows="2" placeholder="Briefly describe your morning WFH tasks..."></textarea>
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-primary fw-semibold">
                                                <i class="bi bi-send-check me-1"></i> Submit WFH Half-Day Proof
                                            </button>
                                        </form>
                                    </div>
                                @endif

                                @elseif($nextAction === 'am_out')
                                    @php
                                        $amInAt = $dtr->time_in;
                                        $amMinOut = $amInAt ? $amInAt->copy()->addHour() : null;
                                        $amCanOut = !$amMinOut || now()->gte($amMinOut);
                                    @endphp
                                    @if(!$amCanOut)
                                        <div class="alert alert-warning py-2 small mb-3">
                                            <i class="bi bi-hourglass-split me-1"></i>
                                            <strong>1-Hour Minimum Interval:</strong> You clocked in at <strong>{{ $amInAt->format('g:i A') }}</strong>. You may AM Time Out starting at <strong>{{ $amMinOut->format('g:i A') }}</strong> (1 hour after Time In).
                                        </div>
                                    @endif
                                    @if($dtr->am_time_out_status === 'rejected')
                                        <div class="alert alert-danger py-2 small mb-3">
                                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                            Your previous AM Clock Out ({{ $dtr->time_out ? $dtr->time_out->format('h:i A') : '' }}) was <strong>Auto-Rejected</strong> because your GPS was outside the office location. Please re-submit while inside the office radius.
                                        </div>
                                    @endif
                                    {{-- Show AM Out clock form (Inlined) --}}
                                    <form action="{{ route('student.dtr.update', $dtr->id) }}" method="POST"
                                          enctype="multipart/form-data"
                                          id="slotForm_am_out"
                                          onsubmit="return validateSlotForm(event, 'am_out')">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="slot" value="am_out">
                                        <input type="hidden" name="latitude" id="latitude_am_out" value="{{ old('latitude') }}">
                                        <input type="hidden" name="longitude" id="longitude_am_out" value="{{ old('longitude') }}">
                                        <input type="hidden" name="address" id="address_am_out" value="{{ old('address') }}">

                                        <div class="mb-3">
                                            <label for="time_out_am_out" class="form-label fw-bold">AM Clock Out Time (Before Lunch)</label>
                                            <input type="time"
                                                   class="form-control form-control-lg @error('time_out') is-invalid @enderror"
                                                   id="time_out_am_out"
                                                   name="time_out"
                                                   value="{{ old('time_out', date('H:i')) }}"
                                                   required>
                                            @error('time_out')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        @if($dtr->is_wfh)
                                            <div class="p-3 rounded-3 mb-3" style="background:#f5f3ff; border:1px solid #c4b5fd;">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="wfh_halfday" id="wfhHalfDayCheck" value="1"
                                                           {{ old('wfh_halfday') ? 'checked' : '' }}
                                                           onchange="toggleWfhHalfDayProof(this.checked)">
                                                    <label class="form-check-label fw-bold small" for="wfhHalfDayCheck" style="color:#4c1d95;">
                                                        Half-Day Only (End WFH today &amp; upload proof now)
                                                    </label>
                                                </div>
                                                <div class="text-muted mt-1" style="font-size:0.75rem;">
                                                    Leave unchecked if you will still return for your Afternoon (PM) session.
                                                </div>

                                                <div id="wfhHalfDayProofBox" class="mt-3 {{ old('wfh_halfday') ? '' : 'd-none' }}">
                                                    <div class="mb-2">
                                                        <label for="wfh_halfday_proof_file" class="form-label fw-bold small" style="color:#4c1d95;">
                                                            WFH Proof / Accomplishment (Photo, Screenshot, or PDF) <span class="text-danger">*</span>
                                                        </label>
                                                        <input type="file" class="form-control form-control-sm @error('proof_file') is-invalid @enderror"
                                                               id="wfh_halfday_proof_file" name="proof_file" accept=".jpg,.jpeg,.png,.webp,.pdf"
                                                               {{ old('wfh_halfday') ? 'required' : '' }}>
                                                        @error('proof_file')
                                                            <div class="invalid-feedback">{{ $message }}</div>
                                                        @enderror
                                                    </div>
                                                    <div>
                                                        <label for="wfh_halfday_notes" class="form-label fw-semibold small text-dark">Task Summary / Remarks (Optional)</label>
                                                        <textarea class="form-control form-control-sm" id="wfh_halfday_notes" name="wfh_notes" rows="2"
                                                                  placeholder="Briefly describe your morning WFH tasks...">{{ old('wfh_notes') }}</textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif

                                        @if(!$dtr->is_wfh)
                                        <div class="card border rounded-3 mb-3 bg-light" id="gpsCard_am_out">
                                            <div class="card-header bg-transparent py-2 d-flex justify-content-between align-items-center border-bottom">
                                                <span class="fw-semibold small text-dark">
                                                    <i class="bi bi-geo-alt-fill text-success me-1"></i> AM Clock Out GPS Verification
                                                </span>
                                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2"
                                                        id="btnRefreshLocation_am_out"
                                                        onclick="fetchLocation_slot('am_out')">
                                                    <i class="bi bi-arrow-clockwise"></i> Refresh GPS
                                                </button>
                                            </div>
                                            <div class="card-body py-3">
                                                <div id="locationLoading_am_out" class="text-center py-3">
                                                    <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                                                    <div class="fw-semibold text-dark small">Acquiring your GPS location...</div>
                                                    <div class="small text-muted mt-1">Please tap <strong>"Allow"</strong> when prompted for location access.</div>
                                                </div>

                                                <div id="locationSuccess_am_out" class="d-none">
                                                    <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                                        <span class="badge bg-success text-white px-2 py-1">
                                                            <i class="bi bi-check-circle-fill me-1"></i> GPS Location Verified
                                                        </span>
                                                        <span class="badge bg-light text-secondary border px-2 py-1" id="accuracyBadge_am_out">
                                                            ±0m accuracy
                                                        </span>
                                                    </div>
                                                    <div class="fw-semibold text-dark small mb-1" id="locationAddress_am_out">
                                                        Resolving address...
                                                    </div>
                                                    <div class="text-muted small" style="font-family:monospace;" id="locationCoords_am_out">
                                                        Lat: --, Lng: --
                                                    </div>
                                                    <div id="miniMapContainer_am_out" class="mt-3 rounded border overflow-hidden" style="height:160px;width:100%;"></div>
                                                </div>

                                                <div id="locationError_am_out" class="d-none py-2">
                                                    <div class="p-3 bg-danger-subtle border border-danger-subtle rounded-3 text-danger mb-2">
                                                        <div class="d-flex align-items-start gap-2">
                                                            <i class="bi bi-exclamation-triangle-fill fs-5 mt-1 flex-shrink-0"></i>
                                                            <div class="w-100">
                                                                <strong class="d-block mb-1">GPS Location Is Required</strong>
                                                                <span id="errorMessage_am_out">Unable to detect location. You cannot submit until your location is turned on and allowed.</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="text-center mt-3">
                                                        <button type="button" class="btn btn-danger btn-sm px-4 fw-semibold"
                                                                onclick="fetchLocation_slot('am_out', true)">
                                                            <i class="bi bi-geo-fill me-1"></i> Try Again / Refresh Location
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="card-footer bg-transparent py-2 text-muted small border-top">
                                                <i class="bi bi-shield-check text-success"></i> Coordinates are stamped on your attendance record for supervisor verification.
                                            </div>
                                        </div>

                                        <div class="d-grid gap-2">
                                            <button type="submit"
                                                    class="btn btn-lg fw-semibold opacity-75 btn-secondary"
                                                    id="btnSubmitSlot_am_out"
                                                    data-label="Confirm AM Clock Out"
                                                    data-btn-color="btn-success"
                                                    disabled>
                                                <i class="bi bi-geo-alt me-1"></i> Waiting for Location...
                                            </button>
                                        </div>
                                        @else
                                        <div class="d-grid gap-2">
                                            <button type="submit"
                                                    class="btn btn-lg fw-semibold btn-success"
                                                    id="btnSubmitSlot_am_out">
                                                <i class="bi bi-house-laptop me-1"></i> Confirm AM Clock Out (WFH)
                                            </button>
                                        </div>
                                        @endif
                                    </form>

                                @elseif($nextAction === 'blocked' && !$dtr->time_out)
                                    {{-- AM In pending approval --}}
                                    <div class="alert alert-warning py-2 mb-0">
                                        <i class="bi bi-hourglass-split me-1"></i>
                                        Waiting for supervisor to approve your <strong>AM Clock In</strong> before you can clock out.
                                    </div>

                                @else
                                    <div class="text-muted small fst-italic">
                                        <i class="bi bi-lock me-1"></i> Not yet available
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- ═══════════════════════════════════════════════════════
                         SLOT 3 — PM Time In
                    ═══════════════════════════════════════════════════════ --}}
                    <div class="mb-4 pb-4 border-bottom">
                        <div class="d-flex align-items-start gap-3">
                            <div style="width:52px;height:52px;background:#fef3c7;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <i class="bi bi-sun" style="font-size:1.6rem;color:#d97706;"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-muted small fw-semibold text-uppercase">PM Time In / After Lunch (Slot 3)</span>
                                    @if($dtr->pm_time_in)
                                        @if($dtr->pm_time_in_status === 'verified')
                                            <span class="badge bg-success px-2 py-1"><i class="bi bi-check-circle-fill me-1"></i>Auto-Accepted</span>
                                        @elseif($dtr->pm_time_in_status === 'rejected')
                                            <span class="badge bg-danger px-2 py-1"><i class="bi bi-x-circle-fill me-1"></i>Auto-Rejected</span>
                                        @else
                                            <span class="badge bg-warning text-dark px-2 py-1"><i class="bi bi-clock-history me-1"></i>Pending Approval</span>
                                        @endif
                                    @endif
                                </div>

                                @if($dtr->pm_time_in && $dtr->pm_time_in_status !== 'rejected')
                                    <div style="font-size:1.7rem;font-weight:700;color:#1e293b;">
                                        {{ $dtr->pm_time_in->format('h:i A') }}
                                    </div>
                                    <div class="mt-2 p-2 rounded bg-light border">
                                        <div class="d-flex align-items-start gap-2">
                                            <i class="bi bi-geo-alt-fill text-warning mt-1"></i>
                                            <div class="small">
                                                @if($dtr->hasPmTimeInLocation())
                                                    <div class="fw-semibold text-dark">{{ $dtr->pm_time_in_address ?? 'GPS Location Verified' }}</div>
                                                    <div class="text-muted" style="font-family:monospace;font-size:0.82rem;">
                                                        Lat: {{ number_format($dtr->pm_time_in_latitude, 6) }}, Lng: {{ number_format($dtr->pm_time_in_longitude, 6) }}
                                                    </div>
                                                    <a href="{{ $dtr->pm_time_in_map_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-link p-0 text-decoration-none mt-1">
                                                        <i class="bi bi-box-arrow-up-right me-1"></i> Open in Google Maps
                                                    </a>
                                                @else
                                                    <span class="text-muted">No GPS coordinates recorded.</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                @elseif($nextAction === 'pm_in')
                                    @if($dtr->pm_time_in_status === 'rejected')
                                        <div class="alert alert-danger py-2 small mb-3">
                                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                            Your previous PM Clock In ({{ $dtr->pm_time_in ? $dtr->pm_time_in->format('h:i A') : '' }}) was <strong>Auto-Rejected</strong> because your GPS was outside the office location. Please re-submit while inside the office radius.
                                        </div>
                                    @endif
                                    {{-- Show PM In clock form (Inlined) --}}
                                    <form action="{{ route('student.dtr.update', $dtr->id) }}" method="POST"
                                          id="slotForm_pm_in"
                                          onsubmit="return validateSlotForm(event, 'pm_in')">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="slot" value="pm_in">
                                        <input type="hidden" name="latitude" id="latitude_pm_in" value="{{ old('latitude') }}">
                                        <input type="hidden" name="longitude" id="longitude_pm_in" value="{{ old('longitude') }}">
                                        <input type="hidden" name="address" id="address_pm_in" value="{{ old('address') }}">

                                        <div class="mb-3">
                                            <label for="pm_time_in_pm_in" class="form-label fw-bold">PM Clock In Time (After Lunch)</label>
                                            <input type="time"
                                                   class="form-control form-control-lg @error('pm_time_in') is-invalid @enderror"
                                                   id="pm_time_in_pm_in"
                                                   name="pm_time_in"
                                                   value="{{ old('pm_time_in', date('H:i')) }}"
                                                   required>
                                            @error('pm_time_in')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        @if(!$dtr->is_wfh)
                                        <div class="card border rounded-3 mb-3 bg-light" id="gpsCard_pm_in">
                                            <div class="card-header bg-transparent py-2 d-flex justify-content-between align-items-center border-bottom">
                                                <span class="fw-semibold small text-dark">
                                                    <i class="bi bi-geo-alt-fill text-warning me-1"></i> PM Clock In GPS Verification
                                                </span>
                                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2"
                                                        id="btnRefreshLocation_pm_in"
                                                        onclick="fetchLocation_slot('pm_in')">
                                                    <i class="bi bi-arrow-clockwise"></i> Refresh GPS
                                                </button>
                                            </div>
                                            <div class="card-body py-3">
                                                <div id="locationLoading_pm_in" class="text-center py-3">
                                                    <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                                                    <div class="fw-semibold text-dark small">Acquiring your GPS location...</div>
                                                    <div class="small text-muted mt-1">Please tap <strong>"Allow"</strong> when prompted for location access.</div>
                                                </div>

                                                <div id="locationSuccess_pm_in" class="d-none">
                                                    <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                                        <span class="badge bg-success text-white px-2 py-1">
                                                            <i class="bi bi-check-circle-fill me-1"></i> GPS Location Verified
                                                        </span>
                                                        <span class="badge bg-light text-secondary border px-2 py-1" id="accuracyBadge_pm_in">
                                                            ±0m accuracy
                                                        </span>
                                                    </div>
                                                    <div class="fw-semibold text-dark small mb-1" id="locationAddress_pm_in">
                                                        Resolving address...
                                                    </div>
                                                    <div class="text-muted small" style="font-family:monospace;" id="locationCoords_pm_in">
                                                        Lat: --, Lng: --
                                                    </div>
                                                    <div id="miniMapContainer_pm_in" class="mt-3 rounded border overflow-hidden" style="height:160px;width:100%;"></div>
                                                </div>

                                                <div id="locationError_pm_in" class="d-none py-2">
                                                    <div class="p-3 bg-danger-subtle border border-danger-subtle rounded-3 text-danger mb-2">
                                                        <div class="d-flex align-items-start gap-2">
                                                            <i class="bi bi-exclamation-triangle-fill fs-5 mt-1 flex-shrink-0"></i>
                                                            <div class="w-100">
                                                                <strong class="d-block mb-1">GPS Location Is Required</strong>
                                                                <span id="errorMessage_pm_in">Unable to detect location. You cannot submit until your location is turned on and allowed.</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="text-center mt-3">
                                                        <button type="button" class="btn btn-danger btn-sm px-4 fw-semibold"
                                                                onclick="fetchLocation_slot('pm_in', true)">
                                                            <i class="bi bi-geo-fill me-1"></i> Try Again / Refresh Location
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="card-footer bg-transparent py-2 text-muted small border-top">
                                                <i class="bi bi-shield-check text-warning"></i> Coordinates are stamped on your attendance record for supervisor verification.
                                            </div>
                                        </div>

                                        <div class="d-grid gap-2">
                                            <button type="submit"
                                                    class="btn btn-lg fw-semibold opacity-75 btn-secondary"
                                                    id="btnSubmitSlot_pm_in"
                                                    data-label="Confirm PM Clock In"
                                                    data-btn-color="btn-warning"
                                                    disabled>
                                                <i class="bi bi-geo-alt me-1"></i> Waiting for Location...
                                            </button>
                                        </div>
                                        @else
                                        <div class="d-grid gap-2">
                                            <button type="submit"
                                                    class="btn btn-lg fw-semibold btn-warning text-dark"
                                                    id="btnSubmitSlot_pm_in">
                                                <i class="bi bi-house-laptop me-1"></i> Confirm PM Clock In (WFH)
                                            </button>
                                        </div>
                                        @endif
                                    </form>

                                @elseif($nextAction === 'blocked' && $dtr->time_out && !$dtr->pm_time_in)
                                    <div class="alert alert-warning py-2 mb-0">
                                        <i class="bi bi-hourglass-split me-1"></i>
                                        Waiting for supervisor to approve your <strong>AM Clock Out</strong> before you can clock in for PM.
                                    </div>

                                @else
                                    <div class="text-muted small fst-italic">
                                        <i class="bi bi-lock me-1"></i> Not yet available
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- ═══════════════════════════════════════════════════════
                         SLOT 4 — PM Time Out
                    ═══════════════════════════════════════════════════════ --}}
                    <div class="mb-4">
                        <div class="d-flex align-items-start gap-3">
                            <div style="width:52px;height:52px;background:#fdf2f8;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <i class="bi bi-moon" style="font-size:1.6rem;color:#9333ea;"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-muted small fw-semibold text-uppercase">PM Time Out / End of Day (Slot 4)</span>
                                    @if($dtr->pm_time_out)
                                        <div>
                                            @if($dtr->isOvertimeRecorded())
                                                <span class="badge px-2 py-1 me-1" style="background:#7c3aed;color:#fff;"><i class="bi bi-moon-stars-fill me-1"></i>Overtime</span>
                                            @endif
                                            @if($dtr->pm_time_out_status === 'verified')
                                                <span class="badge bg-success px-2 py-1"><i class="bi bi-check-circle-fill me-1"></i>Auto-Accepted</span>
                                            @elseif($dtr->pm_time_out_status === 'rejected')
                                                <span class="badge bg-danger px-2 py-1"><i class="bi bi-x-circle-fill me-1"></i>Auto-Rejected</span>
                                            @else
                                                <span class="badge bg-warning text-dark px-2 py-1"><i class="bi bi-clock-history me-1"></i>Pending Approval</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                @if($dtr->pm_time_out && $dtr->pm_time_out_status !== 'rejected')
                                    <div style="font-size:1.7rem;font-weight:700;color:#1e293b;">
                                        {{ $dtr->pm_time_out->format('h:i A') }}
                                    </div>
                                    <div class="mt-2 p-2 rounded bg-light border">
                                        <div class="d-flex align-items-start gap-2">
                                            <i class="bi bi-geo-alt-fill text-purple mt-1" style="color:#9333ea;"></i>
                                            <div class="small">
                                                @if($dtr->hasPmTimeOutLocation())
                                                    <div class="fw-semibold text-dark">{{ $dtr->pm_time_out_address ?? 'GPS Location Verified' }}</div>
                                                    <div class="text-muted" style="font-family:monospace;font-size:0.82rem;">
                                                        Lat: {{ number_format($dtr->pm_time_out_latitude, 6) }}, Lng: {{ number_format($dtr->pm_time_out_longitude, 6) }}
                                                    </div>
                                                    <a href="{{ $dtr->pm_time_out_map_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-link p-0 text-decoration-none mt-1">
                                                        <i class="bi bi-box-arrow-up-right me-1"></i> Open in Google Maps
                                                    </a>
                                                @else
                                                    <span class="text-muted">No GPS coordinates recorded.</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                @elseif($nextAction === 'pm_out')
                                    @php
                                        $pmInAt = $dtr->pm_time_in;
                                        $pmMinOut = $pmInAt ? $pmInAt->copy()->addHour() : null;
                                        $pmCanOut = !$pmMinOut || now()->gte($pmMinOut);
                                        $scheduledEndHi = (isset($coordinator) && $coordinator && $coordinator->dtr_end_time)
                                            ? substr(trim($coordinator->dtr_end_time), 0, 5)
                                            : '17:00';
                                        $scheduledEndFmt = \Carbon\Carbon::parse($scheduledEndHi)->format('h:i A');
                                        $nowHi = date('H:i');
                                        $isPastScheduledEnd = $nowHi > $scheduledEndHi;
                                        $defaultOvertimeChoice = old('is_overtime', $isPastScheduledEnd ? '1' : '0');
                                    @endphp
                                    @if(!$pmCanOut)
                                        <div class="alert alert-warning py-2 small mb-3">
                                            <i class="bi bi-hourglass-split me-1"></i>
                                            <strong>1-Hour Minimum Interval:</strong> You clocked in at <strong>{{ $pmInAt->format('g:i A') }}</strong>. You may PM Time Out starting at <strong>{{ $pmMinOut->format('g:i A') }}</strong> (1 hour after Time In).
                                        </div>
                                    @endif
                                    @if($dtr->pm_time_out_status === 'rejected')
                                        <div class="alert alert-danger py-2 small mb-3">
                                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                            Your previous PM Clock Out ({{ $dtr->pm_time_out ? $dtr->pm_time_out->format('h:i A') : '' }}) was <strong>Auto-Rejected</strong> because your GPS was outside the office location. Please re-submit while inside the office radius.
                                        </div>
                                    @endif

                                    @if($isPastScheduledEnd)
                                        <div class="alert py-2 small mb-3" style="background:#f5f3ff; border:1px solid #c4b5fd; color:#4c1d95;">
                                            <i class="bi bi-moon-stars-fill me-1"></i>
                                            <strong>Past Scheduled PM Time Out ({{ $scheduledEndFmt }}):</strong>
                                            Select <strong>Overtime (Evening Time Out)</strong> below if you worked overtime past {{ $scheduledEndFmt }}, or select <strong>Regular PM Time Out</strong> to record your regular shift end ({{ $scheduledEndFmt }}).
                                        </div>
                                    @endif

                                    {{-- Show PM Out clock form (Inlined) --}}
                                    <form action="{{ route('student.dtr.update', $dtr->id) }}" method="POST"
                                          enctype="multipart/form-data"
                                          id="slotForm_pm_out"
                                          onsubmit="return validateSlotForm(event, 'pm_out')">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="slot" value="pm_out">
                                        <input type="hidden" name="latitude" id="latitude_pm_out" value="{{ old('latitude') }}">
                                        <input type="hidden" name="longitude" id="longitude_pm_out" value="{{ old('longitude') }}">
                                        <input type="hidden" name="address" id="address_pm_out" value="{{ old('address') }}">

                                        {{-- Regular vs Overtime Mode Selector --}}
                                        <div class="mb-3">
                                            <label class="form-label fw-bold small text-uppercase text-muted mb-2">Select PM Time Out Type</label>
                                            <div class="row g-2">
                                                <div class="col-sm-6">
                                                    <label id="cardRegularPmOut" for="pmOutModeRegular" class="d-flex align-items-start gap-2 p-3 rounded-3 border w-100" style="cursor:pointer; transition:all 0.15s; {{ $defaultOvertimeChoice == '0' ? 'background:#f5f3ff; border-color:#7c3aed !important;' : 'background:#fff;' }}">
                                                        <input type="radio" name="is_overtime" id="pmOutModeRegular" value="0" class="form-check-input mt-1"
                                                               {{ $defaultOvertimeChoice == '0' ? 'checked' : '' }}
                                                               onchange="handlePmOutModeChange('0', '{{ $scheduledEndHi }}', '{{ $nowHi }}')">
                                                        <div>
                                                            <div class="fw-bold text-dark small">Regular PM Time Out</div>
                                                            <div class="text-muted" style="font-size:0.75rem;">Up to scheduled end ({{ $scheduledEndFmt }})</div>
                                                        </div>
                                                    </label>
                                                </div>
                                                <div class="col-sm-6">
                                                    <label id="cardOvertimePmOut" for="pmOutModeOvertime" class="d-flex align-items-start gap-2 p-3 rounded-3 border w-100" style="cursor:pointer; transition:all 0.15s; {{ $defaultOvertimeChoice == '1' ? 'background:#f5f3ff; border-color:#7c3aed !important;' : 'background:#fff;' }}">
                                                        <input type="radio" name="is_overtime" id="pmOutModeOvertime" value="1" class="form-check-input mt-1"
                                                               {{ $defaultOvertimeChoice == '1' ? 'checked' : '' }}
                                                               onchange="handlePmOutModeChange('1', '{{ $scheduledEndHi }}', '{{ $nowHi }}')">
                                                        <div>
                                                            <div class="fw-bold small" style="color:#5b21b6;"><i class="bi bi-moon-stars-fill me-1"></i>Overtime (Evening)</div>
                                                            <div class="text-muted" style="font-size:0.75rem;">Extended work past {{ $scheduledEndFmt }}</div>
                                                        </div>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label for="pm_time_out_pm_out" class="form-label fw-bold" id="labelPmTimeOutInput">
                                                {{ $defaultOvertimeChoice == '1' ? 'Overtime / Evening Clock Out Time' : 'PM Clock Out Time (End of Day)' }}
                                            </label>
                                            <input type="time"
                                                   class="form-control form-control-lg @error('pm_time_out') is-invalid @enderror"
                                                   id="pm_time_out_pm_out"
                                                   name="pm_time_out"
                                                   value="{{ old('pm_time_out', ($defaultOvertimeChoice == '0' && $isPastScheduledEnd) ? $scheduledEndHi : $nowHi) }}"
                                                   oninput="handlePmTimeInputManualChange(this.value, '{{ $scheduledEndHi }}')"
                                                   required>
                                            @error('pm_time_out')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        @if($dtr->is_wfh)
                                            <div class="p-3 rounded-3 mb-3" style="background:#f5f3ff; border:1px solid #c4b5fd;">
                                                <div class="fw-bold small mb-1" style="color:#4c1d95;">
                                                    <i class="bi bi-house-laptop me-1"></i> Work From Home (WFH) — End-of-Day Proof Required
                                                </div>
                                                <p class="text-muted mb-2" style="font-size:0.76rem;">
                                                    Upload <strong>1 Proof / Accomplishment</strong> (screenshot, workplace photo, or PDF) so your Company Coordinator can verify and approve today's WFH attendance.
                                                </p>
                                                <div class="mb-2">
                                                    <label for="wfh_pm_proof_file" class="form-label fw-bold small text-dark">
                                                        Supporting Proof (JPG, PNG, WEBP, or PDF — Max 5MB) <span class="text-danger">*</span>
                                                    </label>
                                                    <input type="file" class="form-control @error('proof_file') is-invalid @enderror"
                                                           id="wfh_pm_proof_file" name="proof_file" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
                                                    @error('proof_file')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                                <div>
                                                    <label for="wfh_pm_notes" class="form-label fw-semibold small text-dark">Task Summary / Accomplishments (Optional)</label>
                                                    <textarea class="form-control form-control-sm" id="wfh_pm_notes" name="wfh_notes" rows="2"
                                                              placeholder="Briefly describe the tasks you completed while working from home...">{{ old('wfh_notes') }}</textarea>
                                                </div>
                                            </div>
                                        @endif

                                        @if(!$dtr->is_wfh)
                                        <div class="card border rounded-3 mb-3 bg-light" id="gpsCard_pm_out">
                                            <div class="card-header bg-transparent py-2 d-flex justify-content-between align-items-center border-bottom">
                                                <span class="fw-semibold small text-dark">
                                                    <i class="bi bi-geo-alt-fill text-primary me-1"></i> PM Clock Out GPS Verification
                                                </span>
                                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2"
                                                        id="btnRefreshLocation_pm_out"
                                                        onclick="fetchLocation_slot('pm_out')">
                                                    <i class="bi bi-arrow-clockwise"></i> Refresh GPS
                                                </button>
                                            </div>
                                            <div class="card-body py-3">
                                                <div id="locationLoading_pm_out" class="text-center py-3">
                                                    <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                                                    <div class="fw-semibold text-dark small">Acquiring your GPS location...</div>
                                                    <div class="small text-muted mt-1">Please tap <strong>"Allow"</strong> when prompted for location access.</div>
                                                </div>

                                                <div id="locationSuccess_pm_out" class="d-none">
                                                    <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                                        <span class="badge bg-success text-white px-2 py-1">
                                                            <i class="bi bi-check-circle-fill me-1"></i> GPS Location Verified
                                                        </span>
                                                        <span class="badge bg-light text-secondary border px-2 py-1" id="accuracyBadge_pm_out">
                                                            ±0m accuracy
                                                        </span>
                                                    </div>
                                                    <div class="fw-semibold text-dark small mb-1" id="locationAddress_pm_out">
                                                        Resolving address...
                                                    </div>
                                                    <div class="text-muted small" style="font-family:monospace;" id="locationCoords_pm_out">
                                                        Lat: --, Lng: --
                                                    </div>
                                                    <div id="miniMapContainer_pm_out" class="mt-3 rounded border overflow-hidden" style="height:160px;width:100%;"></div>
                                                </div>

                                                <div id="locationError_pm_out" class="d-none py-2">
                                                    <div class="p-3 bg-danger-subtle border border-danger-subtle rounded-3 text-danger mb-2">
                                                        <div class="d-flex align-items-start gap-2">
                                                            <i class="bi bi-exclamation-triangle-fill fs-5 mt-1 flex-shrink-0"></i>
                                                            <div class="w-100">
                                                                <strong class="d-block mb-1">GPS Location Is Required</strong>
                                                                <span id="errorMessage_pm_out">Unable to detect location. You cannot submit until your location is turned on and allowed.</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="text-center mt-3">
                                                        <button type="button" class="btn btn-danger btn-sm px-4 fw-semibold"
                                                                onclick="fetchLocation_slot('pm_out', true)">
                                                            <i class="bi bi-geo-fill me-1"></i> Try Again / Refresh Location
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="card-footer bg-transparent py-2 text-muted small border-top">
                                                <i class="bi bi-shield-check text-primary"></i> Coordinates are stamped on your attendance record for supervisor verification.
                                            </div>
                                        </div>

                                        <div class="d-grid gap-2">
                                            <button type="submit"
                                                    class="btn btn-lg fw-semibold opacity-75 btn-secondary"
                                                    id="btnSubmitSlot_pm_out"
                                                    data-label="Confirm PM Clock Out"
                                                    data-btn-color="btn-primary"
                                                    disabled>
                                                <i class="bi bi-geo-alt me-1"></i> Waiting for Location...
                                            </button>
                                        </div>
                                        @else
                                        <div class="d-grid gap-2">
                                            <button type="submit"
                                                    class="btn btn-lg fw-semibold btn-primary"
                                                    id="btnSubmitSlot_pm_out">
                                                <i class="bi bi-house-laptop me-1"></i> Submit PM Clock Out &amp; WFH Proof
                                            </button>
                                        </div>
                                        @endif
                                    </form>

                                @elseif($nextAction === 'blocked' && $dtr->pm_time_in && !$dtr->pm_time_out)
                                    <div class="alert alert-warning py-2 mb-0">
                                        <i class="bi bi-hourglass-split me-1"></i>
                                        Waiting for supervisor to approve your <strong>PM Clock In</strong> before you can clock out.
                                    </div>

                                @else
                                    <div class="text-muted small fst-italic">
                                        <i class="bi bi-lock me-1"></i> Not yet available
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Hours Summary (shown when PM out done) --}}
                    @if($dtr->pm_time_out || $dtr->status === 'verified')
                        <div class="row g-3 mb-4 pt-3 border-top">
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded-3 text-center border">
                                    <div class="text-muted small mb-1 fw-semibold">Total Hours Rendered</div>
                                    <div style="font-size:1.5rem;font-weight:800;color:#059669;">
                                        {{ formatHoursMinutes($dtr->hours_worked ?? 0) }}
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded-3 text-center border">
                                    <div class="text-muted small mb-1 fw-semibold">Overall Status</div>
                                    <div class="mt-1">
                                        @if($dtr->status === 'verified')
                                            <span class="badge bg-success px-3 py-2 fs-6"><i class="bi bi-check-circle-fill me-1"></i>Verified</span>
                                        @elseif($dtr->status === 'rejected')
                                            <span class="badge bg-danger px-3 py-2 fs-6"><i class="bi bi-x-circle-fill me-1"></i>Rejected</span>
                                        @else
                                            <span class="badge bg-warning text-dark px-3 py-2 fs-6"><i class="bi bi-clock-history me-1"></i>Pending</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="d-grid">
                        <a href="{{ route('student.dtr.index') }}" class="btn btn-outline-primary">
                            <i class="bi bi-list-ul me-1"></i> View All DTR Records
                        </a>
                    </div>

                </div>{{-- card-body --}}
            </div>{{-- card --}}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
// ─── GPS helpers shared by all slot forms ────────────────────────────────────
// Each slot form uses a suffix (_am_out, _pm_in, _pm_out) on its element IDs.
// gpsState tracks per-slot state: { hasLocation: bool, miniMap, marker }

const gpsState = {};

function getState(suffix) {
    if (!gpsState[suffix]) {
        gpsState[suffix] = { hasLocation: false, miniMap: null, marker: null };
    }
    return gpsState[suffix];
}

function showState_slot(suffix, state) {
    const lEl  = document.getElementById('locationLoading_' + suffix);
    const sEl  = document.getElementById('locationSuccess_' + suffix);
    const eEl  = document.getElementById('locationError_' + suffix);
    const btn  = document.getElementById('btnSubmitSlot_' + suffix);
    const st   = getState(suffix);

    if (lEl) lEl.classList.toggle('d-none', state !== 'loading');
    if (sEl) sEl.classList.toggle('d-none', state !== 'success');
    if (eEl) eEl.classList.toggle('d-none', state !== 'error');

    if (btn) {
        if (state === 'success') {
            st.hasLocation = true;
            btn.disabled = false;
            btn.classList.remove('btn-secondary', 'opacity-75');
            btn.classList.add(btn.dataset.btnColor || 'btn-success');
            btn.innerHTML = '<i class="bi bi-check-circle me-1"></i> ' + (btn.dataset.label || 'Confirm');
        } else if (state === 'loading') {
            if (!st.hasLocation) {
                btn.disabled = true;
                btn.classList.add('opacity-75');
                btn.innerHTML = '<i class="bi bi-geo-alt me-1"></i> Acquiring Location...';
            }
        } else {
            if (!st.hasLocation) {
                btn.disabled = true;
                btn.classList.add('opacity-75');
                btn.innerHTML = '<i class="bi bi-geo-alt me-1"></i> Location Required';
            }
        }
    }
}

function initMiniMap_slot(suffix, lat, lng) {
    const st        = getState(suffix);
    const container = document.getElementById('miniMapContainer_' + suffix);
    if (!container) return;

    if (!st.miniMap) {
        st.miniMap = L.map('miniMapContainer_' + suffix, {
            zoomControl: false,
            attributionControl: false
        }).setView([lat, lng], 16);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(st.miniMap);
        st.marker = L.marker([lat, lng]).addTo(st.miniMap);
    } else {
        st.miniMap.setView([lat, lng], 16);
        st.marker.setLatLng([lat, lng]);
        st.miniMap.invalidateSize();
    }
}

function applyLocation_slot(suffix, lat, lng, accuracy, address) {
    const latEl  = document.getElementById('latitude_' + suffix);
    const lngEl  = document.getElementById('longitude_' + suffix);
    const accBdg = document.getElementById('accuracyBadge_' + suffix);
    const coords = document.getElementById('locationCoords_' + suffix);
    const addrIn = document.getElementById('address_' + suffix);
    const addrDs = document.getElementById('locationAddress_' + suffix);

    if (latEl) latEl.value = lat;
    if (lngEl) lngEl.value = lng;
    if (accBdg) accBdg.textContent = '±' + accuracy + 'm accuracy';
    if (coords) coords.textContent = 'Lat: ' + Number(lat).toFixed(6) + ', Lng: ' + Number(lng).toFixed(6);

    sessionStorage.setItem('ojt_gps_lat', lat);
    sessionStorage.setItem('ojt_gps_lng', lng);
    sessionStorage.setItem('ojt_gps_acc', accuracy);
    sessionStorage.setItem('ojt_gps_time', Date.now());

    const guide = document.getElementById('unblockGuide_' + suffix);
    if (guide) guide.classList.add('d-none');

    showState_slot(suffix, 'success');
    initMiniMap_slot(suffix, lat, lng);

    if (address) {
        if (addrIn) addrIn.value = address;
        if (addrDs) addrDs.textContent = address;
        sessionStorage.setItem('ojt_gps_addr', address);
    } else {
        fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' + lat + '&lon=' + lng)
            .then(r => r.json())
            .then(data => {
                const resolved = (data && data.display_name) ? data.display_name : 'Coordinates: ' + Number(lat).toFixed(5) + ', ' + Number(lng).toFixed(5);
                if (addrIn) addrIn.value = resolved;
                if (addrDs) addrDs.textContent = resolved;
                sessionStorage.setItem('ojt_gps_addr', resolved);
            })
            .catch(() => {
                const fallback = 'Coordinates: ' + Number(lat).toFixed(5) + ', ' + Number(lng).toFixed(5);
                if (addrIn) addrIn.value = fallback;
                if (addrDs) addrDs.textContent = fallback;
            });
    }
}

function fetchLocation_slot(suffix, forceFresh) {
    forceFresh = forceFresh || false;
    const st = getState(suffix);
    const refreshBtn = document.getElementById('btnRefreshLocation_' + suffix);
    if (refreshBtn) refreshBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Locating...';

    const guide = document.getElementById('unblockGuide_' + suffix);
    if (guide && !forceFresh) guide.classList.add('d-none');

    if (forceFresh) {
        sessionStorage.removeItem('ojt_gps_lat');
        sessionStorage.removeItem('ojt_gps_lng');
        sessionStorage.removeItem('ojt_gps_time');
    }

    const cachedLat  = sessionStorage.getItem('ojt_gps_lat');
    const cachedLng  = sessionStorage.getItem('ojt_gps_lng');
    const cachedAcc  = sessionStorage.getItem('ojt_gps_acc');
    const cachedTime = sessionStorage.getItem('ojt_gps_time');
    const cachedAddr = sessionStorage.getItem('ojt_gps_addr');

    if (cachedLat && cachedLng && cachedTime && (Date.now() - Number(cachedTime) < 300000)) {
        applyLocation_slot(suffix, cachedLat, cachedLng, cachedAcc || 0, cachedAddr);
        if (refreshBtn) refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refresh GPS';
        return;
    } else {
        showState_slot(suffix, 'loading');
    }

    if (!navigator.geolocation) {
        showState_slot(suffix, 'error');
        const errEl = document.getElementById('errorMessage_' + suffix);
        if (errEl) errEl.textContent = 'Geolocation is not supported by your browser.';
        if (refreshBtn) refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refresh GPS';
        return;
    }

    function onSuccess(position) {
        const lat = position.coords.latitude;
        const lng = position.coords.longitude;
        const acc = Math.round(position.coords.accuracy);
        applyLocation_slot(suffix, lat, lng, acc);
        if (refreshBtn) refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refresh GPS';
    }

    function onError(error) {
        navigator.geolocation.getCurrentPosition(onSuccess, function(fallbackError) {
            if (refreshBtn) refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refresh GPS';
            if (!st.hasLocation) {
                showState_slot(suffix, 'error');
                let msg = 'Unable to detect location.';
                const isDenied = (error.code === error.PERMISSION_DENIED || fallbackError.code === fallbackError.PERMISSION_DENIED);
                if (isDenied) {
                    msg = 'Location permission was denied in your browser settings.';
                    if (guide) guide.classList.remove('d-none');
                } else if (fallbackError.code === fallbackError.POSITION_UNAVAILABLE) {
                    msg = 'Location signal unavailable. Please ensure GPS is enabled on your device.';
                } else if (fallbackError.code === fallbackError.TIMEOUT) {
                    msg = 'Location request timed out. Tap Try Again.';
                }
                const errEl = document.getElementById('errorMessage_' + suffix);
                if (errEl) errEl.textContent = msg;
            }
        }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 120000 });
    }

    navigator.geolocation.getCurrentPosition(onSuccess, onError, { enableHighAccuracy: false, timeout: 10000, maximumAge: 120000 });
}

function toggleWfhHalfDayProof(isChecked) {
    const box = document.getElementById('wfhHalfDayProofBox');
    const fileInput = document.getElementById('wfh_halfday_proof_file');
    if (box) {
        box.classList.toggle('d-none', !isChecked);
    }
    if (fileInput) {
        fileInput.required = !!isChecked;
    }
}

function handlePmOutModeChange(mode, scheduledEndHi, nowHi) {
    const cardRegular = document.getElementById('cardRegularPmOut');
    const cardOvertime = document.getElementById('cardOvertimePmOut');
    const timeInput = document.getElementById('pm_time_out_pm_out');
    const labelEl = document.getElementById('labelPmTimeOutInput');
    const submitBtn = document.getElementById('btnSubmitSlot_pm_out');

    if (cardRegular && cardOvertime) {
        if (mode === '1') {
            cardOvertime.style.background = '#f5f3ff';
            cardOvertime.style.borderColor = '#7c3aed';
            cardRegular.style.background = '#fff';
            cardRegular.style.borderColor = '#dee2e6';
        } else {
            cardRegular.style.background = '#f5f3ff';
            cardRegular.style.borderColor = '#7c3aed';
            cardOvertime.style.background = '#fff';
            cardOvertime.style.borderColor = '#dee2e6';
        }
    }

    if (labelEl) {
        labelEl.textContent = mode === '1'
            ? 'Overtime / Evening Clock Out Time'
            : 'PM Clock Out Time (End of Day)';
    }

    if (timeInput) {
        if (mode === '0' && timeInput.value > scheduledEndHi) {
            timeInput.value = scheduledEndHi;
        } else if (mode === '1' && nowHi > scheduledEndHi && timeInput.value <= scheduledEndHi) {
            timeInput.value = nowHi;
        }
    }

    if (submitBtn) {
        const newLabel = mode === '1' ? 'Confirm Overtime PM Clock Out' : 'Confirm PM Clock Out';
        submitBtn.setAttribute('data-label', newLabel);
        if (!submitBtn.disabled) {
            submitBtn.innerHTML = '<i class="bi bi-check-circle me-1"></i> ' + newLabel;
        }
    }
}

function handlePmTimeInputManualChange(val, scheduledEndHi) {
    const radioRegular = document.getElementById('pmOutModeRegular');
    const radioOvertime = document.getElementById('pmOutModeOvertime');
    if (!radioRegular || !radioOvertime || !val) return;

    if (val > scheduledEndHi && !radioOvertime.checked) {
        radioOvertime.checked = true;
        handlePmOutModeChange('1', scheduledEndHi, val);
    } else if (val <= scheduledEndHi && !radioRegular.checked) {
        radioRegular.checked = true;
        handlePmOutModeChange('0', scheduledEndHi, val);
    }
}

const isWfhDtrMode = {{ $dtr->is_wfh ? 'true' : 'false' }};

function validateSlotForm(event, suffix) {
    if (isWfhDtrMode) {
        return true;
    }

    const lat = document.getElementById('latitude_' + suffix);
    const lng = document.getElementById('longitude_' + suffix);
    const st  = getState(suffix);

    if (!lat || !lng || !lat.value || !lng.value || !st.hasLocation) {
        event.preventDefault();
        alert('GPS location is required. Please allow location access and try again.');
        if (!st.hasLocation) fetchLocation_slot(suffix, true);
        return false;
    }
    return true;
}

// ─── Auto-init all visible slot forms ────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    // Enforce HTTPS on mobile (Geolocation requires HTTPS)
    if (window.location.protocol === 'http:' && window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
        window.location.href = window.location.href.replace('http:', 'https:');
    }

    if (!isWfhDtrMode) {
        ['am_out', 'pm_in', 'pm_out'].forEach(function(suffix) {
            if (document.getElementById('latitude_' + suffix)) {
                fetchLocation_slot(suffix);
            }
        });
    }
});
</script>
@endpush
