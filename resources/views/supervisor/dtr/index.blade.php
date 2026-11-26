@extends('layouts.app')

@section('title', 'DTR Verification - OJT System')
@section('page-title', 'DTR Verification')

@section('content')
<div class="container-fluid">
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 text-primary fw-semibold">
                <i class="bi bi-clock-history me-1"></i> Daily Time Records for Verification
            </h5>
            <span class="badge bg-light text-secondary border px-3 py-2">
                Pending: {{ $dtrs->total() }}
            </span>
        </div>
        <div class="card-body p-0">
            @if($dtrs && $dtrs->count())
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="min-width:900px;">
                        <thead class="table-light">
                            <tr>
                                <th>Trainee</th>
                                <th>Date</th>
                                <th>Pending Slot</th>
                                <th>Time & Location</th>
                                <th style="min-width:200px;">Hours / Status</th>
                                <th class="text-end" style="min-width:200px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($dtrs as $dtr)
                                @php
                                    // Determine which slot(s) are pending
                                    $pendingSlots = [];
                                    if ($dtr->am_time_in_status === 'pending')  $pendingSlots[] = 'am_in';
                                    if ($dtr->am_time_out_status === 'pending') $pendingSlots[] = 'am_out';
                                    if ($dtr->pm_time_in_status === 'pending')  $pendingSlots[] = 'pm_in';
                                    if ($dtr->pm_time_out_status === 'pending') $pendingSlots[] = 'pm_out';

                                    // Legacy: overall pending with no per-slot statuses
                                    $isLegacy = empty($pendingSlots) && $dtr->status === 'pending' && is_null($dtr->am_time_in_status);

                                    $slotLabels = [
                                        'am_in'  => 'AM Clock In',
                                        'am_out' => 'AM Clock Out',
                                        'pm_in'  => 'PM Clock In',
                                        'pm_out' => 'PM Clock Out',
                                    ];
                                    $slotColors = [
                                        'am_in'  => 'primary',
                                        'am_out' => 'success',
                                        'pm_in'  => 'warning',
                                        'pm_out' => 'info',
                                    ];

                                    // For location/time display — show the FIRST pending slot's data
                                    $firstPending = $pendingSlots[0] ?? null;
                                    $displayTime = null;
                                    $displayLat  = null;
                                    $displayLng  = null;
                                    $displayAddr = null;

                                    if ($firstPending === 'am_in') {
                                        $displayTime = $dtr->time_in;
                                        $displayLat  = $dtr->time_in_latitude;
                                        $displayLng  = $dtr->time_in_longitude;
                                        $displayAddr = $dtr->time_in_address;
                                    } elseif ($firstPending === 'am_out') {
                                        $displayTime = $dtr->time_out;
                                        $displayLat  = $dtr->time_out_latitude;
                                        $displayLng  = $dtr->time_out_longitude;
                                        $displayAddr = $dtr->time_out_address;
                                    } elseif ($firstPending === 'pm_in') {
                                        $displayTime = $dtr->pm_time_in;
                                        $displayLat  = $dtr->pm_time_in_latitude;
                                        $displayLng  = $dtr->pm_time_in_longitude;
                                        $displayAddr = $dtr->pm_time_in_address;
                                    } elseif ($firstPending === 'pm_out') {
                                        $displayTime = $dtr->pm_time_out;
                                        $displayLat  = $dtr->pm_time_out_latitude;
                                        $displayLng  = $dtr->pm_time_out_longitude;
                                        $displayAddr = $dtr->pm_time_out_address;
                                    } elseif ($isLegacy) {
                                        $displayTime = $dtr->time_in;
                                        $displayLat  = $dtr->time_in_latitude;
                                        $displayLng  = $dtr->time_in_longitude;
                                        $displayAddr = $dtr->time_in_address;
                                    }
                                @endphp
                                <tr>
                                    {{-- Trainee --}}
                                    <td>
                                        <div class="fw-bold text-dark">{{ $dtr->student?->full_name ?? ($dtr->student->fname . ' ' . $dtr->student->lname) }}</div>
                                        <small class="text-muted">{{ $dtr->student?->student_number }}</small>
                                    </td>

                                    {{-- Date --}}
                                    <td>
                                        <span class="fw-semibold">{{ $dtr->record_date ? $dtr->record_date->format('M d, Y') : '-' }}</span>
                                        <div class="text-muted small">{{ $dtr->record_date ? $dtr->record_date->format('l') : '' }}</div>
                                    </td>

                                    {{-- Pending Slot badge(s) --}}
                                    <td>
                                        @if($isLegacy)
                                            <span class="badge bg-warning text-dark">
                                                <i class="bi bi-clock-history me-1"></i> Legacy DTR
                                            </span>
                                        @elseif(!empty($pendingSlots))
                                            @foreach($pendingSlots as $ps)
                                                <span class="badge bg-{{ $slotColors[$ps] ?? 'secondary' }}{{ $slotColors[$ps] === 'warning' ? ' text-dark' : '' }} me-1">
                                                    {{ $slotLabels[$ps] }}
                                                </span>
                                            @endforeach
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>

                                    {{-- Time & Location for first pending slot --}}
                                    <td>
                                        @if($displayTime)
                                            <div class="fw-bold small">
                                                <i class="bi bi-clock me-1 text-primary"></i>
                                                {{ $displayTime->format('h:i A') }}
                                            </div>
                                        @endif
                                        @if($displayLat && $displayLng)
                                            <div class="small text-truncate" style="max-width:200px;" title="{{ $displayAddr }}">
                                                <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                                                {{ $displayAddr ?? 'GPS Logged' }}
                                            </div>
                                            <div>
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-info py-0 px-2 mt-1"
                                                        style="font-size:0.78rem;"
                                                        onclick="viewSupervisorLocationModal(
                                                            '{{ addslashes($dtr->student?->full_name ?? 'Trainee') }}',
                                                            '{{ $dtr->record_date?->format('M d, Y') }}',
                                                            '{{ $displayTime?->format('h:i A') }}',
                                                            {{ $displayLat ?? 'null' }},
                                                            {{ $displayLng ?? 'null' }},
                                                            '{{ addslashes($displayAddr ?? '') }}'
                                                        )">
                                                    <i class="bi bi-map-fill me-1"></i> View on Map
                                                </button>
                                            </div>
                                        @elseif($displayTime)
                                            <div class="text-muted small"><i class="bi bi-geo-alt text-secondary me-1"></i> No GPS recorded</div>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>

                                    {{-- Hours / Overall status --}}
                                    <td>
                                        <div class="mb-1">
                                            <span class="fw-bold">{{ number_format($dtr->hours_worked ?? 0, 2) }}</span>
                                            <small class="text-muted">hrs</small>
                                        </div>
                                        @php
                                            $supHasPending = $dtr->hasPendingSlots();
                                            $supHasRejected = in_array('rejected', [
                                                $dtr->am_time_in_status,
                                                $dtr->am_time_out_status,
                                                $dtr->pm_time_in_status,
                                                $dtr->pm_time_out_status,
                                                $dtr->status
                                            ]);
                                        @endphp
                                        @if($dtr->status === 'verified' || (!$supHasPending && !$supHasRejected))
                                            <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i>Verified</span>
                                        @elseif($supHasRejected)
                                            <span class="badge bg-danger"><i class="bi bi-x-circle-fill me-1"></i>Rejected</span>
                                        @else
                                            <span class="badge bg-warning text-dark"><i class="bi bi-clock-history me-1"></i>Pending</span>
                                        @endif
                                    </td>

                                    {{-- Actions --}}
                                    <td class="text-end">
                                        @if($isLegacy)
                                            {{-- Legacy record: approve/reject whole --}}
                                            <div class="d-inline-flex gap-1">
                                                <form action="{{ route('supervisor.dtr.verify', $dtr->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success px-2 py-1" title="Verify">
                                                        <i class="bi bi-check-lg"></i> Verify
                                                    </button>
                                                </form>
                                                <form action="{{ route('supervisor.dtr.reject', $dtr->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-danger px-2 py-1" title="Reject"
                                                            onclick="return confirm('Reject this attendance record?')">
                                                        <i class="bi bi-x-lg"></i> Reject
                                                    </button>
                                                </form>
                                            </div>
                                        @elseif(!empty($pendingSlots))
                                            {{-- Slot-by-slot approve/reject for each pending slot --}}
                                            @foreach($pendingSlots as $ps)
                                                <div class="d-flex justify-content-end gap-1 mb-1">
                                                    <span class="badge bg-light text-dark border me-1 align-self-center" style="font-size:0.72rem;">
                                                        {{ $slotLabels[$ps] }}
                                                    </span>
                                                    <form action="{{ route('supervisor.dtr.verify', $dtr->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="slot" value="{{ $ps }}">
                                                        <button type="submit" class="btn btn-sm btn-success py-0 px-2" title="Approve {{ $slotLabels[$ps] }}">
                                                            <i class="bi bi-check-lg"></i>
                                                        </button>
                                                    </form>
                                                    <form action="{{ route('supervisor.dtr.reject', $dtr->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="slot" value="{{ $ps }}">
                                                        <button type="submit" class="btn btn-sm btn-danger py-0 px-2" title="Reject {{ $slotLabels[$ps] }}"
                                                                onclick="return confirm('Reject {{ $slotLabels[$ps] }} for this trainee?')">
                                                            <i class="bi bi-x-lg"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            @endforeach
                                            <a href="{{ route('supervisor.dtr.show', $dtr->id) }}" class="btn btn-sm btn-outline-primary mt-1">
                                                <i class="bi bi-eye me-1"></i> Detail
                                            </a>
                                        @else
                                            <a href="{{ route('supervisor.dtr.show', $dtr->id) }}" class="btn btn-sm btn-outline-primary">View</a>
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
                    <i class="bi bi-check-circle text-success" style="font-size:3rem;"></i>
                    <h6 class="mt-3 fw-bold">No pending DTR entries</h6>
                    <small class="text-muted">All daily time records for your trainees have been reviewed.</small>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Modal: GPS Map View --}}
<div class="modal fade" id="supervisorLocationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <div>
                    <h5 class="modal-title fw-bold text-primary mb-0">
                        <i class="bi bi-geo-alt-fill text-danger me-1"></i> Trainee Geolocation Verification
                    </h5>
                    <small class="text-muted" id="modalSupervisorSub"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div id="supervisorMapContainer" class="rounded border overflow-hidden" style="height:360px;width:100%;"></div>
                <div class="row g-2 mt-2">
                    <div class="col-md-12" id="supTimeInCol">
                        <div class="p-2 border rounded bg-light">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-semibold small text-primary">
                                    <i class="bi bi-geo-alt-fill text-primary"></i> Location
                                </span>
                                <span class="badge bg-primary-subtle text-primary" id="supModalTimeInTime"></span>
                            </div>
                            <div class="small text-dark mt-1 text-truncate" id="supModalTimeInAddress">--</div>
                            <div class="text-muted" style="font-size:0.78rem;font-family:monospace;" id="supModalTimeInCoords"></div>
                            <a href="#" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-link p-0 text-decoration-none mt-1" id="supLinkGoogleMapsIn">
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
@endsection

@push('scripts')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
    let supMapInstance = null;
    let supMapMarkers = [];

    function viewSupervisorLocationModal(studentName, recordDate, timeLabel, lat, lng, address) {
        document.getElementById('modalSupervisorSub').textContent = studentName + ' — ' + recordDate;

        const timeInCol = document.getElementById('supTimeInCol');
        if (lat !== null && lng !== null) {
            timeInCol.style.display = '';
            document.getElementById('supModalTimeInTime').textContent = timeLabel || 'Clock Action';
            document.getElementById('supModalTimeInAddress').textContent = address || 'Address unavailable';
            document.getElementById('supModalTimeInCoords').textContent = 'Lat: ' + lat.toFixed(6) + ', Lng: ' + lng.toFixed(6);
            document.getElementById('supLinkGoogleMapsIn').href = 'https://www.google.com/maps?q=' + lat + ',' + lng;
        } else {
            timeInCol.style.display = 'none';
        }

        const modalEl = document.getElementById('supervisorLocationModal');
        const modal = new bootstrap.Modal(modalEl);
        modal.show();

        modalEl.addEventListener('shown.bs.modal', function onModalShown() {
            modalEl.removeEventListener('shown.bs.modal', onModalShown);

            if (!supMapInstance) {
                supMapInstance = L.map('supervisorMapContainer').setView([15.9753, 120.5707], 13);
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(supMapInstance);
            }

            supMapMarkers.forEach(m => supMapInstance.removeLayer(m));
            supMapMarkers = [];

            if (lat !== null && lng !== null) {
                const m = L.marker([lat, lng]).addTo(supMapInstance)
                    .bindPopup('<b>' + timeLabel + '</b><br>' + (address || 'Coordinates: ' + lat + ', ' + lng))
                    .openPopup();
                supMapMarkers.push(m);
                supMapInstance.setView([lat, lng], 16);
            }

            supMapInstance.invalidateSize();
        });
    }
</script>
@endpush
