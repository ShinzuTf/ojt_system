<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\PasswordResetCode;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;

class ForgotPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset emails and
    | includes a trait which assists in sending these notifications from
    | your application to your users. Feel free to explore this trait.
    |
    */

    public function showLinkRequestForm()
    {
        return view('auth.passwords.email');
    }

    public function sendResetCode(Request $request)
    {
        $request->validate(['email' => 'required|email|exists:users,email']);

        try {
            // Delete any existing codes for this email
            PasswordResetCode::where('email', $request->email)->delete();

            // Generate a 6-digit code
            $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            // Create password reset code
            $resetCode = PasswordResetCode::create([
                'email' => $request->email,
                'code' => $code,
                'expires_at' => now()->addMinutes(15),
            ]);

            // Log for debugging
            \Log::info('Password reset code created', [
                'email' => $request->email,
                'code' => $code,
                'reset_code_id' => $resetCode->id
            ]);

            // Send email with code
            $user = User::where('email', $request->email)->first();
            $appName = config('app.name', 'OJT System');
            
            Mail::raw(
                "Hello " . ($user->fname ?? 'User') . ",\n\n" .
                "You requested to reset your password.\n\n" .
                "Your password reset code is:\n\n" .
                "    " . $code . "\n\n" .
                "This code will expire in 15 minutes.\n\n" .
                "If you didn't request this, please ignore this email.\n\n" .
                "Thanks,\n" . $appName,
                function ($message) use ($request) {
                    $message->to($request->email)
                            ->subject('Your Password Reset Code');
                }
            );

            \Log::info('Email sent successfully', ['email' => $request->email]);

            return redirect()->route('password.verify-code-form', ['email' => $request->email])->with('status', 'A password reset code has been sent to your email. It expires in 15 minutes.');
        } catch (\Exception $e) {
            \Log::error('Password reset code error', [
                'email' => $request->email,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return back()->withErrors(['email' => 'Error: ' . $e->getMessage()]);
        }
    }

    public function showVerifyCodeForm()
    {
        return view('auth.passwords.verify-code');
    }

    public function verifyCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'code' => 'required|string|size:6',
        ]);

        $resetCode = PasswordResetCode::where('email', $request->email)
            ->where('code', $request->code)
            ->first();

        if (!$resetCode) {
            return back()->withErrors(['code' => 'Invalid reset code.']);
        }

        if ($resetCode->isExpired()) {
            $resetCode->delete();
            return back()->withErrors(['code' => 'Reset code has expired. Please request a new one.']);
        }

        // Code is valid, redirect to reset password with email in session
        session(['reset_email' => $request->email, 'reset_code_verified' => true]);
        $resetCode->delete();

        return redirect()->route('password.reset.form');
    }

    public function showResetForm()
    {
        if (!session('reset_code_verified')) {
            return redirect()->route('password.request');
        }

        return view('auth.passwords.reset-after-code', [
            'email' => session('reset_email'),
        ]);
    }

    public function resetPassword(Request $request)
    {
        if (!session('reset_code_verified')) {
            return redirect()->route('password.request');
        }

        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::where('email', session('reset_email'))->first();

        if (!$user) {
            return back()->withErrors(['email' => 'User not found.']);
        }

        $user->update(['password' => bcrypt($request->password)]);

        // Clear session
        session()->forget(['reset_email', 'reset_code_verified']);

        return redirect()->route('login')->with('status', 'Password reset successfully. Please login with your new password.');
    }
}
