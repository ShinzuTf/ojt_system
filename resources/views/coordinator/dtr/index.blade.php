@extends('layouts.app')

@section('title', 'Student DTR - OJT System')
@section('page-title', 'Student Daily Time Records')

@section('content')
@php
    $coordUser = $coordinator ?? auth()->user();
    $hasSchedule = $coordUser && $coordUser->hasDtrScheduleSet();
    $hasOfficeLoc = $coordUser && $coordUser->hasOfficeLocationSet();
    $isAutoDtrReady = $hasSchedule && $hasOfficeLoc;
@endphp
<div class="container-fluid">
    {{-- Office Location & Daily OJT Schedule Card --}}
    <div class="card shadow-sm border-0 mb-3" style="border-left: 4px solid {{ $isAutoDtrReady ? '#16a34a' : '#f59e0b' }} !important;">
        <div class="card-body py-3 px-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bi bi-geo-alt-fill text-danger me-1"></i> Office Location &amp; Daily OJT Schedule (Auto-DTR Verification)
                        </h6>
                        @if($isAutoDtrReady)
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size:0.72rem;">
                                <i class="bi bi-lightning-charge-fill me-1"></i> Auto-Accept / Auto-Reject Active
                            </span>
                        @else
                            <span class="badge bg-warning-subtle text-dark border border-warning px-2 py-1" style="font-size:0.72rem;">
                                <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i> Setup Required
                            </span>
                        @endif
                    </div>
                    <div class="d-flex flex-wrap gap-4 mt-2 small">
                        <div>
                            <span class="text-muted"><i class="bi bi-clock me-1 text-primary"></i>Allowed OJT Hours:</span>
                            @if($hasSchedule)
                                @php
                                    [$winStart, $winEnd] = $coordUser->effectiveDtrWindow();
                                    $schedType = $coordUser->dtr_schedule_type ?: 'full_day';
                                    $schedLabel = $schedType === 'half_day_am' ? 'Half Day (AM Only)' : ($schedType === 'half_day_pm' ? 'Half Day (PM Only)' : 'Full Day');
                                @endphp
                                <strong class="text-dark">
                                    {{ \Carbon\Carbon::createFromFormat('H:i', $winStart)->format('g:i A') }}
                                    –
                                    {{ \Carbon\Carbon::createFromFormat('H:i', $winEnd)->format('g:i A') }}
                                </strong>
                                <span class="badge bg-info-subtle text-info border ms-1">{{ $schedLabel }}</span>
                                <span class="badge bg-primary-subtle text-primary border ms-1">{{ number_format($coordUser->max_hours_per_day ?? 8, 2) + 0 }} hrs/day</span>
                            @else
                                <span class="text-danger fw-semibold">Not set</span>
                            @endif
                        </div>
                        <div>
                            <span class="text-muted"><i class="bi bi-pin-map-fill me-1 text-danger"></i>Office Location:</span>
                            @if($hasOfficeLoc)
                                <strong class="text-dark">{{ $coordUser->company_address ?: ('Lat: ' . number_format($coordUser->office_latitude, 5) . ', Lng: ' . number_format($coordUser->office_longitude, 5)) }}</strong>
                                <span class="badge bg-secondary-subtle text-dark border ms-1">Radius: {{ $coordUser->office_radius_meters ?? 200 }}m</span>
                            @else
                                <span class="text-danger fw-semibold">Not pinned on map</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div>
                    <button type="button" class="btn btn-primary btn-sm px-3 py-2 fw-semibold" onclick="openOfficeDtrSettingsModal()">
                        <i class="bi bi-sliders me-1"></i> Set OJT Hours &amp; Office Location
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
            <div>
                <h5 class="mb-0 text-primary fw-semibold"><i class="bi bi-clock-history me-1"></i> Assigned Students' DTR</h5>
                <small class="text-muted">Review attendance records and verify physical presence through GPS geolocation tracking</small>
            </div>
            <span class="badge bg-light text-secondary border px-3 py-2">
                Total Records: {{ $dtrs->total() }}
            </span>
        </div>
        <div class="card-body p-0">
            @if($dtrs->count())
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="min-width: 180px;">Student & Company</th>
                                <th>Date</th>
                                <th style="white-space:nowrap;"><i class="bi bi-box-arrow-in-right text-primary me-1"></i>AM In</th>
                                <th style="white-space:nowrap;"><i class="bi bi-box-arrow-right text-success me-1"></i>AM Out</th>
                                <th style="white-space:nowrap;"><i class="bi bi-sun text-warning me-1"></i>PM In</th>
                                <th style="white-space:nowrap;"><i class="bi bi-moon me-1" style="color:#9333ea;"></i>PM Out</th>
                                <th>Hours</th>
                                <th style="min-width: 220px;">Location / GPS</th>
                                <th>Status</th>
                                <th style="min-width: 140px;" class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($dtrs as $dtr)
                                @php
                                    $student = $dtr->student;
                                    $ojtInfo = $student?->ojtInfo;
                                    $placement = $student?->placements->first();
                                    $companyName = $ojtInfo?->company_name ?? $placement?->company?->company_name ?? 'Not assigned';
                                    $companyAddress = $ojtInfo?->company_address ?? 'Address not set';
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $student?->full_name ?? 'N/A' }}</div>
                                        <div class="text-muted small">
                                            <i class="bi bi-building"></i> {{ $companyName }}
                                        </div>
                                    </td>
                                    <td>
                                        <span class="fw-semibold">{{ $dtr->record_date ? \Carbon\Carbon::parse($dtr->record_date)->format('M d, Y') : '-' }}</span>
                                        <div class="text-muted small">{{ $dtr->record_date ? \Carbon\Carbon::parse($dtr->record_date)->format('l') : '' }}</div>
                                    </td>
                                    {{-- AM In --}}
                                    <td>
                                        @if($dtr->time_in)
                                            <code class="fw-bold">{{ \Carbon\Carbon::parse($dtr->time_in)->format('h:i A') }}</code>
                                            @if($dtr->am_time_in_status === 'verified')
                                                <div><span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.68rem;">✓ Verified</span></div>
                                            @elseif($dtr->am_time_in_status === 'pending')
                                                <div><span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size:0.68rem;">Pending</span></div>
                                            @elseif($dtr->am_time_in_status === 'rejected')
                                                <div><span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:0.68rem;">Rejected</span></div>
                                            @endif
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                    {{-- AM Out --}}
                                    <td>
                                        @if($dtr->time_out)
                                            <code class="fw-bold">{{ \Carbon\Carbon::parse($dtr->time_out)->format('h:i A') }}</code>
                                            @if($dtr->am_time_out_status === 'verified')
                                                <div><span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.68rem;">✓ Verified</span></div>
                                            @elseif($dtr->am_time_out_status === 'pending')
                                                <div><span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size:0.68rem;">Pending</span></div>
                                            @elseif($dtr->am_time_out_status === 'rejected')
                                                <div><span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:0.68rem;">Rejected</span></div>
                                            @endif
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                    {{-- PM In --}}
                                    <td>
                                        @if($dtr->pm_time_in)
                                            <code class="fw-bold">{{ \Carbon\Carbon::parse($dtr->pm_time_in)->format('h:i A') }}</code>
                                            @if($dtr->pm_time_in_status === 'verified')
                                                <div><span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.68rem;">✓ Verified</span></div>
                                            @elseif($dtr->pm_time_in_status === 'pending')
                                                <div><span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size:0.68rem;">Pending</span></div>
                                            @elseif($dtr->pm_time_in_status === 'rejected')
                                                <div><span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:0.68rem;">Rejected</span></div>
                                            @endif
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                    {{-- PM Out --}}
                                    <td>
                                        @if($dtr->pm_time_out)
                                            <code class="fw-bold">{{ \Carbon\Carbon::parse($dtr->pm_time_out)->format('h:i A') }}</code>
                                            @if($dtr->pm_time_out_status === 'verified')
                                                <div><span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.68rem;">✓ Verified</span></div>
                                            @elseif($dtr->pm_time_out_status === 'pending')
                                                <div><span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size:0.68rem;">Pending</span></div>
                                            @elseif($dtr->pm_time_out_status === 'rejected')
                                                <div><span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:0.68rem;">Rejected</span></div>
                                            @endif
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                    {{-- Hours --}}
                                    <td style="white-space:nowrap;">
                                        <span class="fw-bold">{{ formatHoursMinutes($dtr->hours_worked ?? 0) }}</span>
                                    </td>
                                    <td>
                                        @php
                                            $inLat = $dtr->time_in_latitude ?? $dtr->pm_time_in_latitude;
                                            $inLng = $dtr->time_in_longitude ?? $dtr->pm_time_in_longitude;
                                            $inAddr = $dtr->time_in_address ?? $dtr->pm_time_in_address;
                                            $inTimeFmt = $dtr->time_in
                                                ? \Carbon\Carbon::parse($dtr->time_in)->format('h:i A')
                                                : ($dtr->pm_time_in ? \Carbon\Carbon::parse($dtr->pm_time_in)->format('h:i A') . ' (PM)' : '');

                                            $outLat = $dtr->pm_time_out_latitude ?? $dtr->time_out_latitude;
                                            $outLng = $dtr->pm_time_out_longitude ?? $dtr->time_out_longitude;
                                            $outAddr = $dtr->pm_time_out_address ?? $dtr->time_out_address;
                                            $outTimeFmt = $dtr->pm_time_out
                                                ? \Carbon\Carbon::parse($dtr->pm_time_out)->format('h:i A')
                                                : ($dtr->time_out ? \Carbon\Carbon::parse($dtr->time_out)->format('h:i A') . ' (AM)' : '');

                                            $hasAnyGps = (!is_null($inLat) && !is_null($inLng)) || (!is_null($outLat) && !is_null($outLng));
                                        @endphp
                                        <div class="d-flex flex-column gap-1">
                                            @if(!is_null($inLat) && !is_null($inLng))
                                                <div class="small text-truncate" style="max-width: 200px;" title="Time In: {{ $inAddr }}">
                                                    <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                                                    <strong class="text-dark">In:</strong> {{ $inAddr ?? 'GPS Verified' }}
                                                </div>
                                            @endif

                                            @if(!is_null($outLat) && !is_null($outLng))
                                                <div class="small text-truncate" style="max-width: 200px;" title="Time Out: {{ $outAddr }}">
                                                    <i class="bi bi-geo-alt-fill text-success me-1"></i>
                                                    <strong class="text-dark">Out:</strong> {{ $outAddr ?? 'GPS Verified' }}
                                                </div>
                                            @endif

                                            @if($hasAnyGps)
                                                <div>
                                                    <button type="button" class="btn btn-sm btn-outline-info py-0 px-2 mt-1" 
                                                            style="font-size: 0.78rem;"
                                                            onclick="viewLocationModal(
                                                                '{{ addslashes($student?->full_name ?? 'Student') }}',
                                                                '{{ $dtr->record_date ? \Carbon\Carbon::parse($dtr->record_date)->format('M d, Y') : '' }}',
                                                                '{{ addslashes($companyName) }}',
                                                                '{{ addslashes($companyAddress) }}',
                                                                '{{ $inTimeFmt }}',
                                                                {{ $inLat ?? 'null' }},
                                                                {{ $inLng ?? 'null' }},
                                                                '{{ addslashes($inAddr ?? '') }}',
                                                                '{{ $outTimeFmt }}',
                                                                {{ $outLat ?? 'null' }},
                                                                {{ $outLng ?? 'null' }},
                                                                '{{ addslashes($outAddr ?? '') }}'
                                                            )">
                                                        <i class="bi bi-map-fill me-1"></i> View on Map
                                                    </button>
                                                </div>
                                            @elseif(empty($dtr->notes) && empty($dtr->proof_path))
                                                <span class="text-muted small">
                                                    <i class="bi bi-geo-alt text-secondary me-1"></i> No GPS coordinates
                                                </span>
                                            @endif

                                            @if(!empty($dtr->notes) || !empty($dtr->proof_path) || $dtr->is_wfh)
                                                <div class="p-2 mt-1 rounded border {{ $dtr->is_wfh ? '' : 'bg-warning-subtle' }} text-dark" style="max-width: 230px; font-size: 0.76rem; {{ $dtr->is_wfh ? 'background:#f5f3ff; border-color:#c4b5fd !important;' : '' }}">
                                                    @if($dtr->is_wfh)
                                                        <div class="fw-bold mb-1" style="color:#4c1d95;">
                                                            <i class="bi bi-house-laptop me-1"></i>Work From Home (WFH)
                                                        </div>
                                                    @else
                                                        <div class="fw-bold text-warning-emphasis mb-1">
                                                            <i class="bi bi-clock-history me-1"></i>Missed DTR Request
                                                        </div>
                                                    @endif
                                                    @if(!empty($dtr->notes))
                                                        <div class="mb-1" style="white-space: normal; line-height: 1.25;">
                                                            <strong>{{ $dtr->is_wfh ? 'Task / Notes:' : 'Reason:' }}</strong> {{ $dtr->notes }}
                                                        </div>
                                                    @endif
                                                    @if(!empty($dtr->proof_path))
                                                        <a href="{{ asset($dtr->proof_path) }}" target="_blank" rel="noopener noreferrer"
                                                           class="btn btn-sm btn-primary py-0 px-2 mt-1" style="font-size: 0.74rem;">
                                                            <i class="bi bi-image me-1"></i> View Proof
                                                        </a>
                                                    @elseif($dtr->is_wfh)
                                                        <div class="text-muted fst-italic" style="font-size: 0.72rem;">
                                                            Proof not uploaded yet (will be sent at end of shift).
                                                        </div>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        @php
                                            $hasPending = method_exists($dtr, 'hasPendingSlots')
                                                ? $dtr->hasPendingSlots()
                                                : (
                                                    $dtr->am_time_in_status === 'pending'
                                                    || $dtr->am_time_out_status === 'pending'
                                                    || $dtr->pm_time_in_status === 'pending'
                                                    || $dtr->pm_time_out_status === 'pending'
                                                    || ($dtr->status === 'pending' && is_null($dtr->am_time_in_status))
                                                );
                                            $hasRejected = in_array('rejected', [
                                                $dtr->am_time_in_status,
                                                $dtr->am_time_out_status,
                                                $dtr->pm_time_in_status,
                                                $dtr->pm_time_out_status,
                                                $dtr->status
                                            ]);
                                            $isReadyForAction = method_exists($dtr, 'isReadyForCoordinatorAction')
                                                ? $dtr->isReadyForCoordinatorAction()
                                                : $hasPending;
                                        @endphp
                                        @if($dtr->is_wfh && empty($dtr->proof_path) && $hasPending)
                                            <span class="badge" style="background:#f5f3ff; color:#5b21b6; border:1px solid #c4b5fd;">
                                                <i class="bi bi-house-laptop me-1"></i> WFH (In Progress)
                                            </span>
                                        @elseif($hasPending)
                                            <span class="badge bg-warning text-dark"><i class="bi bi-clock-history me-1"></i> Pending Verification</span>
                                        @elseif($dtr->status === 'verified' || (!$hasPending && !$hasRejected))
                                            <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i> Verified</span>
                                        @elseif($hasRejected)
                                            <span class="badge bg-danger"><i class="bi bi-x-circle-fill me-1"></i> Rejected</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if($isReadyForAction)
                                            <div class="d-inline-flex gap-1">
                                                <form method="POST" action="{{ route('coordinator.dtr.verify', $dtr) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success px-2 py-1" title="Accept & Verify">
                                                        <i class="bi bi-check-lg"></i> Accept
                                                    </button>
                                                </form>

                                                <button type="button" class="btn btn-sm btn-danger px-2 py-1" title="Reject" 
                                                        onclick="openRejectModal('{{ route('coordinator.dtr.reject', $dtr) }}', '{{ addslashes($student?->full_name ?? 'Student') }}')">
                                                    <i class="bi bi-x-lg"></i> Reject
                                                </button>
                                            </div>
                                        @elseif($dtr->is_wfh && empty($dtr->proof_path) && $hasPending)
                                            <span class="text-muted small fst-italic">Awaiting WFH Proof</span>
                                        @else
                                            <span class="text-muted small">Processed</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-top">
                    {{ $dtrs->links('pagination::bootstrap-5') }}
                </div>
            @else
                <div class="text-center text-muted py-5">
                    <i class="bi bi-check-circle text-success" style="font-size: 3rem;"></i>
                    <h6 class="mt-3 fw-bold">No DTR records pending or found</h6>
                    <p class="text-muted small mb-0">Assigned students' daily time records will appear here.</p>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal: Interactive GPS Map View -->
<div class="modal fade" id="dtrLocationModal" tabindex="-1" aria-labelledby="dtrLocationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <div>
                    <h5 class="modal-title fw-bold text-primary mb-0" id="dtrLocationModalLabel">
                        <i class="bi bi-geo-alt-fill text-danger me-1"></i> Attendance Geolocation Map
                    </h5>
                    <small class="text-muted" id="modalStudentSub"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <!-- Company Workplace Context Card -->
                <div class="alert alert-info py-2 px-3 mb-3 d-flex align-items-center gap-2">
                    <i class="bi bi-building fs-4"></i>
                    <div class="small">
                        <strong>Assigned Workplace:</strong> <span id="modalCompanyName"></span><br>
                        <span class="text-muted">Target Address:</span> <span id="modalCompanyAddress"></span>
                    </div>
                </div>

                <!-- Leaflet Interactive Map Container -->
                <div id="modalMapContainer" class="rounded border overflow-hidden" style="height: 360px; width: 100%;"></div>

                <!-- Locations Legend & Google Maps External Links -->
                <div class="row g-2 mt-2">
                    <div class="col-md-6" id="timeInCol">
                        <div class="p-2 border rounded bg-light">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-semibold small text-primary"><i class="bi bi-geo-alt-fill text-primary"></i> Clock In Location</span>
                                <span class="badge bg-primary-subtle text-primary" id="modalTimeInTime"></span>
                            </div>
                            <div class="small text-dark mt-1 text-truncate" id="modalTimeInAddress">--</div>
                            <div class="text-muted" style="font-size: 0.78rem; font-family: monospace;" id="modalTimeInCoords"></div>
                            <a href="#" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-link p-0 text-decoration-none mt-1" id="linkGoogleMapsIn">
                                <i class="bi bi-box-arrow-up-right me-1"></i> Open in Google Maps
                            </a>
                        </div>
                    </div>
                    <div class="col-md-6" id="timeOutCol">
                        <div class="p-2 border rounded bg-light">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-semibold small text-success"><i class="bi bi-geo-alt-fill text-success"></i> Clock Out Location</span>
                                <span class="badge bg-success-subtle text-success" id="modalTimeOutTime"></span>
                            </div>
                            <div class="small text-dark mt-1 text-truncate" id="modalTimeOutAddress">--</div>
                            <div class="text-muted" style="font-size: 0.78rem; font-family: monospace;" id="modalTimeOutCoords"></div>
                            <a href="#" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-link p-0 text-decoration-none mt-1" id="linkGoogleMapsOut">
                                <i class="bi bi-box-arrow-up-right me-1"></i> Open in Google Maps
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Rejection Reason -->
<div class="modal fade" id="rejectDtrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="rejectDtrForm" class="modal-content">
            @csrf
            <div class="modal-header bg-danger text-white py-2">
                <h6 class="modal-title fw-bold"><i class="bi bi-x-circle me-1"></i> Reject DTR Entry</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">You are rejecting attendance for <strong id="rejectStudentName"></strong>.</p>
                <div class="mb-3">
                    <label for="remarks" class="form-label fw-semibold small">Reason for Rejection <span class="text-danger">*</span></label>
                    <textarea class="form-control" name="remarks" id="remarks" rows="3" placeholder="e.g., Student was not at the assigned company location." required></textarea>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-x-circle me-1"></i> Confirm Rejection</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Office Location & Daily OJT Schedule Settings -->
<div class="modal fade" id="officeDtrSettingsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" action="{{ route('coordinator.dtr.settings.update') }}" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header" style="background:linear-gradient(135deg,#1e1b4b,#4338ca); color:#fff;">
                <div>
                    <h5 class="modal-title fw-bold mb-0">
                        <i class="bi bi-geo-alt-fill text-warning me-1"></i> Set Office Location &amp; Daily OJT Hours
                    </h5>
                    <small style="color:rgba(255,255,255,0.8);">Students can only log DTR within your set hours. Inside office radius = Auto-Accept; Outside = Auto-Reject.</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                {{-- 1. Daily OJT Schedule & Set Hours --}}
                <div class="p-3 rounded-3 mb-3" style="background:#f8fafc; border:1px solid #e2e8f0;">
                    <h6 class="fw-bold text-dark mb-2">
                        <i class="bi bi-clock-fill text-primary me-1"></i> 1. Daily OJT Schedule &amp; Automated Student Email Reminders
                    </h6>
                    <p class="text-muted small mb-3">
                        Set the daily schedule for your assigned trainees. Choose <strong>Full Day</strong> or <strong>Half Day (AM or PM Only)</strong>. Students automatically receive an email reminder at their scheduled Time In and 30 minutes before Time Out.
                    </p>
                    @php
                        $currentScheduleType = old('dtr_schedule_type', $coordUser->dtr_schedule_type ?: 'full_day');
                    @endphp
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label small fw-bold">Schedule Type <span class="text-danger">*</span></label>
                            <select name="dtr_schedule_type" id="dtrScheduleTypeSelect" class="form-select" onchange="toggleDtrScheduleType(true)">
                                <option value="full_day" {{ $currentScheduleType === 'full_day' ? 'selected' : '' }}>Full Day (AM &amp; PM)</option>
                                <option value="half_day_am" {{ $currentScheduleType === 'half_day_am' ? 'selected' : '' }}>Half Day (AM Only)</option>
                                <option value="half_day_pm" {{ $currentScheduleType === 'half_day_pm' ? 'selected' : '' }}>Half Day (PM Only)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Set OJT Hours Per Day <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" step="0.25" min="0.5" max="24" name="max_hours_per_day" id="maxHoursPerDayInput" class="form-control"
                                       value="{{ old('max_hours_per_day', $coordUser->max_hours_per_day ?? 8) }}" required>
                                <span class="input-group-text">hrs/day</span>
                            </div>
                            <small class="text-muted" style="font-size:0.71rem;">Max credited regular hours per day</small>
                        </div>
                        <div class="w-100 m-0"></div>

                        <div class="col-md-6" id="amTimeFields">
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label small fw-bold">AM Time In <span class="text-danger">*</span></label>
                                    <input type="time" name="dtr_start_time" id="dtrStartTime" class="form-control"
                                           value="{{ old('dtr_start_time', $coordUser->dtr_start_time ? substr($coordUser->dtr_start_time, 0, 5) : '08:00') }}" onchange="autoCalcMaxHours()">
                                    <small class="text-muted" style="font-size:0.71rem;">Reminder sent on time</small>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-bold">AM Time Out <span class="text-danger">*</span></label>
                                    <input type="time" name="dtr_am_out_time" id="dtrAmOutTime" class="form-control"
                                           value="{{ old('dtr_am_out_time', $coordUser->dtr_am_out_time ? substr($coordUser->dtr_am_out_time, 0, 5) : '12:00') }}" onchange="autoCalcMaxHours()">
                                    <small class="text-muted" style="font-size:0.71rem;">Reminder 30 mins before</small>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6" id="pmTimeFields">
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label small fw-bold">PM Time In <span class="text-danger">*</span></label>
                                    <input type="time" name="dtr_pm_in_time" id="dtrPmInTime" class="form-control"
                                           value="{{ old('dtr_pm_in_time', $coordUser->dtr_pm_in_time ? substr($coordUser->dtr_pm_in_time, 0, 5) : '13:00') }}" onchange="autoCalcMaxHours()">
                                    <small class="text-muted" style="font-size:0.71rem;">Reminder sent on time</small>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-bold">PM Time Out <span class="text-danger">*</span></label>
                                    <input type="time" name="dtr_end_time" id="dtrEndTime" class="form-control"
                                           value="{{ old('dtr_end_time', $coordUser->dtr_end_time ? substr($coordUser->dtr_end_time, 0, 5) : '17:00') }}" onchange="autoCalcMaxHours()">
                                    <small class="text-muted" style="font-size:0.71rem;">Reminder 30 mins before</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Office Location Geofence --}}
                <div class="p-3 rounded-3" style="background:#f8fafc; border:1px solid #e2e8f0;">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="bi bi-pin-map-fill text-danger me-1"></i> 2. Office Location (Geofence Auto-Verification)
                        </h6>
                        <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" onclick="useCoordinatorCurrentLocation()">
                            <i class="bi bi-crosshair me-1"></i> Use My Current GPS Location
                        </button>
                    </div>
                    <p class="text-muted small mb-2">
                        Click on the map or drag the pin to your exact office location. When a student clocks in/out inside the radius, the DTR is <strong>Auto-Accepted</strong>; if outside, it is <strong>Auto-Rejected</strong>.
                    </p>

                    {{-- Search Box + Radius --}}
                    <div class="row g-2 mb-2">
                        <div class="col-md-8">
                            <div class="input-group input-group-sm">
                                <input type="text" id="officeMapSearchInput" class="form-control" placeholder="Search city, street, or building (e.g. Calasiao, Pangasinan)...">
                                <button type="button" class="btn btn-secondary" onclick="searchOfficeLocationOnMap()">
                                    <i class="bi bi-search"></i> Search Map
                                </button>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text fw-semibold">Allowed Radius</span>
                                <select name="office_radius_meters" id="officeRadiusSelect" class="form-select" onchange="updateOfficeGeofenceCircle()">
                                    @foreach([50 => '50m (Strict)', 100 => '100m (Building)', 200 => '200m (Standard)', 300 => '300m (Compound)', 500 => '500m (Wide)', 1000 => '1000m (1 km)'] as $radVal => $radLabel)
                                        <option value="{{ $radVal }}" {{ (int) old('office_radius_meters', $coordUser->office_radius_meters ?? 200) === $radVal ? 'selected' : '' }}>
                                            {{ $radLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Interactive Map --}}
                    <div id="officeSettingsMapContainer" class="rounded border overflow-hidden mb-2" style="height: 280px; width: 100%;"></div>

                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold mb-1">Office Address / Landmark</label>
                            <input type="text" name="company_address" id="officeAddressInput" class="form-control form-control-sm"
                                   value="{{ old('company_address', $coordUser->company_address) }}"
                                   placeholder="Office address">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold mb-1">Latitude <span class="text-danger">*</span></label>
                            <input type="number" step="any" name="office_latitude" id="officeLatInput" class="form-control form-control-sm bg-white"
                                   value="{{ old('office_latitude', $coordUser->office_latitude) }}" required readonly>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold mb-1">Longitude <span class="text-danger">*</span></label>
                            <input type="number" step="any" name="office_longitude" id="officeLngInput" class="form-control form-control-sm bg-white"
                                   value="{{ old('office_longitude', $coordUser->office_longitude) }}" required readonly>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold">
                    <i class="bi bi-check-circle me-1"></i> Save Schedule &amp; Office Location
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
    function parseTimeToHours(val) {
        if (!val || !val.includes(':')) return null;
        const [h, m] = val.split(':').map(Number);
        return h + (m / 60);
    }

    function autoCalcMaxHours() {
        const type = document.getElementById('dtrScheduleTypeSelect')?.value || 'full_day';
        const amIn = parseTimeToHours(document.getElementById('dtrStartTime')?.value);
        const amOut = parseTimeToHours(document.getElementById('dtrAmOutTime')?.value);
        const pmIn = parseTimeToHours(document.getElementById('dtrPmInTime')?.value);
        const pmOut = parseTimeToHours(document.getElementById('dtrEndTime')?.value);

        let total = 0;
        if (type === 'full_day' || type === 'half_day_am') {
            if (amIn !== null && amOut !== null && amOut > amIn) {
                total += (amOut - amIn);
            }
        }
        if (type === 'full_day' || type === 'half_day_pm') {
            if (pmIn !== null && pmOut !== null && pmOut > pmIn) {
                total += (pmOut - pmIn);
            }
        }

        const maxInput = document.getElementById('maxHoursPerDayInput');
        if (maxInput && total > 0) {
            maxInput.value = (Math.round(total * 100) / 100).toFixed(2);
        }
    }

    function toggleDtrScheduleType(shouldRecalc = false) {
        const type = document.getElementById('dtrScheduleTypeSelect')?.value || 'full_day';
        const amBox = document.getElementById('amTimeFields');
        const pmBox = document.getElementById('pmTimeFields');
        const amIn = document.getElementById('dtrStartTime');
        const amOut = document.getElementById('dtrAmOutTime');
        const pmIn = document.getElementById('dtrPmInTime');
        const pmOut = document.getElementById('dtrEndTime');

        const showAm = (type === 'full_day' || type === 'half_day_am');
        const showPm = (type === 'full_day' || type === 'half_day_pm');

        if (amBox) amBox.style.display = showAm ? '' : 'none';
        if (pmBox) pmBox.style.display = showPm ? '' : 'none';

        if (amIn) { amIn.required = showAm; amIn.disabled = !showAm; }
        if (amOut) { amOut.required = showAm; amOut.disabled = !showAm; }
        if (pmIn) { pmIn.required = showPm; pmIn.disabled = !showPm; }
        if (pmOut) { pmOut.required = showPm; pmOut.disabled = !showPm; }

        if (shouldRecalc) {
            autoCalcMaxHours();
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        toggleDtrScheduleType(false);
    });

    let mapInstance = null;
    let mapMarkers = [];

    function viewLocationModal(studentName, recordDate, companyName, companyAddress, timeIn, inLat, inLng, inAddress, timeOut, outLat, outLng, outAddress) {
        document.getElementById('modalStudentSub').textContent = `${studentName} — ${recordDate}`;
        document.getElementById('modalCompanyName').textContent = companyName;
        document.getElementById('modalCompanyAddress').textContent = companyAddress;

        // Time in details
        const timeInCol = document.getElementById('timeInCol');
        if (inLat !== null && inLng !== null) {
            timeInCol.style.display = '';
            document.getElementById('modalTimeInTime').textContent = timeIn || 'Clock In';
            document.getElementById('modalTimeInAddress').textContent = inAddress || 'Address unavailable';
            document.getElementById('modalTimeInCoords').textContent = `Lat: ${inLat.toFixed(6)}, Lng: ${inLng.toFixed(6)}`;
            document.getElementById('linkGoogleMapsIn').href = `https://www.google.com/maps?q=${inLat},${inLng}`;
        } else {
            timeInCol.style.display = 'none';
        }

        // Time out details
        const timeOutCol = document.getElementById('timeOutCol');
        if (outLat !== null && outLng !== null) {
            timeOutCol.style.display = '';
            document.getElementById('modalTimeOutTime').textContent = timeOut || 'Clock Out';
            document.getElementById('modalTimeOutAddress').textContent = outAddress || 'Address unavailable';
            document.getElementById('modalTimeOutCoords').textContent = `Lat: ${outLat.toFixed(6)}, Lng: ${outLng.toFixed(6)}`;
            document.getElementById('linkGoogleMapsOut').href = `https://www.google.com/maps?q=${outLat},${outLng}`;
        } else {
            timeOutCol.style.display = 'none';
        }

        const modalEl = document.getElementById('dtrLocationModal');
        const modal = new bootstrap.Modal(modalEl);
        modal.show();

        // Initialize / Refresh map after modal is shown to avoid Leaflet gray tile dimension bugs
        modalEl.addEventListener('shown.bs.modal', function onModalShown() {
            modalEl.removeEventListener('shown.bs.modal', onModalShown);

            if (!mapInstance) {
                mapInstance = L.map('modalMapContainer').setView([15.9753, 120.5707], 13);
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19
                }).addTo(mapInstance);
            }

            // Clear previous markers
            mapMarkers.forEach(m => mapInstance.removeLayer(m));
            mapMarkers = [];

            const bounds = [];

            // Add Time In Marker (Blue)
            if (inLat !== null && inLng !== null) {
                const markerIn = L.marker([inLat, inLng]).addTo(mapInstance)
                    .bindPopup(`<b>Time In (${timeIn || ''}):</b><br>${inAddress || 'Coordinates: ' + inLat + ', ' + inLng}`)
                    .openPopup();
                mapMarkers.push(markerIn);
                bounds.push([inLat, inLng]);
            }

            // Add Time Out Marker (Green)
            if (outLat !== null && outLng !== null) {
                const markerOut = L.marker([outLat, outLng]).addTo(mapInstance)
                    .bindPopup(`<b>Time Out (${timeOut || ''}):</b><br>${outAddress || 'Coordinates: ' + outLat + ', ' + outLng}`);
                mapMarkers.push(markerOut);
                bounds.push([outLat, outLng]);
            }

            mapInstance.invalidateSize();

            if (bounds.length === 1) {
                mapInstance.setView(bounds[0], 16);
            } else if (bounds.length > 1) {
                mapInstance.fitBounds(bounds, { padding: [50, 50] });
            }
        });
    }

    function openRejectModal(actionUrl, studentName) {
        document.getElementById('rejectDtrForm').action = actionUrl;
        document.getElementById('rejectStudentName').textContent = studentName;
        document.getElementById('remarks').value = '';
        const modal = new bootstrap.Modal(document.getElementById('rejectDtrModal'));
        modal.show();
    }

    // =========================================================================
    // Office Location & Daily OJT Schedule Map Picker
    // =========================================================================
    let officeSettingsMap = null;
    let officeSettingsMarker = null;
    let officeSettingsCircle = null;

    function openOfficeDtrSettingsModal() {
        const modalEl = document.getElementById('officeDtrSettingsModal');
        const modal = new bootstrap.Modal(modalEl);
        modal.show();

        modalEl.addEventListener('shown.bs.modal', function onOfficeModalShown() {
            modalEl.removeEventListener('shown.bs.modal', onOfficeModalShown);

            const latInput = document.getElementById('officeLatInput');
            const lngInput = document.getElementById('officeLngInput');
            let initLat = parseFloat(latInput.value);
            let initLng = parseFloat(lngInput.value);
            const hasSavedCoords = !isNaN(initLat) && !isNaN(initLng);

            if (!hasSavedCoords) {
                // Default center: Calasiao / Dagupan Pangasinan area
                initLat = 16.0120;
                initLng = 120.3558;
            }

            if (!officeSettingsMap) {
                officeSettingsMap = L.map('officeSettingsMapContainer').setView([initLat, initLng], 16);
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19
                }).addTo(officeSettingsMap);

                officeSettingsMap.on('click', function(e) {
                    setOfficeMapPin(e.latlng.lat, e.latlng.lng, true);
                });
            } else {
                officeSettingsMap.setView([initLat, initLng], 16);
                officeSettingsMap.invalidateSize();
            }

            if (hasSavedCoords) {
                setOfficeMapPin(initLat, initLng, false);
            } else {
                setOfficeMapPin(initLat, initLng, true);
            }
        });
    }

    function setOfficeMapPin(lat, lng, resolveAddress = true) {
        const radius = parseInt(document.getElementById('officeRadiusSelect').value || '200', 10);

        document.getElementById('officeLatInput').value = Number(lat).toFixed(7);
        document.getElementById('officeLngInput').value = Number(lng).toFixed(7);

        if (!officeSettingsMarker) {
            officeSettingsMarker = L.marker([lat, lng], { draggable: true }).addTo(officeSettingsMap);
            officeSettingsMarker.on('dragend', function(e) {
                const pos = e.target.getLatLng();
                setOfficeMapPin(pos.lat, pos.lng, true);
            });
        } else {
            officeSettingsMarker.setLatLng([lat, lng]);
        }

        if (!officeSettingsCircle) {
            officeSettingsCircle = L.circle([lat, lng], {
                radius: radius,
                color: '#2563eb',
                fillColor: '#3b82f6',
                fillOpacity: 0.18
            }).addTo(officeSettingsMap);
        } else {
            officeSettingsCircle.setLatLng([lat, lng]);
            officeSettingsCircle.setRadius(radius);
        }

        if (resolveAddress) {
            fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}`)
                .then(res => res.json())
                .then(data => {
                    if (data && data.display_name) {
                        document.getElementById('officeAddressInput').value = data.display_name;
                    }
                })
                .catch(() => {});
        }
    }

    function updateOfficeGeofenceCircle() {
        const radius = parseInt(document.getElementById('officeRadiusSelect').value || '200', 10);
        if (officeSettingsCircle) {
            officeSettingsCircle.setRadius(radius);
        }
    }

    function useCoordinatorCurrentLocation() {
        if (!navigator.geolocation) {
            alert('Geolocation is not supported by your browser.');
            return;
        }
        navigator.geolocation.getCurrentPosition(
            function(pos) {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                if (officeSettingsMap) {
                    officeSettingsMap.setView([lat, lng], 17);
                }
                setOfficeMapPin(lat, lng, true);
            },
            function(err) {
                alert('Unable to retrieve your current GPS location. Please allow location access or click directly on the map.');
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    }

    function searchOfficeLocationOnMap() {
        const query = document.getElementById('officeMapSearchInput').value.trim();
        if (!query) return;

        fetch(`https://nominatim.openstreetmap.org/search?format=jsonv2&q=${encodeURIComponent(query)}&limit=1`)
            .then(res => res.json())
            .then(results => {
                if (results && results.length > 0) {
                    const lat = parseFloat(results[0].lat);
                    const lng = parseFloat(results[0].lon);
                    if (officeSettingsMap) {
                        officeSettingsMap.setView([lat, lng], 17);
                    }
                    setOfficeMapPin(lat, lng, false);
                    document.getElementById('officeAddressInput').value = results[0].display_name;
                } else {
                    alert('Location not found. Try a broader search or click directly on the map.');
                }
            })
            .catch(() => {
                alert('Unable to search address right now. Please click directly on the map.');
            });
    }
</script>
@endpush
