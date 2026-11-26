<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();

            // Allow inactive STUDENTS to log in (read-only/view mode)
            // Block inactive non-student accounts
            if ($user->status === 'inactive' && $user->role !== 'student') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                ActivityLogService::logLogin($credentials['email'], false);

                return back()->withErrors([
                    'email' => 'This account has been deactivated. Please contact the administrator.',
                ])->onlyInput('email');
            }
            
            // Log successful login
            ActivityLogService::logLogin($credentials['email'], true);

            // Redirect based on role
            if ($user->role === 'admin') {
                return redirect()->route('admin.dashboard');
            } elseif ($user->role === 'school_coordinator') {
                return redirect()->route('school-coordinator.dashboard');
            } elseif ($user->role === 'coordinator' || $user->role === 'supervisor') {
                if ($user->role === 'supervisor') {
                    $user->update(['role' => 'coordinator']);
                }
                return redirect()->route('coordinator.dashboard');
            } elseif ($user->role === 'student') {
                return redirect()->route('student.dashboard');
            }
        }

        // Check if email exists to provide specific error
        $user = User::where('email', $credentials['email'])->first();
        
        if (!$user) {
            // Log failed login - email not found
            ActivityLogService::logLogin($credentials['email'], false);
            
            return back()->withErrors([
                'email' => 'Email address not found in our records.',
            ])->onlyInput('email');
        }
        
        // Log failed login - wrong password
        ActivityLogService::logLogin($credentials['email'], false);
        
        return back()->withErrors([
            'password' => 'The password you entered is incorrect.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        // Log logout before clearing auth
        ActivityLogService::logLogout();
        
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
