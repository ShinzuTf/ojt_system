{{-- Top Navigation Bar --}}
<header class="topbar">
    <div class="topbar-left">
        {{-- Mobile Sidebar Toggle --}}
        <button class="topbar-toggle" onclick="toggleSidebar()" aria-label="Toggle Sidebar">
            <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>

        {{-- Page Title / Breadcrumb --}}
        <div class="topbar-breadcrumb">
            @hasSection('page-title')
                <span class="current">@yield('page-title')</span>
            @else
                <span class="current">OJT System</span>
            @endif
        </div>
    </div>

    <div class="topbar-right">
        {{-- Logged-in user info (compact) --}}
        <div class="topbar-user-info">
            <div class="topbar-user-avatar">
                {{ strtoupper(substr(auth()->user()->fname ?? 'U', 0, 1)) }}{{ strtoupper(substr(auth()->user()->lname ?? 'S', 0, 1)) }}
            </div>
            <div class="topbar-user-name d-none d-md-block">
                {{ auth()->user()->fname ?? 'User' }} {{ auth()->user()->lname ?? '' }}
            </div>
        </div>
    </div>
</header>
