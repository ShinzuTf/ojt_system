<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * Show the profile page for any role (student, coordinator, school_coordinator)
     */
    public function show()
    {
        $user = Auth::user()->load('ojtInfo');
        return view('profile.show', compact('user'));
    }

    /**
     * Update basic profile info (name, email, and role-specific fields)
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $rules = [
            'fname'  => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z\s\-\']+$/'],
            'mname'  => ['nullable', 'string', 'max:100', 'regex:/^[a-zA-Z\s\-\']+$/'],
            'lname'  => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z\s\-\']+$/'],
            'suffix' => ['nullable', 'string', 'max:20'],
            'email'  => ['required', 'email', Rule::unique('users')->ignore($user->id)],
        ];

        // Students can select or update their course
        if ($user->role === 'student') {
            $rules['course'] = ['nullable', 'string', 'in:BSCS,BSIT,CS,IT'];
        }

        // Coordinators and supervisors can update company name
        if (in_array($user->role, ['coordinator', 'supervisor'])) {
            $rules['company_name'] = ['nullable', 'string', 'max:255'];
        }

        $validated = $request->validate($rules);

        $updateData = [
            'fname'  => trim($validated['fname']),
            'mname'  => trim($validated['mname'] ?? '') ?: null,
            'lname'  => trim($validated['lname']),
            'suffix' => trim($validated['suffix'] ?? '') ?: null,
            'email'  => strtolower($validated['email']),
        ];

        if (isset($validated['company_name'])) {
            $updateData['company_name'] = trim($validated['company_name']) ?: null;
        }

        if ($user->role === 'student' && !empty($validated['course'])) {
            $course = in_array($validated['course'], ['BSCS', 'CS']) ? 'BSCS' : 'BSIT';
            $requiredHours = ($course === 'BSCS') ? 240 : 720;
            $updateData['course'] = $course;

            \App\Models\OjtInfo::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'student_number' => $user->student_number,
                    'course'         => $course,
                    'required_hours' => $requiredHours,
                ]
            );

            \App\Models\OjtPlacement::where('student_id', $user->id)
                ->where('status', 'active')
                ->update(['total_required_hours' => $requiredHours]);
        }

        $user->update($updateData);

        return back()->with('success', 'Profile updated successfully.');
    }

    /**
     * Update password
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password'      => ['required', 'string'],
            'new_password'          => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'The current password you entered is incorrect.'])->withInput();
        }

        $user->update([
            'password'             => Hash::make($request->new_password),
            'must_change_password' => false,
        ]);

        return back()->with('success', 'Password changed successfully.');
    }
}
