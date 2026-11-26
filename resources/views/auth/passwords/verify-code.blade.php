@extends('layouts.auth')

@section('title', 'Verify Reset Code')

@section('content')
<div class="auth-wrapper">
    <div class="auth-card">
        {{-- Logo & Title --}}
        <div class="auth-logo">
            <img src="{{ asset('images/philcst_logo.png') }}" alt="PHILCST Logo">
            <h1>Verify Reset Code</h1>
            <p>Enter the 6-digit code sent to your email</p>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        {{-- Verify Code Form --}}
        <form class="auth-form" method="POST" action="{{ route('password.verify-code') }}">
            @csrf

            <input type="hidden" name="email" value="{{ old('email', request('email', '')) }}">

            <div class="form-group">
                <label class="form-label" for="code">Reset Code</label>
                <input 
                    type="text" 
                    id="code" 
                    name="code" 
                    class="form-input {{ $errors->has('code') ? 'input-error' : '' }}" 
                    placeholder="Enter 6-digit code" 
                    maxlength="6"
                    pattern="[0-9]{6}"
                    value="{{ old('code') }}" 
                    required
                    autofocus
                    style="text-align: center; font-size: 1.2rem; letter-spacing: 8px; font-weight: 600;"
                >
                @error('code')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-actions" style="margin-top: 10px;">
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Verify Code
                </button>
            </div>
        </form>

        <div class="auth-link" style="margin-top: 20px;">
            <p style="font-size: 0.85rem; color: var(--gray-600); margin-bottom: 12px;">
                Didn't receive the code? 
                <a href="{{ route('password.request') }}" style="color: var(--purple-600); font-weight: 600;">Request a new one</a>
            </p>
            Remember your password? <a href="{{ route('login') }}">Sign In</a>
        </div>
    </div>
</div>
@endsection
