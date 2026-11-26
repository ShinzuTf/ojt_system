<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\OjtInfo;
use App\Models\User;
use App\Services\StudentWhitelistService;
use App\Services\TemplateAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

class RegisterController extends Controller
{
    public function checkStudent(Request $request)
    {
        // Privacy protection: Do not expose or auto-fill student name/course before form submission.
        return response()->json([
            'whitelisted' => false,
            'privacy'     => true,
        ]);
    }

    public function showRegistrationForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate(
            [
                'fname'                 => 'required|string|max:100|regex:/^[a-zA-Z\s\-\']+$/',
                'mname'                 => 'nullable|string|max:100|regex:/^[a-zA-Z\s\-\']*$/',
                'lname'                 => 'required|string|max:100|regex:/^[a-zA-Z\s\-\']+$/',
                'suffix'                => 'nullable|string|max:10|regex:/^[a-zA-Z\.]*$/',
                'student_number'        => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-\s]+$/', 'unique:users,student_number'],
                'course'                => ['required', 'string', 'in:BSCS,BSIT,CS,IT'],
                'email'                 => 'required|email|unique:users,email|regex:/^[a-zA-Z0-9._%+-]+@gmail\.com$/',
                'password'              => 'required|string|min:8|confirmed',
            ],
            [
                'fname.regex'           => 'First name can only contain letters, spaces, hyphens, and apostrophes.',
                'mname.regex'           => 'Middle name can only contain letters, spaces, hyphens, and apostrophes.',
                'lname.regex'           => 'Last name can only contain letters, spaces, hyphens, and apostrophes.',
                'suffix.regex'          => 'Suffix can only contain letters and periods.',
                'student_number.regex'  => 'Student number can only contain letters, numbers, spaces, and hyphens.',
                'student_number.unique' => 'A user is already registered with this student number.',
                'course.required'       => 'Please select your course.',
                'course.in'             => 'Please select a valid course (BSCS or BSIT).',
                'email.regex'           => 'Only Gmail addresses (@gmail.com) are accepted.',
            ]
        );

        $studentNumber = trim($validated['student_number']);
        $whitelistService = app(StudentWhitelistService::class);

        $verification = $whitelistService->verifyStudentIdentity(
            $studentNumber,
            $validated['fname'],
            $validated['lname'],
            $validated['course'],
            $validated['mname'] ?? null
        );

        if (!$verification['valid']) {
            if ($verification['field'] === 'student_number') {
                return back()->withInput()->withErrors([
                    'student_number' => $verification['message'],
                ]);
            }

            if ($verification['field'] === 'name') {
                return back()->withInput()->withErrors([
                    'fname' => $verification['message'],
                    'lname' => 'Please make sure your First Name and Last Name match your Student Number.',
                ]);
            }

            return back()->withInput()->withErrors([
                'course' => $verification['message'],
            ]);
        }

        $course = $verification['course'];

        // Generate 6-digit verification code
        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Store pending registration data in session
        session([
            'pending_registration' => [
                'data' => [
                    'student_number' => $studentNumber,
                    'fname'          => $validated['fname'],
                    'mname'          => $validated['mname'] ?? null,
                    'lname'          => $validated['lname'],
                    'suffix'         => $validated['suffix'] ?? null,
                    'course'         => $course,
                    'email'          => $validated['email'],
                    'password'       => Hash::make($validated['password']),
                ],
                'code'       => (string)$code,
                'expires_at' => now()->addMinutes(15)->timestamp,
            ]
        ]);

        // Send email with verification code using PHPMailer with SSL bypass
        $sent = $this->sendVerificationEmail($validated['email'], $validated['fname'], $code);
        if (!$sent) {
            return back()->withInput()->withErrors([
                'email' => 'Failed to send verification email. Please check your Gmail address or try again later.',
            ]);
        }

        return redirect()->route('register.verify-form')->with('status', 'A 6-digit verification code has been sent to ' . $validated['email'] . '. Please enter it below.');
    }

    public function showVerifyForm()
    {
        if (!session()->has('pending_registration')) {
            return redirect()->route('register')->withErrors(['error' => 'No pending registration session found. Please fill out the registration form again.']);
        }

        $email = session('pending_registration.data.email');
        return view('auth.verify-registration', compact('email'));
    }

    public function verifyCode(Request $request)
    {
        if (!session()->has('pending_registration')) {
            return redirect()->route('register')->withErrors(['error' => 'Registration session expired. Please register again.']);
        }

        $pending = session('pending_registration');

        if (now()->timestamp > $pending['expires_at']) {
            session()->forget('pending_registration');
            return redirect()->route('register')->withErrors(['error' => 'Verification code expired. Please register again.']);
        }

        $request->validate([
            'code' => 'required|string|size:6',
        ], [
            'code.required' => 'Please enter the 6-digit verification code.',
            'code.size'     => 'The verification code must be exactly 6 digits.',
        ]);

        if (trim($request->code) !== (string)$pending['code']) {
            return back()->withErrors(['code' => 'The verification code entered is incorrect.']);
        }

        $data = $pending['data'];

        // Guard against duplicate user in case of double submissions
        if (User::where('email', $data['email'])->orWhere('student_number', $data['student_number'])->exists()) {
            session()->forget('pending_registration');
            return redirect()->route('login')->with('info', 'An account with this email or student number already exists. Please log in.');
        }

        $requiredHours = ($data['course'] === 'BSCS') ? 240 : 720;

        $user = User::create([
            'student_number'    => $data['student_number'],
            'fname'             => $data['fname'],
            'mname'             => $data['mname'],
            'lname'             => $data['lname'],
            'suffix'            => $data['suffix'],
            'course'            => $data['course'],
            'email'             => $data['email'],
            'password'          => $data['password'],
            'role'              => 'student',
            'status'            => 'active',
            'email_verified_at' => now(),
        ]);

        $currentTerm = \App\Services\AcademicTermService::getCurrentTerm();

        // Automatically initialize student's OJT info with the assigned hours and active batch term
        OjtInfo::create([
            'user_id'        => $user->id,
            'student_number' => $data['student_number'],
            'course'         => $data['course'],
            'school_year'    => $currentTerm->school_year,
            'semester'       => $currentTerm->semester,
            'required_hours' => $requiredHours,
            'rendered_hours' => 0,
            'ojt_status'     => 'pending',
        ]);

        // Auto-assign templates
        try {
            TemplateAssignmentService::assignRequiredTemplatesForStudent($user);
        } catch (\Throwable $e) {
            // Non-blocking if templates are not yet seeded
        }

        session()->forget('pending_registration');

        Auth::login($user);

        return redirect()->route('student.dashboard')->with('success', 'Your email has been verified and your account is ready!');
    }

    public function resendCode()
    {
        if (!session()->has('pending_registration')) {
            return redirect()->route('register')->withErrors(['error' => 'Registration session expired. Please register again.']);
        }

        $pending = session('pending_registration');
        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $pending['code'] = (string)$code;
        $pending['expires_at'] = now()->addMinutes(15)->timestamp;
        session(['pending_registration' => $pending]);

        $email = $pending['data']['email'];
        $fname = $pending['data']['fname'];

        $sent = $this->sendVerificationEmail($email, $fname, $code);
        if (!$sent) {
            return back()->withErrors(['error' => 'Failed to send new code. Please check your connection and try again.']);
        }

        return back()->with('status', 'A new 6-digit verification code has been sent to ' . $email . '.');
    }

    public function cancelRegistration()
    {
        session()->forget('pending_registration');
        return redirect()->route('register');
    }

    /**
     * Send email using PHPMailer with SSL options for maximum compatibility on shared hosting.
     * Falls back to Laravel Mail facade if needed.
     */
    protected function sendVerificationEmail(string $recipientEmail, string $recipientName, string $code): bool
    {
        $appName = config('app.name', 'PHILCST CCS OJT System');
        $subject = 'Account Verification Code - ' . $appName;

        $htmlBody = "
            <div style='font-family: Arial, sans-serif; max-width: 500px; margin: 0 auto; padding: 24px; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff;'>
                <div style='text-align: center; margin-bottom: 20px;'>
                    <h2 style='color: #4f46e5; margin: 0 0 6px 0; font-size: 22px;'>Email Verification</h2>
                    <p style='color: #64748b; font-size: 14px; margin: 0;'>PHILCST CCS OJT System</p>
                </div>
                <p style='color: #334155; font-size: 15px;'>Hello <strong>" . htmlspecialchars($recipientName) . "</strong>,</p>
                <p style='color: #334155; font-size: 14px; line-height: 1.5;'>Thank you for registering to the <strong>" . htmlspecialchars($appName) . "</strong>. Please enter the 6-digit verification code below to verify your account:</p>
                <div style='background: #f8fafc; border: 2px dashed #6366f1; padding: 18px; border-radius: 10px; text-align: center; font-size: 32px; font-weight: bold; letter-spacing: 10px; color: #312e81; margin: 24px 0;'>
                    " . htmlspecialchars($code) . "
                </div>
                <p style='color: #64748b; font-size: 13px; line-height: 1.4;'>This verification code will expire in <strong>15 minutes</strong>.<br>If you did not attempt to register an account, you can safely ignore this email.</p>
                <hr style='border: none; border-top: 1px solid #f1f5f9; margin: 24px 0;' />
                <p style='color: #94a3b8; font-size: 11px; text-align: center; margin: 0;'>College of Computer Studies &bull; Philippine College of Science and Technology</p>
            </div>
        ";

        $plainBody = "Hello " . $recipientName . ",\n\n" .
            "Thank you for registering to the " . $appName . ".\n\n" .
            "Your 6-digit verification code is:\n\n" .
            "    " . $code . "\n\n" .
            "This code will expire in 15 minutes.\n\n" .
            "Regards,\n" . $appName;

        // 1. Try PHPMailer with explicit SMTP settings and SSL bypass
        try {
            if (class_exists(PHPMailer::class)) {
                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->SMTPDebug = 0;

                $host        = config('mail.mailers.smtp.host') ?: env('MAIL_HOST', 'smtp.gmail.com');
                $port        = (int) (config('mail.mailers.smtp.port') ?: env('MAIL_PORT', 465));
                $smtpUser    = config('mail.mailers.smtp.username') ?: env('MAIL_USERNAME');
                $smtpPass    = config('mail.mailers.smtp.password') ?: env('MAIL_PASSWORD');
                $fromAddress = config('mail.from.address') ?: env('MAIL_FROM_ADDRESS', $smtpUser);
                $fromName    = config('mail.from.name') ?: env('MAIL_FROM_NAME', $appName);

                $mail->Host       = $host;
                $mail->SMTPAuth   = true;
                $mail->Username   = $smtpUser;
                $mail->Password   = $smtpPass;
                $mail->CharSet    = 'UTF-8';

                if ($port === 465 || env('MAIL_SCHEME') === 'smtps') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                } else {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                }
                $mail->Port = $port;
                $mail->Timeout = 12;

                // Essential SSL options for Hostinger/cPanel shared environment
                $mail->SMTPOptions = [
                    'ssl' => [
                        'verify_peer'       => false,
                        'verify_peer_name'  => false,
                        'allow_self_signed' => true,
                    ],
                ];

                $mail->setFrom($fromAddress, $fromName);
                $mail->addAddress($recipientEmail, $recipientName);
                $mail->Subject = $subject;
                $mail->isHTML(true);
                $mail->Body    = $htmlBody;
                $mail->AltBody = $plainBody;

                $mail->send();
                \Log::info('Registration verification email successfully sent via PHPMailer', ['email' => $recipientEmail]);
                return true;
            }
        } catch (\Throwable $e) {
            \Log::warning('PHPMailer sending failed, trying Laravel Mail fallback', [
                'email' => $recipientEmail,
                'error' => $e->getMessage(),
            ]);
        }

        // 2. Fallback to Laravel Mail facade
        try {
            Mail::html($htmlBody, function ($message) use ($recipientEmail, $recipientName, $subject) {
                $message->to($recipientEmail, $recipientName)->subject($subject);
            });
            \Log::info('Registration verification email successfully sent via Laravel Mail fallback', ['email' => $recipientEmail]);
            return true;
        } catch (\Throwable $e) {
            \Log::error('All email drivers failed to send registration verification code', [
                'email' => $recipientEmail,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
