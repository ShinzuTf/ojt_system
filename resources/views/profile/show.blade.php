@extends('layouts.app')

@section('title', 'My Profile — OJT System')
@section('page-title', 'My Profile')

@section('content')
@php
    $user = auth()->user();
    $isCoordinator  = in_array($user->role, ['coordinator', 'supervisor']);
    $isSchoolCoord  = $user->role === 'school_coordinator';
    $isStudent      = $user->role === 'student';

    $initials = strtoupper(substr($user->fname ?? 'U', 0, 1))
              . strtoupper(substr($user->lname ?? 'S', 0, 1));

    $roleLabel = match($user->role) {
        'admin'              => 'System Administrator',
        'school_coordinator' => 'School Coordinator',
        'coordinator'        => 'Company Coordinator',
        'supervisor'         => 'Company Supervisor',
        'student'            => 'OJT Student',
        default              => ucfirst($user->role),
    };

    // Determine active tab from session or default
    $activeTab = session('profile_tab', 'personal');
    if ($errors->has('current_password') || $errors->has('new_password')) {
        $activeTab = 'security';
    }
@endphp

<div class="profile-container">

    {{-- Compact Hero Banner --}}
    <div class="profile-hero">
        <div class="profile-hero-avatar">
            {{ $initials }}
        </div>
        <div class="profile-hero-info">
            <h2 class="profile-hero-name">
                {{ $user->fname }} {{ $user->mname ? $user->mname . ' ' : '' }}{{ $user->lname }}{{ $user->suffix ? ', ' . $user->suffix : '' }}
            </h2>
            <div class="profile-hero-badges">
                <span class="profile-badge">
                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    {{ $roleLabel }}
                </span>
                <span class="profile-badge profile-badge-muted">
                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    {{ $user->email }}
                </span>
                @php
                    $studentCourse = $user->course ?? $user->ojtInfo?->course;
                @endphp
                @if($isStudent && $studentCourse)
                    <span class="profile-badge profile-badge-muted">
                        <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 14l9-5-9-5-9 5 9 5z"/><path d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>
                        {{ $studentCourse }} ({{ $studentCourse === 'BSCS' ? '240h' : '720h' }})
                    </span>
                @endif
                @if($isCoordinator && $user->company_name)
                    <span class="profile-badge profile-badge-muted">
                        <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        {{ $user->company_name }}
                    </span>
                @endif
                <span class="profile-badge {{ $user->status === 'active' ? 'profile-badge-success' : 'profile-badge-muted' }}">
                    {{ ucfirst($user->status ?? 'active') }}
                </span>
            </div>
        </div>
    </div>

    {{-- Flash message --}}
    @if(session('success'))
        <div class="alert alert-success alert-compact" id="profileFlash">
            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ session('success') }}
        </div>
    @endif

    {{-- Compact Tabs Navigation --}}
    <div class="profile-tabs">
        <button class="profile-tab-btn {{ $activeTab === 'personal' ? 'active' : '' }}" data-target="tab-personal" id="btn-personal">
            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            Personal Info
        </button>
        <button class="profile-tab-btn {{ $activeTab === 'security' ? 'active' : '' }}" data-target="tab-security" id="btn-security">
            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
            Password &amp; Security
        </button>
        <button class="profile-tab-btn {{ $activeTab === 'account' ? 'active' : '' }}" data-target="tab-account" id="btn-account">
            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Account Details
        </button>
    </div>

    {{-- TAB 1: Personal Information --}}
    <div id="tab-personal" class="profile-tab-panel {{ $activeTab === 'personal' ? '' : 'd-none' }}">
        <div class="card card-compact">
            <div class="card-header">
                <div class="d-flex align-items-center gap-2">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span class="card-title">Personal Information</span>
                </div>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="row g-2">
                        {{-- First Name --}}
                        <div class="col-md-6">
                            <label class="form-label-compact" for="fname">First Name <span class="text-danger">*</span></label>
                            <input type="text" id="fname" name="fname"
                                class="form-control form-control-sm @error('fname') is-invalid @enderror"
                                value="{{ old('fname', $user->fname) }}" required
                                placeholder="First Name">
                            @error('fname')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Middle Name --}}
                        <div class="col-md-6">
                            <label class="form-label-compact" for="mname">Middle Name</label>
                            <input type="text" id="mname" name="mname"
                                class="form-control form-control-sm @error('mname') is-invalid @enderror"
                                value="{{ old('mname', $user->mname) }}"
                                placeholder="Optional">
                            @error('mname')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Last Name --}}
                        <div class="col-md-8">
                            <label class="form-label-compact" for="lname">Last Name <span class="text-danger">*</span></label>
                            <input type="text" id="lname" name="lname"
                                class="form-control form-control-sm @error('lname') is-invalid @enderror"
                                value="{{ old('lname', $user->lname) }}" required
                                placeholder="Last Name">
                            @error('lname')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Suffix --}}
                        <div class="col-md-4">
                            <label class="form-label-compact" for="suffix">Suffix</label>
                            <input type="text" id="suffix" name="suffix"
                                class="form-control form-control-sm @error('suffix') is-invalid @enderror"
                                value="{{ old('suffix', $user->suffix) }}"
                                placeholder="Jr., Sr., III">
                            @error('suffix')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Email --}}
                        <div class="col-12">
                            <label class="form-label-compact" for="email">Email Address <span class="text-danger">*</span></label>
                            <input type="email" id="email" name="email"
                                class="form-control form-control-sm @error('email') is-invalid @enderror"
                                value="{{ old('email', $user->email) }}" required
                                placeholder="your@email.com">
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- COORDINATOR / SUPERVISOR: Company Name --}}
                        @if($isCoordinator)
                        <div class="col-12">
                            <label class="form-label-compact" for="company_name">Company / Organization Name</label>
                            <input type="text" id="company_name" name="company_name"
                                class="form-control form-control-sm @error('company_name') is-invalid @enderror"
                                value="{{ old('company_name', $user->company_name) }}"
                                placeholder="Company Name">
                            @error('company_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        @endif

                        {{-- STUDENT: Student Number & Course Selection --}}
                        @if($isStudent)
                        <div class="col-md-6">
                            <label class="form-label-compact" for="student_number">Student Number</label>
                            <input type="text" class="form-control form-control-sm bg-light" value="{{ $user->student_number ?? $user->ojtInfo?->student_number ?? '—' }}" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-compact" for="profile_course">Course <span class="text-danger">*</span></label>
                            <select id="profile_course" name="course" class="form-select form-select-sm @error('course') is-invalid @enderror" required>
                                <option value="">Select Course</option>
                                <option value="BSCS" {{ old('course', $user->course ?? $user->ojtInfo?->course) === 'BSCS' || old('course', $user->course ?? $user->ojtInfo?->course) === 'CS' ? 'selected' : '' }}>BS Computer Science (BSCS) — 240 Hours</option>
                                <option value="BSIT" {{ old('course', $user->course ?? $user->ojtInfo?->course) === 'BSIT' || old('course', $user->course ?? $user->ojtInfo?->course) === 'IT' ? 'selected' : '' }}>BS Information Technology (BSIT) — 720 Hours</option>
                            </select>
                            @error('course')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        @endif

                        {{-- SCHOOL COORDINATOR: Department --}}
                        @if($isSchoolCoord)
                        <div class="col-12">
                            <label class="form-label-compact">Department</label>
                            <input type="text" class="form-control form-control-sm bg-light" value="College of Computer Studies" disabled>
                        </div>
                        @endif
                    </div>

                    <div class="d-flex align-items-center justify-content-between mt-3 pt-2 border-top">
                        <span class="text-muted" style="font-size:0.75rem;">Keep your information up to date.</span>
                        <button type="submit" class="btn btn-primary btn-sm" id="saveProfileBtn">
                            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- TAB 2: Security & Password --}}
    <div id="tab-security" class="profile-tab-panel {{ $activeTab === 'security' ? '' : 'd-none' }}">
        <div class="card card-compact">
            <div class="card-header">
                <div class="d-flex align-items-center gap-2">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <span class="card-title">Change Password</span>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-lg-7">
                        <form method="POST" action="{{ route('profile.change-password') }}">
                            @csrf

                            {{-- Current Password --}}
                            <div class="mb-2">
                                <label class="form-label-compact" for="currentPassword">Current Password <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <input type="password" name="current_password" id="currentPassword"
                                        class="form-control @error('current_password') is-invalid @enderror"
                                        placeholder="Enter current password" required autocomplete="current-password">
                                    <button class="btn btn-outline-secondary" type="button"
                                        onclick="togglePwd('currentPassword', this)" title="Show/Hide">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                </div>
                                @error('current_password')
                                    <div class="text-danger" style="font-size:0.75rem; margin-top:2px;">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- New Password --}}
                            <div class="mb-2">
                                <label class="form-label-compact" for="newPassword">New Password <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <input type="password" name="new_password" id="newPassword"
                                        class="form-control @error('new_password') is-invalid @enderror"
                                        placeholder="Min. 8 characters" minlength="8" required
                                        oninput="checkStrength(this.value)" autocomplete="new-password">
                                    <button class="btn btn-outline-secondary" type="button"
                                        onclick="togglePwd('newPassword', this)" title="Show/Hide">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                </div>
                                @error('new_password')
                                    <div class="text-danger" style="font-size:0.75rem; margin-top:2px;">{{ $message }}</div>
                                @enderror
                                <div class="mt-1">
                                    <div style="height:4px;border-radius:3px;background:var(--gray-200);overflow:hidden;">
                                        <div id="strengthBar" style="height:100%;width:0%;border-radius:3px;transition:width .3s,background .3s;"></div>
                                    </div>
                                    <span id="strengthText" class="text-muted" style="font-size:0.72rem;">Min. 8 characters</span>
                                </div>
                            </div>

                            {{-- Confirm Password --}}
                            <div class="mb-3">
                                <label class="form-label-compact" for="confirmPassword">Confirm New Password <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <input type="password" name="new_password_confirmation" id="confirmPassword"
                                        class="form-control" placeholder="Repeat new password"
                                        minlength="8" required autocomplete="new-password">
                                    <button class="btn btn-outline-secondary" type="button"
                                        onclick="togglePwd('confirmPassword', this)" title="Show/Hide">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary btn-sm">
                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                Update Password
                            </button>
                        </form>
                    </div>

                    {{-- Security Tips --}}
                    <div class="col-lg-5">
                        <div class="profile-security-tips">
                            <div class="profile-security-tips-title">
                                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                Password Tips
                            </div>
                            <ul class="profile-tips-list">
                                <li>Use at least <strong>8 characters</strong></li>
                                <li>Mix <strong>letters and numbers</strong></li>
                                <li>Include a <strong>special symbol</strong> (!, @, #)</li>
                                <li>Do not share your password with anyone</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- TAB 3: Account Details --}}
    <div id="tab-account" class="profile-tab-panel {{ $activeTab === 'account' ? '' : 'd-none' }}">
        <div class="card card-compact">
            <div class="card-header">
                <div class="d-flex align-items-center gap-2">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span class="card-title">Account Details</span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="profile-info-grid">
                    <div class="profile-info-item">
                        <span class="profile-info-label">System Role</span>
                        <span class="profile-info-value fw-semibold">{{ $roleLabel }}</span>
                    </div>
                    <div class="profile-info-item">
                        <span class="profile-info-label">Account Status</span>
                        <span class="profile-info-value">
                            @if($user->status === 'active')
                                <span class="badge bg-success" style="font-size:0.7rem; padding:2px 8px;">Active</span>
                            @elseif($user->status === 'inactive')
                                <span class="badge bg-secondary" style="font-size:0.7rem; padding:2px 8px;">Inactive</span>
                            @else
                                <span class="badge bg-warning text-dark" style="font-size:0.7rem; padding:2px 8px;">{{ ucfirst($user->status) }}</span>
                            @endif
                        </span>
                    </div>
                    <div class="profile-info-item">
                        <span class="profile-info-label">Member Since</span>
                        <span class="profile-info-value">{{ $user->created_at ? $user->created_at->format('M d, Y') : '—' }}</span>
                    </div>
                    <div class="profile-info-item">
                        <span class="profile-info-label">Last Updated</span>
                        <span class="profile-info-value">{{ $user->updated_at ? $user->updated_at->format('M d, Y') : '—' }}</span>
                    </div>
                    @if($isStudent && $user->student_number)
                    <div class="profile-info-item">
                        <span class="profile-info-label">Student ID</span>
                        <span class="profile-info-value">{{ $user->student_number }}</span>
                    </div>
                    @endif
                    @if($isStudent)
                    <div class="profile-info-item">
                        <span class="profile-info-label">Course</span>
                        <span class="profile-info-value">{{ ($user->course ?? $user->ojtInfo?->course) ? ($user->course ?? $user->ojtInfo?->course) . ' (' . (($user->course ?? $user->ojtInfo?->course) === 'BSCS' ? '240h' : '720h') . ')' : 'Not set' }}</span>
                    </div>
                    <div class="profile-info-item">
                        <span class="profile-info-label">Required OJT Hours</span>
                        <span class="profile-info-value fw-semibold" style="color:var(--purple-700);">{{ ($user->course ?? $user->ojtInfo?->course) === 'BSCS' ? '240 Hours' : '720 Hours' }}</span>
                    </div>
                    @endif
                    @if($isStudent && ($user->year_level ?? $user->ojtInfo?->year_level))
                    <div class="profile-info-item">
                        <span class="profile-info-label">Year Level</span>
                        <span class="profile-info-value">{{ $user->year_level ?? $user->ojtInfo?->year_level }}</span>
                    </div>
                    @endif
                    @if($isCoordinator && $user->company_name)
                    <div class="profile-info-item">
                        <span class="profile-info-label">Company</span>
                        <span class="profile-info-value">{{ $user->company_name }}</span>
                    </div>
                    @endif
                    @if($isCoordinator && $user->company_email)
                    <div class="profile-info-item">
                        <span class="profile-info-label">Company Email</span>
                        <span class="profile-info-value">{{ $user->company_email }}</span>
                    </div>
                    @endif
                    @if($isSchoolCoord)
                    <div class="profile-info-item">
                        <span class="profile-info-label">Department</span>
                        <span class="profile-info-value">College of Computer Studies</span>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
/* ---- Tab Switching ---- */
document.querySelectorAll('.profile-tab-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        const target = this.dataset.target;
        document.querySelectorAll('.profile-tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.profile-tab-panel').forEach(p => p.classList.add('d-none'));
        this.classList.add('active');
        const panel = document.getElementById(target);
        if (panel) panel.classList.remove('d-none');
    });
});

/* ---- Password show/hide ---- */
function togglePwd(id, btn) {
    const input = document.getElementById(id);
    const icon  = btn.querySelector('svg');
    if (input.type === 'password') {
        input.type = 'text';
        icon.style.opacity = '0.5';
    } else {
        input.type = 'password';
        icon.style.opacity = '1';
    }
}

/* ---- Password Strength Meter ---- */
function checkStrength(val) {
    const bar = document.getElementById('strengthBar');
    const txt = document.getElementById('strengthText');
    if (!bar || !txt) return;

    let score = 0;
    if (val.length >= 8)          score++;
    if (/[A-Z]/.test(val))        score++;
    if (/[0-9]/.test(val))        score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    const levels = [
        { pct: '0%',   color: 'var(--gray-200)', label: 'Min. 8 characters' },
        { pct: '25%',  color: '#ef4444',          label: 'Weak' },
        { pct: '50%',  color: '#f59e0b',          label: 'Fair' },
        { pct: '75%',  color: '#3b82f6',          label: 'Good' },
        { pct: '100%', color: '#10b981',          label: 'Strong' },
    ];

    const l = levels[score] || levels[0];
    bar.style.width      = l.pct;
    bar.style.background = l.color;
    txt.textContent      = l.label;
    txt.style.color      = l.color;
}

/* ---- Auto-dismiss flash ---- */
const flash = document.getElementById('profileFlash');
if (flash) {
    setTimeout(() => {
        flash.style.transition = 'opacity .4s';
        flash.style.opacity = '0';
        setTimeout(() => flash.remove(), 400);
    }, 3500);
}
</script>

<style>
/* ---- Profile Container ---- */
.profile-container {
    max-width: 780px;
    margin: 0 auto;
}

/* ---- Profile Hero ---- */
.profile-hero {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    background: linear-gradient(135deg, var(--purple-600) 0%, var(--purple-800) 100%);
    border-radius: var(--border-radius);
    color: #fff;
    margin-bottom: 12px;
    box-shadow: var(--shadow-sm);
}

.profile-hero-avatar {
    flex-shrink: 0;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: rgba(255,255,255,0.22);
    border: 2px solid rgba(255,255,255,0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.05rem;
    font-weight: 700;
    letter-spacing: 0.5px;
    color: #fff;
}

.profile-hero-name {
    font-size: 1.02rem;
    font-weight: 700;
    margin: 0 0 3px;
    line-height: 1.2;
}

.profile-hero-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
}

.profile-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 0.72rem;
    font-weight: 500;
    background: rgba(255,255,255,0.2);
    color: #fff;
}

.profile-badge-muted {
    background: rgba(255,255,255,0.12);
}

.profile-badge-success {
    background: rgba(16,185,129,0.35);
}

.alert-compact {
    padding: 8px 12px;
    font-size: 0.82rem;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* ---- Tabs ---- */
.profile-tabs {
    display: flex;
    gap: 3px;
    background: var(--gray-100);
    border-radius: 6px;
    padding: 3px;
    margin-bottom: 12px;
}

.profile-tab-btn {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    padding: 6px 10px;
    border: none;
    border-radius: 5px;
    background: transparent;
    color: var(--gray-500);
    font-size: 0.8rem;
    font-weight: 500;
    cursor: pointer;
    transition: all .15s;
    white-space: nowrap;
}

.profile-tab-btn:hover {
    background: rgba(124,58,237,0.07);
    color: var(--purple-600);
}

.profile-tab-btn.active {
    background: #fff;
    color: var(--purple-700);
    font-weight: 600;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
}

/* ---- Form controls ---- */
.card-compact {
    margin-bottom: 12px;
}

.card-compact .card-header {
    padding: 10px 14px;
}

.card-compact .card-body {
    padding: 14px;
}

.form-label-compact {
    display: block;
    font-size: 0.76rem;
    font-weight: 600;
    color: var(--gray-700);
    margin-bottom: 3px;
}

/* ---- Security Tips ---- */
.profile-security-tips {
    background: #fffbeb;
    border: 1px solid #fde68a;
    border-radius: 6px;
    padding: 10px 12px;
    height: 100%;
}

.profile-security-tips-title {
    display: flex;
    align-items: center;
    gap: 5px;
    font-weight: 700;
    color: #92400e;
    margin-bottom: 6px;
    font-size: 0.78rem;
}

.profile-tips-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.profile-tips-list li {
    padding: 2px 0;
    color: #78350f;
    font-size: 0.75rem;
    display: flex;
    align-items: flex-start;
    gap: 5px;
}

.profile-tips-list li::before {
    content: '•';
    color: #d97706;
    font-weight: 700;
    flex-shrink: 0;
}

/* ---- Account Info Grid ---- */
.profile-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 0;
}

.profile-info-item {
    padding: 9px 14px;
    border-bottom: 1px solid var(--gray-100);
    border-right: 1px solid var(--gray-100);
}

.profile-info-label {
    display: block;
    font-size: 0.68rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--gray-400);
    margin-bottom: 2px;
}

.profile-info-value {
    display: block;
    font-size: 0.85rem;
    color: var(--gray-800);
}

@media (max-width: 640px) {
    .profile-hero {
        flex-direction: column;
        text-align: center;
        padding: 12px;
    }
    .profile-hero-badges {
        justify-content: center;
    }
    .profile-tabs {
        flex-direction: column;
    }
    .profile-tab-btn {
        justify-content: flex-start;
    }
    .profile-info-grid {
        grid-template-columns: 1fr;
    }
    .profile-info-item {
        border-right: none;
    }
}
</style>
@endpush
