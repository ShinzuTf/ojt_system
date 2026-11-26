@extends('layouts.app')

@php
    $isPmSession = isset($isPmSession) ? (bool)$isPmSession : (date('H:i') >= '13:00');
@endphp

@section('title', ($isPmSession ? 'PM Clock In' : 'AM Clock In') . ' - OJT System')
@section('page-title', $isPmSession ? 'PM Clock In' : 'AM Clock In')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card shadow-sm border-0" style="border-radius:12px;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <h5 class="mb-0 text-primary fw-semibold" id="clockInCardTitle">
                        @if($isPmSession)
                            <i class="bi bi-sun me-1 text-warning"></i> PM Clock In (Slot 3 of 4 — Afternoon Session)
                        @else
                            <i class="bi bi-clock-history me-1"></i> AM Clock In (Slot 1 of 4)
                        @endif
                    </h5>
                    <a href="{{ route('student.dtr.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-list-ul"></i> View DTR
                    </a>
                </div>
                <div class="card-body p-4">

                    {{-- Company OJT Schedule & Geofence Notice --}}
                    @if(isset($coordinator) && $coordinator && $coordinator->hasDtrScheduleSet())
                        <div class="alert alert-primary d-flex align-items-start gap-2 mb-3" style="border-radius:8px;">
                            <i class="bi bi-clock-fill fs-5 text-primary flex-shrink-0 mt-1"></i>
                            <div class="small">
                                <strong>Company OJT Schedule ({{ $coordinator->company_name ?? $coordinator->full_name }}):</strong>
                                Allowed DTR hours are
                                <strong>{{ \Carbon\Carbon::parse($coordinator->dtr_start_time)->format('h:i A') }} – {{ \Carbon\Carbon::parse($coordinator->dtr_end_time)->format('h:i A') }}</strong>
                                (Set Hours/Day: <strong>{{ number_format((float)($coordinator->max_hours_per_day ?: 8), 1) }} hrs</strong>).
                                <br>
                                <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                                <strong>Auto-Verification Active:</strong> If your GPS is within <strong>{{ $coordinator->office_radius_meters ?? 200 }}m</strong> of the office location ({{ $coordinator->company_address ?? 'Company Office' }}), your DTR is <strong>Auto-Accepted</strong>. Outside this radius, it will be <strong>Auto-Rejected</strong>.
                            </div>
                        </div>
                    @elseif(isset($coordinator) && $coordinator)
                        <div class="alert alert-warning d-flex align-items-start gap-2 mb-3" style="border-radius:8px;">
                            <i class="bi bi-exclamation-triangle-fill fs-5 text-warning flex-shrink-0 mt-1"></i>
                            <div class="small">
                                <strong>Notice ({{ $coordinator->company_name ?? $coordinator->full_name }}):</strong>
                                Your Company Coordinator has not yet configured the company's <strong>Daily OJT Schedule</strong> and/or <strong>Office GPS Location</strong>. Please inform your Company Coordinator so you can clock in.
                            </div>
                        </div>
                    @endif

                    {{-- Notice --}}
                    @if($isPmSession)
                        <div class="alert alert-warning d-flex align-items-center gap-2 mb-4" style="border-radius:8px;">
                            <i class="bi bi-sun-fill fs-5 text-warning flex-shrink-0"></i>
                            <div class="small">
                                <strong>Afternoon Session (1:00 PM Onwards):</strong> Since it is already 1:00 PM or later, your clock-in will automatically be recorded under <strong>PM Time In (Slot 3)</strong> even without an AM Time In or AM Time Out.
                            </div>
                        </div>
                    @else
                        <div class="alert alert-info d-flex align-items-center gap-2 mb-4" style="border-radius:8px;">
                            <i class="bi bi-info-circle-fill fs-5 text-primary flex-shrink-0"></i>
                            <div class="small">
                                <strong>4-Slot Daily Attendance:</strong> Each workday has 4 clock actions —
                                <strong>AM In → AM Out → PM In → PM Out</strong>. Your GPS location is automatically verified against your company's set office location.
                            </div>
                        </div>
                    @endif

                    <form action="{{ route('student.dtr.store') }}" method="POST" id="clockInForm" onsubmit="return validateClockIn(event)">
                        @csrf
                        <input type="hidden" name="slot" id="slotField" value="{{ $isPmSession ? 'pm_in' : 'am_in' }}">

                        {{-- Hidden GPS Fields --}}
                        <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude') }}">
                        <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude') }}">
                        <input type="hidden" name="address" id="address" value="{{ old('address') }}">

                        {{-- Work Mode Selector: On-Site vs Work From Home (WFH) --}}
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-uppercase text-muted mb-2">Work Setup / Mode</label>
                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <label id="cardWorkOnsite" for="workModeOnsite" class="d-flex align-items-start gap-2 p-3 rounded-3 border w-100" style="cursor:pointer; background:#f5f3ff; border-color:#7c3aed !important;">
                                        <input type="radio" name="work_mode" id="workModeOnsite" value="onsite" class="form-check-input mt-1"
                                               {{ old('work_mode', 'onsite') === 'onsite' ? 'checked' : '' }}
                                               onchange="toggleWorkModeNotice('onsite')">
                                        <div>
                                            <div class="fw-bold text-dark small"><i class="bi bi-building me-1 text-primary"></i>On-Site (Office)</div>
                                            <div class="text-muted" style="font-size:0.75rem;">Auto-verified via office GPS radius</div>
                                        </div>
                                    </label>
                                </div>
                                <div class="col-sm-6">
                                    <label id="cardWorkWfh" for="workModeWfh" class="d-flex align-items-start gap-2 p-3 rounded-3 border w-100" style="cursor:pointer; background:#fff;">
                                        <input type="radio" name="work_mode" id="workModeWfh" value="wfh" class="form-check-input mt-1"
                                               {{ old('work_mode') === 'wfh' ? 'checked' : '' }}
                                               onchange="toggleWorkModeNotice('wfh')">
                                        <div>
                                            <div class="fw-bold small" style="color:#5b21b6;"><i class="bi bi-house-laptop me-1"></i>Work From Home (WFH)</div>
                                            <div class="text-muted" style="font-size:0.75rem;">Upload 1 proof at end of shift for approval</div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                            <div id="wfhModeNotice" class="alert py-2 px-3 small mt-2 mb-0 {{ old('work_mode') === 'wfh' ? '' : 'd-none' }}" style="background:#f5f3ff; border:1px solid #c4b5fd; color:#4c1d95;">
                                <i class="bi bi-info-circle-fill me-1"></i>
                                <strong>Work From Home (WFH) Mode:</strong> You will not be auto-rejected for being away from the office, and no proof is needed on AM In, AM Out, or PM In. Simply upload <strong>1 Proof / Accomplishment</strong> at the end of your shift (<strong>PM Time Out</strong>, or <strong>Half-Day AM Time Out</strong>) for your Company Coordinator's approval.
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label for="date" class="form-label fw-bold">Date</label>
                                <input type="date" class="form-control @error('date') is-invalid @enderror"
                                       id="date" name="date"
                                       value="{{ old('date', date('Y-m-d')) }}" required>
                                @error('date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="time_in" class="form-label fw-bold" id="timeInLabel">{{ $isPmSession ? 'PM Time In (After Lunch)' : 'AM Time In' }}</label>
                                <input type="time" class="form-control @error('time_in') is-invalid @enderror"
                                       id="time_in" name="time_in"
                                       value="{{ old('time_in', date('H:i')) }}" required>
                                @error('time_in')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        {{-- GPS Location Verification Card --}}
                        <div class="card border rounded-3 mb-4 bg-light" id="gpsCard">
                            <div class="card-header bg-transparent py-2 d-flex justify-content-between align-items-center border-bottom">
                                <span class="fw-semibold small text-dark">
                                    <i class="bi bi-geo-alt-fill text-danger me-1"></i> Workplace GPS Verification
                                </span>
                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" id="btnRefreshLocation" onclick="fetchLocation()">
                                    <i class="bi bi-arrow-clockwise"></i> Refresh GPS
                                </button>
                            </div>
                            <div class="card-body py-3">
                                {{-- Loading State --}}
                                <div id="locationLoading" class="text-center py-3">
                                    <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                                    <div class="fw-semibold text-dark small">Acquiring your GPS location...</div>
                                    <div class="small text-muted mt-1">Please tap <strong>"Allow"</strong> when prompted for location access.</div>
                                </div>

                                {{-- Success State --}}
                                <div id="locationSuccess" class="d-none">
                                    <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                        <span class="badge bg-success text-white px-2 py-1">
                                            <i class="bi bi-check-circle-fill me-1"></i> GPS Location Verified
                                        </span>
                                        <span class="badge bg-light text-secondary border px-2 py-1" id="accuracyBadge">
                                            ±0m accuracy
                                        </span>
                                    </div>
                                    <div class="fw-semibold text-dark small mb-1" id="locationAddress">
                                        Resolving workplace address...
                                    </div>
                                    <div class="text-muted small" style="font-family: monospace;" id="locationCoords">
                                        Lat: --, Lng: --
                                    </div>
                                    <div id="miniMapContainer" class="mt-3 rounded border overflow-hidden" style="height: 170px; width: 100%;"></div>
                                </div>

                                {{-- Error / Denied State --}}
                                <div id="locationError" class="d-none py-2">
                                    <div class="p-3 bg-danger-subtle border border-danger-subtle rounded-3 text-danger mb-2">
                                        <div class="d-flex align-items-start gap-2">
                                            <i class="bi bi-exclamation-triangle-fill fs-5 mt-1 flex-shrink-0"></i>
                                            <div class="w-100">
                                                <strong class="d-block mb-1">GPS Location Is Required</strong>
                                                <span id="errorMessage">Unable to detect location. You cannot clock in until your location is turned on and allowed.</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div id="unblockGuide" class="d-none p-3 bg-warning-subtle border border-warning rounded-3 text-dark small mb-3">
                                        <h6 class="fw-bold text-dark mb-2"><i class="bi bi-hand-index-thumb-fill me-1 text-primary"></i> How to Allow Location in Chrome / Mobile:</h6>
                                        <ol class="ps-3 mb-2">
                                            <li class="mb-1">Look at the top left of your browser screen (next to <code>ccsojt.com</code> in the address bar).</li>
                                            <li class="mb-1">Tap the <strong>settings/tune icon 🎛️</strong> or <strong>lock icon 🔒</strong>.</li>
                                            <li class="mb-1">Tap <strong>Permissions</strong> (or <strong>Site Settings</strong>).</li>
                                            <li class="mb-1">Select <strong>Location</strong> and set it to <strong>ALLOW</strong>.</li>
                                            <li class="mb-1">Then tap <strong>"Try Again"</strong> below.</li>
                                        </ol>
                                    </div>

                                    <div class="text-center mt-3">
                                        <button type="button" class="btn btn-danger btn-sm px-4 fw-semibold" onclick="fetchLocation(true)">
                                            <i class="bi bi-geo-fill me-1"></i> Try Again / Refresh Location
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent py-2 text-muted small border-top">
                                <i class="bi bi-shield-check text-success"></i> Coordinates are stamped on your attendance record for supervisor verification.
                            </div>
                        </div>

                        {{-- Form Actions --}}
                        <div class="d-flex justify-content-between align-items-center pt-2">
                            <a href="{{ route('student.dtr.index') }}" class="btn btn-outline-secondary">
                                Cancel
                            </a>
                            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" id="btnClockIn" disabled>
                                <i class="bi bi-geo-alt me-1"></i> Waiting for Location...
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
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
    let miniMap = null;
    let marker = null;
    let hasLocation = false;

    // Enforce HTTPS check on mobile web (Geolocation is disabled on HTTP)
    if (window.location.protocol === 'http:' && window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
        window.location.href = window.location.href.replace('http:', 'https:');
    }

    function isCurrentPmSession() {
        const timeEl = document.getElementById('time_in');
        const val = timeEl ? timeEl.value : '';
        if (val && val >= '13:00') return true;
        return {{ $isPmSession ? 'true' : 'false' }};
    }

    function isWfhSelected() {
        const wfhRadio = document.getElementById('workModeWfh');
        return !!(wfhRadio && wfhRadio.checked);
    }

    function updateSessionUiLabels() {
        const isPm = isCurrentPmSession();
        const isWfh = isWfhSelected();
        const titleEl = document.getElementById('clockInCardTitle');
        const labelEl = document.getElementById('timeInLabel');
        const slotEl = document.getElementById('slotField');
        const btn = document.getElementById('btnClockIn');

        if (titleEl) {
            titleEl.innerHTML = isPm
                ? '<i class="bi bi-sun me-1 text-warning"></i> PM Clock In (Slot 3 of 4 — Afternoon Session)'
                : '<i class="bi bi-clock-history me-1"></i> AM Clock In (Slot 1 of 4)';
        }
        if (labelEl) {
            labelEl.textContent = isPm ? 'PM Time In (After Lunch)' : 'AM Time In';
        }
        if (slotEl) {
            slotEl.value = isPm ? 'pm_in' : 'am_in';
        }
        if (btn && isWfh) {
            btn.disabled = false;
            btn.className = 'btn btn-primary px-4 py-2 fw-semibold';
            btn.innerHTML = '<i class="bi bi-house-laptop me-1"></i> ' + (isPm ? 'Confirm PM Clock In (WFH)' : 'Confirm AM Clock In (WFH)');
        } else if (btn && hasLocation) {
            btn.disabled = false;
            btn.className = 'btn btn-success px-4 py-2 fw-semibold';
            btn.innerHTML = '<i class="bi bi-check-circle me-1"></i> ' + (isPm ? 'Confirm PM Clock In' : 'Confirm AM Clock In');
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const timeEl = document.getElementById('time_in');
        if (timeEl) {
            timeEl.addEventListener('change', updateSessionUiLabels);
            timeEl.addEventListener('input', updateSessionUiLabels);
        }
        updateSessionUiLabels();
        toggleWorkModeNotice(isWfhSelected() ? 'wfh' : 'onsite');
    });

    function toggleWorkModeNotice(mode) {
        const cardOnsite = document.getElementById('cardWorkOnsite');
        const cardWfh = document.getElementById('cardWorkWfh');
        const notice = document.getElementById('wfhModeNotice');
        const gpsCard = document.getElementById('gpsCard');

        if (cardOnsite && cardWfh) {
            if (mode === 'wfh') {
                cardWfh.style.background = '#f5f3ff';
                cardWfh.style.borderColor = '#7c3aed';
                cardOnsite.style.background = '#fff';
                cardOnsite.style.borderColor = '#dee2e6';
            } else {
                cardOnsite.style.background = '#f5f3ff';
                cardOnsite.style.borderColor = '#7c3aed';
                cardWfh.style.background = '#fff';
                cardWfh.style.borderColor = '#dee2e6';
            }
        }
        if (notice) {
            notice.classList.toggle('d-none', mode !== 'wfh');
        }
        if (gpsCard) {
            gpsCard.classList.toggle('d-none', mode === 'wfh');
        }

        if (mode === 'wfh') {
            document.getElementById('latitude').value = '';
            document.getElementById('longitude').value = '';
            document.getElementById('address').value = 'Work From Home (WFH)';
            updateSessionUiLabels();
        } else {
            if (!hasLocation) {
                showState('loading');
                fetchLocation();
            } else {
                updateSessionUiLabels();
            }
        }
    }

    function showState(state) {
        if (isWfhSelected()) return;
        document.getElementById('locationLoading').classList.toggle('d-none', state !== 'loading');
        document.getElementById('locationSuccess').classList.toggle('d-none', state !== 'success');
        document.getElementById('locationError').classList.toggle('d-none', state !== 'error');

        const btn = document.getElementById('btnClockIn');
        if (state === 'success') {
            hasLocation = true;
            btn.disabled = false;
            btn.className = 'btn btn-success px-4 py-2 fw-semibold';
            btn.innerHTML = '<i class="bi bi-check-circle me-1"></i> ' + (isCurrentPmSession() ? 'Confirm PM Clock In' : 'Confirm AM Clock In');
        } else if (state === 'loading') {
            if (!hasLocation) {
                btn.disabled = true;
                btn.className = 'btn btn-secondary px-4 py-2 fw-semibold opacity-75';
                btn.innerHTML = '<i class="bi bi-geo-alt me-1"></i> Acquiring Location...';
            }
        } else {
            if (!hasLocation) {
                btn.disabled = true;
                btn.className = 'btn btn-secondary px-4 py-2 fw-semibold opacity-75';
                btn.innerHTML = '<i class="bi bi-geo-alt me-1"></i> Location Required to Clock In';
            }
        }
    }

    function initMiniMap(lat, lng) {
        const container = document.getElementById('miniMapContainer');
        if (!container) return;

        if (!miniMap) {
            miniMap = L.map('miniMapContainer', {
                zoomControl: false,
                attributionControl: false
            }).setView([lat, lng], 16);

            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19
            }).addTo(miniMap);

            marker = L.marker([lat, lng]).addTo(miniMap);
        } else {
            miniMap.setView([lat, lng], 16);
            marker.setLatLng([lat, lng]);
            miniMap.invalidateSize();
        }
    }

    function applyLocation(lat, lng, accuracy, address = null) {
        document.getElementById('latitude').value = lat;
        document.getElementById('longitude').value = lng;
        document.getElementById('accuracyBadge').textContent = '±' + accuracy + 'm accuracy';
        document.getElementById('locationCoords').textContent = 'Lat: ' + Number(lat).toFixed(6) + ', Lng: ' + Number(lng).toFixed(6);

        sessionStorage.setItem('ojt_gps_lat', lat);
        sessionStorage.setItem('ojt_gps_lng', lng);
        sessionStorage.setItem('ojt_gps_acc', accuracy);
        sessionStorage.setItem('ojt_gps_time', Date.now());

        const guide = document.getElementById('unblockGuide');
        if (guide) guide.classList.add('d-none');

        showState('success');
        initMiniMap(lat, lng);

        const addrInput = document.getElementById('address');
        const addrDisplay = document.getElementById('locationAddress');

        if (address) {
            addrInput.value = address;
            addrDisplay.textContent = address;
            sessionStorage.setItem('ojt_gps_addr', address);
        } else {
            fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' + lat + '&lon=' + lng)
                .then(function(res) { return res.json(); })
                .then(function(data) {
                    const resolved = (data && data.display_name) ? data.display_name : 'Coordinates: ' + Number(lat).toFixed(5) + ', ' + Number(lng).toFixed(5);
                    addrInput.value = resolved;
                    addrDisplay.textContent = resolved;
                    sessionStorage.setItem('ojt_gps_addr', resolved);
                })
                .catch(function() {
                    const fallback = 'Coordinates: ' + Number(lat).toFixed(5) + ', ' + Number(lng).toFixed(5);
                    addrInput.value = fallback;
                    addrDisplay.textContent = fallback;
                });
        }
    }

    function fetchLocation(forceFresh = false) {
        const refreshBtn = document.getElementById('btnRefreshLocation');
        if (refreshBtn) refreshBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Locating...';

        const guide = document.getElementById('unblockGuide');
        if (guide && !forceFresh) guide.classList.add('d-none');

        if (forceFresh) {
            sessionStorage.removeItem('ojt_gps_lat');
            sessionStorage.removeItem('ojt_gps_lng');
            sessionStorage.removeItem('ojt_gps_time');
        }

        const cachedLat = sessionStorage.getItem('ojt_gps_lat');
        const cachedLng = sessionStorage.getItem('ojt_gps_lng');
        const cachedAcc = sessionStorage.getItem('ojt_gps_acc');
        const cachedTime = sessionStorage.getItem('ojt_gps_time');
        const cachedAddr = sessionStorage.getItem('ojt_gps_addr');

        if (cachedLat && cachedLng && cachedTime && (Date.now() - Number(cachedTime) < 300000)) {
            applyLocation(cachedLat, cachedLng, cachedAcc || 0, cachedAddr);
            if (refreshBtn) refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refresh GPS';
        } else {
            showState('loading');
        }

        if (!navigator.geolocation) {
            showState('error');
            document.getElementById('errorMessage').textContent = 'Geolocation is not supported by your browser.';
            if (refreshBtn) refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refresh GPS';
            return;
        }

        navigator.geolocation.getCurrentPosition(
            function(position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                const accuracy = Math.round(position.coords.accuracy);

                applyLocation(lat, lng, accuracy);
                if (refreshBtn) refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refresh GPS';
            },
            function(error) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;
                        const accuracy = Math.round(position.coords.accuracy);
                        applyLocation(lat, lng, accuracy);
                        if (refreshBtn) refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refresh GPS';
                    },
                    function(fallbackError) {
                        if (refreshBtn) refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refresh GPS';
                        if (!hasLocation) {
                            showState('error');
                            let msg = 'Unable to detect location.';
                            const isDenied = (error.code === error.PERMISSION_DENIED || fallbackError.code === fallbackError.PERMISSION_DENIED);

                            if (isDenied) {
                                msg = 'Location permission was denied in your mobile browser settings.';
                                if (guide) guide.classList.remove('d-none');
                            } else if (fallbackError.code === fallbackError.POSITION_UNAVAILABLE) {
                                msg = 'Location signal unavailable. Please ensure Location/GPS is turned ON on your phone.';
                            } else if (fallbackError.code === fallbackError.TIMEOUT) {
                                msg = 'Location request timed out. Tap Try Again below.';
                            }
                            document.getElementById('errorMessage').textContent = msg;
                        }
                    },
                    { enableHighAccuracy: true, timeout: 12000, maximumAge: 120000 }
                );
            },
            { enableHighAccuracy: false, timeout: 10000, maximumAge: 120000 }
        );
    }

    function validateClockIn(event) {
        if (isWfhSelected()) {
            document.getElementById('latitude').value = '';
            document.getElementById('longitude').value = '';
            document.getElementById('address').value = 'Work From Home (WFH)';
            return true;
        }

        const lat = document.getElementById('latitude').value;
        const lng = document.getElementById('longitude').value;

        if (!lat || !lng || !hasLocation) {
            event.preventDefault();
            alert('Location is required before you can clock in. Please allow location access and try again.');
            if (!hasLocation) fetchLocation(true);
            return false;
        }
        return true;
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (!isWfhSelected()) {
            fetchLocation();
        }
    });
</script>
@endpush
