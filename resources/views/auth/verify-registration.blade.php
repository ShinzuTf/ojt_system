@extends('layouts.auth')

@section('title', 'Verify Registration Code')

@section('content')
<div class="auth-wrapper">
    <div class="auth-card">
        {{-- Logo & Title --}}
        <div class="auth-logo">
            <img src="{{ asset('images/philcst_logo.png') }}" alt="PHILCST Logo">
            <h1>Email Verification</h1>
            <p>We've sent a 6-digit verification code to</p>
            <p style="font-weight: 600; color: #4338ca; margin-top: -6px;">{{ $email ?? 'your email' }}</p>
        </div>

        @if (session('status'))
            <div class="alert alert-success" role="alert" style="background-color: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 0.9rem;">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert" style="background-color: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 0.9rem;">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        {{-- Verification Form --}}
        <form class="auth-form" method="POST" action="{{ route('register.verify') }}">
            @csrf

            <div class="form-group">
                <label class="form-label" for="code" style="text-align: center; display: block; font-weight: 600;">
                    Enter 6-Digit Code
                </label>
                <input 
                    type="text" 
                    id="code" 
                    name="code" 
                    class="form-input {{ $errors->has('code') ? 'input-error' : '' }}" 
                    placeholder="------" 
                    maxlength="6"
                    pattern="[0-9]{6}"
                    value="{{ old('code') }}" 
                    required
                    autofocus
                    autocomplete="one-time-code"
                    style="text-align: center; font-size: 1.5rem; letter-spacing: 12px; font-weight: 700; height: 52px;"
                >
                @error('code')
                    <span class="form-error" style="text-align: center; display: block;">{{ $message }}</span>
                @enderror
                <p style="font-size: 0.78rem; color: #64748b; text-align: center; margin-top: 6px;">
                    Code expires in 15 minutes. Check your inbox or spam/junk folder.
                </p>
            </div>

            <div class="form-actions" style="margin-top: 15px;">
                <button type="submit" class="btn btn-primary" style="width: 100%; height: 44px; font-size: 1rem; display: flex; align-items: center; justify-content: center; gap: 8px;">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Verify & Create Account
                </button>
            </div>
        </form>

        {{-- Resend Code Form --}}
        <div style="margin-top: 20px; text-align: center; padding-top: 15px; border-top: 1px solid #e2e8f0;">
            <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 8px;">
                Didn't get the code?
            </p>
            <form method="POST" action="{{ route('register.resend') }}" style="display: inline;">
                @csrf
                <button type="submit" class="btn btn-link" style="background: none; border: none; color: #4f46e5; font-weight: 600; cursor: pointer; text-decoration: underline; font-size: 0.85rem; padding: 0;">
                    Resend Verification Code
                </button>
            </form>
        </div>

        {{-- Cancel / Back link --}}
        <div class="auth-link" style="margin-top: 16px; text-align: center;">
            <a href="{{ route('register.cancel') }}" style="color: #64748b; font-size: 0.85rem; text-decoration: none;">
                &larr; Cancel and register with different details
            </a>
        </div>
    </div>
</div>
@endsection

