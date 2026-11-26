<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupervisorDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        if ($user && $user->role === 'supervisor') {
            $user->update(['role' => 'coordinator']);
        }

        return redirect()->route('coordinator.dashboard');
    }
}
