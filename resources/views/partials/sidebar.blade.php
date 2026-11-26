{{-- Sidebar Navigation --}}
<aside class="sidebar" id="sidebar">
    {{-- Brand --}}
    <div class="sidebar-brand">
        <img src="{{ asset('images/philcst_logo.png') }}" alt="PHILCST Logo">
        <div class="sidebar-brand-text">
            <span class="sidebar-brand-name">PHILCST CCS</span>
            <span class="sidebar-brand-sub">OJT Management System</span>
        </div>
    </div>

    {{-- Navigation Links --}}
    <nav class="sidebar-nav">
        @if(auth()->check() && auth()->user()->role === 'admin')
            {{-- ============ ADMIN NAVIGATION ============ --}}
            <div class="sidebar-section-label">Main</div>
            <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-4 0a1 1 0 01-1-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 01-1 1h-2z"/></svg>
                Dashboard
            </a>

            <div class="sidebar-section-label">OJT Monitoring & Management</div>
            <a href="{{ route('admin.trainees.index') }}" class="sidebar-link {{ request()->routeIs('admin.trainees*', 'coordinator.trainees*') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m3 5.197v-1"/></svg>
                Trainees
            </a>
            <a href="{{ route('admin.placements.index') }}" class="sidebar-link {{ request()->routeIs('admin.placements*', 'coordinator.placements*') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m3 5.197v-1"/></svg>
                Coordinators
            </a>

            <a href="{{ route('admin.grades.index') }}" class="sidebar-link {{ request()->routeIs('admin.grades*', 'coordinator.grades*') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                Final Grades
            </a>

            <div class="sidebar-section-label">System Management</div>
            <a href="{{ route('admin.ojt-file-records') }}" class="sidebar-link {{ request()->routeIs('admin.ojt-file-records') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                OJT History
            </a>
            <!-- <a href="{{ route('admin.templates') }}" class="sidebar-link {{ request()->routeIs('admin.templates*') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                Document Templates
            </a> -->

            <a href="{{ route('admin.activity-logs') }}" class="sidebar-link {{ request()->routeIs('admin.activity-logs*') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                Activity Logs
            </a>

            <div class="sidebar-section-label">System Configuration</div>
            <a href="{{ route('admin.users') }}" class="sidebar-link {{ request()->routeIs('admin.users*') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.573-1.066z"/><circle cx="12" cy="12" r="3"/></svg>
                User Management
            </a>

        @elseif(auth()->check() && auth()->user()->role === 'school_coordinator')
            {{-- ============ SCHOOL COORDINATOR NAVIGATION ============ --}}
            <div class="sidebar-section-label">Main</div>
            <a href="{{ route('school-coordinator.dashboard') }}" class="sidebar-link {{ request()->routeIs('school-coordinator.dashboard') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-4 0a1 1 0 01-1-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 01-1 1h-2z"/></svg>
                Dashboard
            </a>

            <div class="sidebar-section-label">OJT Monitoring</div>
            <a href="{{ route('school-coordinator.students.index') }}" class="sidebar-link {{ request()->routeIs('school-coordinator.students*') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m3 5.197v-1"/></svg>
                Students
            </a>
            <a href="{{ route('school-coordinator.reports.index') }}" class="sidebar-link {{ request()->routeIs('school-coordinator.reports*') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m7 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Student Reports
            </a>
            <a href="{{ route('school-coordinator.hours.index') }}" class="sidebar-link {{ request()->routeIs('school-coordinator.hours*') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                OJT Hours
            </a>
            <a href="{{ route('school-coordinator.company-coordinators.index') }}" class="sidebar-link {{ request()->routeIs('school-coordinator.company-coordinators*') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                Company Coordinators
            </a>
            <a href="{{ route('school-coordinator.issues.index') }}" class="sidebar-link {{ request()->routeIs('school-coordinator.issues*') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                Trainee Issues
            </a>

            <div class="sidebar-section-label">Account</div>
            <a href="{{ route('profile.show') }}" class="sidebar-link {{ request()->routeIs('profile.show') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                My Profile
            </a>

        @elseif(auth()->check() && in_array(auth()->user()->role, ['coordinator', 'supervisor']))
            {{-- ============ COORDINATOR NAVIGATION ============ --}}
            <div class="sidebar-section-label">Main</div>
            <a href="{{ route('coordinator.dashboard') }}" class="sidebar-link {{ request()->routeIs('coordinator.dashboard') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-4 0a2 2 0 01-2 2H7a2 2 0 01-2-2v-4a2 2 0 012-2h2a2 2 0 012 2v4z"/></svg>
                Dashboard
            </a>

            <div class="sidebar-section-label">OJT Monitoring & Management</div>
            <a href="{{ route('coordinator.students.index') }}" class="sidebar-link {{ request()->routeIs('coordinator.students*') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m3 5.197v-1"/></svg>
                Students
            </a>
            <a href="{{ route('coordinator.dtr.index') }}" class="sidebar-link {{ request()->routeIs('coordinator.dtr*') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Student DTR
            </a>
            <a href="{{ route('coordinator.reports.index') }}" class="sidebar-link {{ request()->routeIs('coordinator.reports*') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Student Reports
            </a>
            <a href="{{ route('coordinator.issues.create') }}" class="sidebar-link {{ request()->routeIs('coordinator.issues*') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 1.732 3.732 3z"/></svg>
                Trainee Issues
            </a>

            <div class="sidebar-section-label">Account</div>
            <a href="{{ route('profile.show') }}" class="sidebar-link {{ request()->routeIs('profile.show') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                My Profile
            </a>

        @elseif(auth()->check() && auth()->user()->role === 'student')
            <div class="sidebar-section-label">Main</div>
            <a href="{{ route('student.dashboard') }}" class="sidebar-link {{ request()->routeIs('student.dashboard') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-4 0a1 1 0 01-1-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 01-1 1h-2z"/></svg>
                Dashboard
            </a>

            <div class="sidebar-section-label">Quick Actions</div>
            <a href="{{ route('student.dtr.index') }}" class="sidebar-link {{ request()->routeIs('student.dtr.index*') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 8v8m-4-4h8m4 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                DTRs
            </a>
            <a href="{{ route('student.reports.index') }}" class="sidebar-link {{ request()->routeIs('student.reports.index*') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                Reports
            </a>
            <a href="{{ route('student.reports.create') }}" class="sidebar-link {{ request()->routeIs('student.reports.create') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                Add Progress Report
            </a>
            @php
                $hasCompanyEvaluation = \App\Models\Evaluation::where('trainee_id', auth()->id())
                    ->with('supervisor')
                    ->get()
                    ->contains(fn($e) => $e->isCompanyEvaluation());
            @endphp
            @if($hasCompanyEvaluation)
            <a href="{{ route('student.evaluations.index') }}" class="sidebar-link {{ request()->routeIs('student.evaluations*') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                My Evaluation
            </a>
            @endif

            {{-- OJT Profile link hidden temporarily as requested --}}
            {{--
            @php $ojtInfo = auth()->user()?->ojtInfo; @endphp
            <a href="{{ route('student.ojt-profile') }}" class="sidebar-link {{ request()->routeIs('student.ojt-profile') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Generate MOA, Endorsement & Completion Letter
                @if(!$ojtInfo || !$ojtInfo->company_name || !$ojtInfo->student_number)
                    <span class="badge" style="background:var(--warning);color:#fff;margin-left:auto;">!</span>
                @endif
            </a>
            --}}

            {{-- Notifications removed: disabled globally per request --}}

            <div class="sidebar-section-label">Account</div>
            <a href="{{ route('profile.show') }}" class="sidebar-link {{ request()->routeIs('profile.show') ? 'active' : '' }}">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                My Profile
            </a>
        @endif
    </nav>

    {{-- Sidebar Footer --}}
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-avatar">
                {{ strtoupper(substr(auth()->user()->fname ?? 'U', 0, 1)) }}{{ strtoupper(substr(auth()->user()->lname ?? 'S', 0, 1)) }}
            </div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name">{{ auth()->user()->fname ?? 'User' }} {{ auth()->user()->lname ?? '' }}</div>
                <div class="sidebar-user-role">{{ ucfirst(auth()->user()->role ?? 'Student') }}</div>
            </div>
        </div>
        <a href="{{ route('logout') }}" class="btn btn-sm" style="width:100%; margin-top:12px; background:var(--danger); color:#fff; border:none; justify-content:center; text-decoration:none; font-weight:600;" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" style="margin-right:6px;"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            Sign Out
        </a>
        <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display:none;">@csrf</form>
    </div>
</aside>
