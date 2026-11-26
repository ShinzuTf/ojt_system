{{--
    Reusable partial for a single clock slot form (AM Out / PM In / PM Out).

    Variables expected:
        $slot      — 'am_out' | 'pm_in' | 'pm_out'
        $timeField — 'time_out' | 'pm_time_in' | 'pm_time_out'
        $label     — human-readable label for the time input
        $btnLabel  — submit button label
        $btnColor  — Bootstrap btn class e.g. 'btn-success'
        $gpsColor  — Bootstrap text color class e.g. 'text-success'
        $gpsTitle  — GPS card header title
        $suffix    — unique suffix for JS element IDs, same as $slot
--}}

<form action="{{ route('student.dtr.update', $dtr->id) }}" method="POST"
      id="slotForm_{{ $suffix }}"
      onsubmit="return validateSlotForm(event, '{{ $suffix }}')">
    @csrf
    @method('PUT')

    <input type="hidden" name="slot" value="{{ $slot }}">

    {{-- Hidden GPS fields (suffix-namespaced) --}}
    <input type="hidden" name="latitude"  id="latitude_{{ $suffix }}"  value="{{ old('latitude') }}">
    <input type="hidden" name="longitude" id="longitude_{{ $suffix }}" value="{{ old('longitude') }}">
    <input type="hidden" name="address"   id="address_{{ $suffix }}"   value="{{ old('address') }}">

    <div class="mb-3">
        <label for="{{ $timeField }}_{{ $suffix }}" class="form-label fw-bold">{{ $label }}</label>
        <input type="time"
               class="form-control form-control-lg @error($timeField) is-invalid @enderror"
               id="{{ $timeField }}_{{ $suffix }}"
               name="{{ $timeField }}"
               value="{{ old($timeField, date('H:i')) }}"
               required>
        @error($timeField)
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- GPS Location Card --}}
    <div class="card border rounded-3 mb-3 bg-light" id="gpsCard_{{ $suffix }}">
        <div class="card-header bg-transparent py-2 d-flex justify-content-between align-items-center border-bottom">
            <span class="fw-semibold small text-dark">
                <i class="bi bi-geo-alt-fill {{ $gpsColor }} me-1"></i> {{ $gpsTitle }}
            </span>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2"
                    id="btnRefreshLocation_{{ $suffix }}"
                    onclick="fetchLocation_slot('{{ $suffix }}')">
                <i class="bi bi-arrow-clockwise"></i> Refresh GPS
            </button>
        </div>
        <div class="card-body py-3">

            {{-- Loading State --}}
            <div id="locationLoading_{{ $suffix }}" class="text-center py-3">
                <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                <div class="fw-semibold text-dark small">Acquiring your GPS location...</div>
                <div class="small text-muted mt-1">Please tap <strong>"Allow"</strong> when prompted for location access.</div>
            </div>

            {{-- Success State --}}
            <div id="locationSuccess_{{ $suffix }}" class="d-none">
                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                    <span class="badge bg-success text-white px-2 py-1">
                        <i class="bi bi-check-circle-fill me-1"></i> GPS Location Verified
                    </span>
                    <span class="badge bg-light text-secondary border px-2 py-1" id="accuracyBadge_{{ $suffix }}">
                        ±0m accuracy
                    </span>
                </div>
                <div class="fw-semibold text-dark small mb-1" id="locationAddress_{{ $suffix }}">
                    Resolving address...
                </div>
                <div class="text-muted small" style="font-family:monospace;" id="locationCoords_{{ $suffix }}">
                    Lat: --, Lng: --
                </div>
                <div id="miniMapContainer_{{ $suffix }}" class="mt-3 rounded border overflow-hidden" style="height:160px;width:100%;"></div>
            </div>

            {{-- Error State --}}
            <div id="locationError_{{ $suffix }}" class="d-none py-2">
                <div class="p-3 bg-danger-subtle border border-danger-subtle rounded-3 text-danger mb-2">
                    <div class="d-flex align-items-start gap-2">
                        <i class="bi bi-exclamation-triangle-fill fs-5 mt-1 flex-shrink-0"></i>
                        <div class="w-100">
                            <strong class="d-block mb-1">GPS Location Is Required</strong>
                            <span id="errorMessage_{{ $suffix }}">Unable to detect location. You cannot submit until your location is turned on and allowed.</span>
                        </div>
                    </div>
                </div>
                <div id="unblockGuide_{{ $suffix }}" class="d-none p-3 bg-warning-subtle border border-warning rounded-3 text-dark small mb-3">
                    <h6 class="fw-bold text-dark mb-2"><i class="bi bi-hand-index-thumb-fill me-1 text-primary"></i> How to Allow Location in Chrome / Mobile:</h6>
                    <ol class="ps-3 mb-2">
                        <li class="mb-1">Look at the top left of your browser screen (next to the address bar).</li>
                        <li class="mb-1">Tap the <strong>settings/tune icon 🎛️</strong> or <strong>lock icon 🔒</strong>.</li>
                        <li class="mb-1">Tap <strong>Permissions</strong> (or <strong>Site Settings</strong>).</li>
                        <li class="mb-1">Select <strong>Location</strong> and set it to <strong>ALLOW</strong>.</li>
                        <li class="mb-1">Then tap <strong>"Try Again"</strong> below.</li>
                    </ol>
                </div>
                <div class="text-center mt-3">
                    <button type="button" class="btn btn-danger btn-sm px-4 fw-semibold"
                            onclick="fetchLocation_slot('{{ $suffix }}', true)">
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
                id="btnSubmitSlot_{{ $suffix }}"
                data-label="{{ $btnLabel }}"
                data-btn-color="{{ $btnColor }}"
                disabled>
            <i class="bi bi-geo-alt me-1"></i> Waiting for Location...
        </button>
    </div>
</form>

