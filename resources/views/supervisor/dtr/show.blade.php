@extends('layouts.app')

@section('title', 'Trainee DTR Record - OJT System')
@section('page-title', 'DTR Record Details')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <div>
                        <h5 class="mb-0 text-primary fw-semibold">
                            <i class="bi bi-clock-history me-1"></i>
                            {{ $dtr->student?->full_name ?? ($dtr->student->fname . ' ' . $dtr->student->lname) }}
                        </h5>
                        <small class="text-muted">{{ $dtr->record_date?->format('l, F d, Y') }}</small>
                    </div>
                    <a href="{{ route('supervisor.dtr.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left"></i> Back to List
                    </a>
                </div>
                <div class="card-body p-4">
                    <!-- Time In Info -->
                    <div class="mb-4 pb-4 border-bottom">
                        <div class="d-flex align-items-start gap-3">
                            <div style="width: 50px; height: 50px; background: #e8f0ff; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i class="bi bi-box-arrow-in-right text-primary fs-4"></i>
                            </div>
                            <div class="flex-grow-1">
                                <span class="text-muted small fw-semibold text-uppercase">Time In</span>
                                <div class="fs-3 fw-bold text-dark mb-1">
                                    {{ $dtr->time_in ? $dtr->time_in->format('h:i A') : '-' }}
                                </div>
                                @if($dtr->hasTimeInLocation())
                                    <div class="p-2 rounded bg-light border small">
                                        <div class="d-flex align-items-start gap-2">
                                            <i class="bi bi-geo-alt-fill text-danger mt-1"></i>
                                            <div>
                                                <div class="fw-semibold text-dark">{{ $dtr->time_in_address ?? 'GPS Location Logged' }}</div>
                                                <div class="text-muted" style="font-family: monospace; font-size: 0.8rem;">
                                                    Lat: {{ number_format($dtr->time_in_latitude, 6) }}, Lng: {{ number_format($dtr->time_in_longitude, 6) }}
                                                </div>
                                                <a href="{{ $dtr->time_in_map_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-link p-0 text-decoration-none mt-1">
                                                    <i class="bi bi-box-arrow-up-right me-1"></i> Open in Google Maps
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="text-muted small"><i class="bi bi-geo-alt"></i> No GPS location recorded for clock in</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Time Out Info -->
                    <div class="mb-4 pb-4 border-bottom">
                        <div class="d-flex align-items-start gap-3">
                            <div style="width: 50px; height: 50px; background: #f0fdf4; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i class="bi bi-box-arrow-right text-success fs-4"></i>
                            </div>
                            <div class="flex-grow-1">
                                <span class="text-muted small fw-semibold text-uppercase">Time Out</span>
                                <div class="fs-3 fw-bold text-dark mb-1">
                                    {{ $dtr->time_out ? $dtr->time_out->format('h:i A') : 'Pending Clock Out' }}
                                </div>
                                @if($dtr->hasTimeOutLocation())
                                    <div class="p-2 rounded bg-light border small">
                                        <div class="d-flex align-items-start gap-2">
                                            <i class="bi bi-geo-alt-fill text-success mt-1"></i>
                                            <div>
                                                <div class="fw-semibold text-dark">{{ $dtr->time_out_address ?? 'GPS Location Logged' }}</div>
                                                <div class="text-muted" style="font-family: monospace; font-size: 0.8rem;">
                                                    Lat: {{ number_format($dtr->time_out_latitude, 6) }}, Lng: {{ number_format($dtr->time_out_longitude, 6) }}
                                                </div>
                                                <a href="{{ $dtr->time_out_map_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-link p-0 text-decoration-none mt-1">
                                                    <i class="bi bi-box-arrow-up-right me-1"></i> Open in Google Maps
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="text-muted small"><i class="bi bi-geo-alt"></i> No GPS location recorded for clock out</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Summary Hours & Status -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded text-center border">
                                <div class="text-muted small mb-1">Rendered Hours</div>
                                <div class="fs-2 fw-bold text-primary">
                                    {{ number_format($dtr->hours_worked ?? 0, 1) }} <small class="fs-6">hrs</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded text-center border">
                                <div class="text-muted small mb-1">Status</div>
                                <div class="mt-1">
                                    @if($dtr->status === 'verified')
                                        <span class="badge bg-success px-3 py-2 fs-6">Verified</span>
                                    @elseif($dtr->status === 'rejected')
                                        <span class="badge bg-danger px-3 py-2 fs-6">Rejected</span>
                                    @else
                                        <span class="badge bg-warning text-dark px-3 py-2 fs-6">Pending Review</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($dtr->hasTimeInLocation() || $dtr->hasTimeOutLocation())
                        <div class="mb-4">
                            <h6 class="fw-bold mb-2"><i class="bi bi-map me-1"></i> Attendance Geolocation Map</h6>
                            <div id="supervisorDetailMap" class="rounded border overflow-hidden" style="height: 240px; width: 100%;"></div>
                        </div>
                    @endif

                    @if($dtr->status === 'pending')
                        <div class="d-flex gap-2">
                            <form action="{{ route('supervisor.dtr.verify', $dtr->id) }}" method="POST" class="flex-grow-1">
                                @csrf
                                <button type="submit" class="btn btn-success w-100 py-2">
                                    <i class="bi bi-check-lg me-1"></i> Verify Attendance
                                </button>
                            </form>
                            <form action="{{ route('supervisor.dtr.reject', $dtr->id) }}" method="POST" class="flex-grow-1">
                                @csrf
                                <button type="submit" class="btn btn-danger w-100 py-2" onclick="return confirm('Reject this entry?')">
                                    <i class="bi bi-x-lg me-1"></i> Reject Entry
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
    @if($dtr->hasTimeInLocation() || $dtr->hasTimeOutLocation())
        document.addEventListener('DOMContentLoaded', function() {
            const mapEl = document.getElementById('supervisorDetailMap');
            if (!mapEl) return;

            const latIn = {{ $dtr->time_in_latitude ?? 'null' }};
            const lngIn = {{ $dtr->time_in_longitude ?? 'null' }};
            const latOut = {{ $dtr->time_out_latitude ?? 'null' }};
            const lngOut = {{ $dtr->time_out_longitude ?? 'null' }};

            const centerLat = latIn || latOut;
            const centerLng = lngIn || lngOut;

            const map = L.map('supervisorDetailMap').setView([centerLat, centerLng], 15);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19
            }).addTo(map);

            const bounds = [];

            if (latIn !== null && lngIn !== null) {
                const markerIn = L.marker([latIn, lngIn]).addTo(map)
                    .bindPopup('<b>Time In:</b> {{ $dtr->time_in ? $dtr->time_in->format("h:i A") : "" }}<br>{{ addslashes($dtr->time_in_address ?? "Clock In") }}');
                bounds.push([latIn, lngIn]);
            }

            if (latOut !== null && lngOut !== null) {
                const markerOut = L.marker([latOut, lngOut]).addTo(map)
                    .bindPopup('<b>Time Out:</b> {{ $dtr->time_out ? $dtr->time_out->format("h:i A") : "" }}<br>{{ addslashes($dtr->time_out_address ?? "Clock Out") }}');
                bounds.push([latOut, lngOut]);
            }

            if (bounds.length > 1) {
                map.fitBounds(bounds, { padding: [40, 40] });
            }
        });
    @endif
</script>
@endpush
