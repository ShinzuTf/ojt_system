@extends('layouts.auth')

@section('title', 'Reset Password')

@section('content')
<div class="auth-wrapper">
    <div class="auth-card">
        {{-- Logo & Title --}}
        <div class="auth-logo">
            <img src="{{ asset('images/philcst_logo.png') }}" alt="PHILCST Logo">
            <h1>Set New Password</h1>
            <p>Create a strong password for your account</p>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        {{-- Reset Password Form --}}
        <form class="auth-form" method="POST" action="{{ route('password.reset.update') }}">
            @csrf

            <div class="form-group">
                <label class="form-label" for="password">New Password</label>
                <input
                    type="password" 
                    id="password" 
                    name="password" 
                    class="form-input {{ $errors->has('password') ? 'input-error' : '' }}" 
                    placeholder="Minimum 8 characters" 
                    required
                    minlength="8"
                >
                @error('password')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password-confirm">Confirm New Password</label>
                <input
                    type="password" 
                    id="password-confirm" 
                    name="password_confirmation" 
                    class="form-input" 
                    placeholder="Re-type password" 
                    required
                    minlength="8"
                >
            </div>

            <div class="form-actions" style="margin-top: 10px;">
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Reset Password
                </button>
            </div>
        </form>

        <div class="auth-link" style="margin-top: 20px;">
            Remember your password? <a href="{{ route('login') }}">Sign In</a>
        </div>
    </div>
</div>
@endsection
