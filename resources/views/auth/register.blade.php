@extends('layouts.auth')

@section('title', 'Create Account')

@section('content')
<style>
@keyframes spin-anim {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
.spin-icon {
    animation: spin-anim 0.8s linear infinite;
    display: block;
}
</style>

<div class="auth-wrapper">
    <div class="auth-card register-card">
        {{-- Logo & Title --}}
        <div class="auth-logo">
            <img src="{{ asset('images/philcst_logo.png') }}" alt="PHILCST Logo">
            <h1>Create Your Account</h1>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" style="margin-bottom:16px;">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <ul style="list-style:none; margin:0; padding:0;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Registration Form --}}
        <form class="auth-form" method="POST" action="{{ route('register') }}">
            @csrf

            {{-- Student Number & Course Selection --}}
            <div class="form-grid" style="margin-bottom: 14px;">
                <div class="form-group">
                    <label class="form-label" for="reg-student-number">Student Number <span class="required">*</span></label>
                    <input type="text" id="reg-student-number" name="student_number" class="form-input {{ $errors->has('student_number') ? 'input-error' : '' }}" placeholder="Enter student number (e.g. 00039269)" value="{{ old('student_number') }}" required autocomplete="off">
                    @error('student_number') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label" for="reg-course">
                        Course <span class="required">*</span>
                    </label>
                    <select id="reg-course" name="course" class="form-select {{ $errors->has('course') ? 'input-error' : '' }}" required>
                        <option value="">Select your course</option>
                        <option value="BSCS" {{ old('course') === 'BSCS' || old('course') === 'CS' ? 'selected' : '' }}>BS Computer Science (BSCS)</option>
                        <option value="BSIT" {{ old('course') === 'BSIT' || old('course') === 'IT' ? 'selected' : '' }}>BS Information Technology (BSIT)</option>
                    </select>
                    @error('course') <span class="form-error">{{ $message }}</span> @enderror
                </div>
            </div>

            {{-- Automatic Hours Notification Pill --}}
            <div id="course-hours-hint" style="margin-bottom: 14px; padding: 8px 12px; border-radius: 8px; font-size: 0.82rem; display: {{ old('course') ? 'flex' : 'none' }}; align-items: center; justify-content: space-between; background: rgba(124, 58, 237, 0.08); border: 1px solid rgba(124, 58, 237, 0.18); color: var(--purple-800, #5b21b6);">
                <div style="display: flex; align-items: center; gap: 6px;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Required OJT Hours:</span>
                </div>
                <strong id="course-hours-value" style="font-size: 0.88rem; color: var(--purple-900, #4c1d95);">
                    @if(old('course') === 'BSCS' || old('course') === 'CS')
                        240 Hours
                    @elseif(old('course') === 'BSIT' || old('course') === 'IT')
                        720 Hours
                    @else
                        —
                    @endif
                </strong>
            </div>

            {{-- Name Row 1: First + Middle --}}
            <div class="form-grid" style="margin-bottom: 14px;">
                <div class="form-group">
                    <label class="form-label" for="reg-fname">First Name <span class="required">*</span></label>
                    <input type="text" id="reg-fname" name="fname" class="form-input {{ $errors->has('fname') ? 'input-error' : '' }}" placeholder="Juan" value="{{ old('fname') }}" required autocomplete="given-name">
                    @error('fname') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label" for="reg-mname">Middle Name <span class="text-muted text-small">(optional)</span></label>
                    <input type="text" id="reg-mname" name="mname" class="form-input" placeholder="Dela" value="{{ old('mname') }}" autocomplete="additional-name">
                    @error('mname') <span class="form-error">{{ $message }}</span> @enderror
                </div>
            </div>

            {{-- Name Row 2: Last + Suffix --}}
            <div class="form-grid" style="margin-bottom: 14px;">
                <div class="form-group">
                    <label class="form-label" for="reg-lname">Last Name <span class="required">*</span></label>
                    <input type="text" id="reg-lname" name="lname" class="form-input {{ $errors->has('lname') ? 'input-error' : '' }}" placeholder="Cruz" value="{{ old('lname') }}" required autocomplete="family-name">
                    @error('lname') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label" for="reg-suffix">Suffix <span class="text-muted text-small">(optional)</span></label>
                    <select id="reg-suffix" name="suffix" class="form-select">
                        <option value="">None</option>
                        <option value="Jr." {{ old('suffix') == 'Jr.' ? 'selected' : '' }}>Jr.</option>
                        <option value="Sr." {{ old('suffix') == 'Sr.' ? 'selected' : '' }}>Sr.</option>
                        <option value="II"  {{ old('suffix') == 'II'  ? 'selected' : '' }}>II</option>
                        <option value="III" {{ old('suffix') == 'III' ? 'selected' : '' }}>III</option>
                        <option value="IV"  {{ old('suffix') == 'IV'  ? 'selected' : '' }}>IV</option>
                    </select>
                </div>
            </div>

            {{-- Email --}}
            <div class="form-group" style="margin-bottom: 14px;">
                <label class="form-label" for="reg-email">Gmail Address <span class="required">*</span></label>
                <input type="email" id="reg-email" name="email" class="form-input {{ $errors->has('email') ? 'input-error' : '' }}" placeholder="Enter your gmail address" value="{{ old('email') }}" required autocomplete="email">
                @error('email') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            {{-- Password --}}
            <div class="form-grid" style="margin-bottom: 20px;">
                <div class="form-group">
                    <label class="form-label" for="reg-password">Password <span class="required">*</span></label>
                    <input type="password" id="reg-password" name="password" class="form-input {{ $errors->has('password') ? 'input-error' : '' }}" placeholder="Minimum 8 characters" required autocomplete="new-password">
                    @error('password') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label" for="reg-password-confirm">Confirm Password <span class="required">*</span></label>
                    <input type="password" id="reg-password-confirm" name="password_confirmation" class="form-input" placeholder="Re-type password" required autocomplete="new-password">
                </div>
            </div>

            <div class="form-actions" style="justify-content: center;">
                <button type="submit" class="btn btn-primary btn-lg" id="btn-register" style="width:100%;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                    Continue to Email Verification
                </button>
            </div>
        </form>

        <div class="auth-divider">or</div>

        <div class="auth-link">
            Already have an account? <a href="{{ route('login') }}">Sign in</a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const nameRegex = /^[a-zA-Z\s\-']*$/;
    const suffixRegex = /^[a-zA-Z.]*$/;

    const courseSelect = document.getElementById('reg-course');
    const courseHoursHint = document.getElementById('course-hours-hint');
    const courseHoursValue = document.getElementById('course-hours-value');

    const fnameInput = document.getElementById('reg-fname');
    const mnameInput = document.getElementById('reg-mname');
    const lnameInput = document.getElementById('reg-lname');
    const suffixSelect = document.getElementById('reg-suffix');

    function updateCourseUI(course) {
        if (!courseSelect || !courseHoursHint || !courseHoursValue) return;
        if (course === 'BSCS' || course === 'CS') {
            courseHoursValue.textContent = '240 Hours';
            courseHoursHint.style.display = 'flex';
        } else if (course === 'BSIT' || course === 'IT') {
            courseHoursValue.textContent = '720 Hours';
            courseHoursHint.style.display = 'flex';
        } else {
            courseHoursHint.style.display = 'none';
        }
    }

    // Manual course change listener
    if (courseSelect) {
        courseSelect.addEventListener('change', function() {
            updateCourseUI(this.value);
        });
    }

    // Name validations
    function initializeErrorElement(input, fieldName) {
        const container = input.closest('.form-group');
        let errorEl = container.querySelector('.form-error');
        
        if (!errorEl) {
            errorEl = document.createElement('span');
            errorEl.className = 'form-error';
            errorEl.textContent = fieldName + ' can only contain letters, spaces, hyphens, and apostrophes.';
            errorEl.style.display = 'none';
            container.appendChild(errorEl);
        }
        return errorEl;
    }

    const fnameError = initializeErrorElement(fnameInput, 'First name');
    const mnameError = initializeErrorElement(mnameInput, 'Middle name');
    const lnameError = initializeErrorElement(lnameInput, 'Last name');

    function validateNameField(input, errorEl, regex) {
        if (input.value && !regex.test(input.value)) {
            errorEl.style.display = 'block';
            input.classList.add('input-error');
        } else {
            errorEl.style.display = 'none';
            input.classList.remove('input-error');
        }
    }

    fnameInput.addEventListener('input', function() {
        this.dataset.autofilled = 'false';
        validateNameField(this, fnameError, nameRegex);
    });

    mnameInput.addEventListener('input', function() {
        validateNameField(this, mnameError, nameRegex);
    });

    lnameInput.addEventListener('input', function() {
        this.dataset.autofilled = 'false';
        validateNameField(this, lnameError, nameRegex);
    });

    suffixSelect.addEventListener('change', function() {
        const container = this.closest('.form-group');
        let errorEl = container.querySelector('.form-error');
        
        if (!errorEl) {
            errorEl = document.createElement('span');
            errorEl.className = 'form-error';
            errorEl.textContent = 'Suffix can only contain letters and periods.';
            errorEl.style.display = 'none';
            container.appendChild(errorEl);
        }
        
        if (this.value && !suffixRegex.test(this.value)) {
            errorEl.textContent = 'Suffix can only contain letters and periods.';
            errorEl.style.display = 'block';
            this.classList.add('input-error');
        } else {
            errorEl.style.display = 'none';
            this.classList.remove('input-error');
        }
    });
});
</script>
@endsection
