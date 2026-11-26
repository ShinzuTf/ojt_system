<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your OJT System Account Credentials</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            line-height: 1.6;
            color: #334155;
            background-color: #f1f5f9;
            padding: 20px 10px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
            border: 1px solid #e2e8f0;
        }
        .header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: #ffffff;
            padding: 32px 24px;
            text-align: center;
        }
        .header h1 {
            font-size: 22px;
            font-weight: 800;
            margin-bottom: 6px;
            letter-spacing: 0.3px;
        }
        .header p {
            font-size: 13px;
            color: #e0e7ff;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }
        .content {
            padding: 32px 28px;
        }
        .greeting {
            font-size: 16px;
            margin-bottom: 16px;
            color: #1e293b;
        }
        .greeting strong {
            color: #4f46e5;
        }
        .intro-text {
            font-size: 14px;
            color: #475569;
            margin-bottom: 24px;
            line-height: 1.6;
        }
        .credentials-card {
            background-color: #f8fafc;
            border: 1.5px solid #cbd5e1;
            border-left: 5px solid #4f46e5;
            border-radius: 8px;
            padding: 20px 22px;
            margin: 24px 0;
        }
        .credentials-title {
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .credential-row {
            margin-bottom: 14px;
        }
        .credential-row:last-child {
            margin-bottom: 0;
        }
        .credential-label {
            font-weight: 600;
            color: #64748b;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
            display: block;
        }
        .credential-value {
            background-color: #ffffff;
            padding: 10px 14px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            font-family: 'Consolas', 'Courier New', monospace;
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
            word-break: break-all;
        }
        .portal-url-value {
            background-color: #ffffff;
            padding: 10px 14px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            font-size: 13px;
            font-weight: 600;
            color: #4f46e5;
            word-break: break-all;
        }
        .button-container {
            text-align: center;
            margin: 28px 0;
        }
        .cta-button {
            display: inline-block;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: #ffffff !important;
            padding: 14px 34px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 15px;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
        }
        .direct-link {
            text-align: center;
            font-size: 12px;
            color: #64748b;
            margin-top: -12px;
            margin-bottom: 24px;
            word-break: break-all;
        }
        .direct-link a {
            color: #4f46e5;
            text-decoration: underline;
        }
        .features-box {
            background-color: #f1f5f9;
            border-radius: 8px;
            padding: 16px 20px;
            margin-bottom: 22px;
            font-size: 13px;
            color: #334155;
        }
        .features-box h4 {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        .features-box ul {
            padding-left: 20px;
            margin: 0;
        }
        .features-box li {
            margin-bottom: 6px;
        }
        .features-box li:last-child {
            margin-bottom: 0;
        }
        .important-note {
            background-color: #fffbeb;
            border-left: 4px solid #f59e0b;
            padding: 14px 18px;
            border-radius: 6px;
            margin: 22px 0;
            font-size: 12.5px;
            color: #92400e;
        }
        .important-note strong {
            display: block;
            margin-bottom: 4px;
            font-size: 13px;
        }
        .footer {
            border-top: 1px solid #e2e8f0;
            padding: 20px;
            text-align: center;
            color: #94a3b8;
            font-size: 12px;
            background-color: #f8fafc;
        }
        .footer p {
            margin: 4px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        {{-- Header Banner --}}
        <div class="header">
            <h1>PHILCST CCS OJT SYSTEM</h1>
            <p>Company Coordinator / Supervisor Account Created</p>
        </div>

        {{-- Main Content --}}
        <div class="content">
            <p class="greeting">Hello <strong>{{ $coordinatorName }}</strong>,</p>

            <p class="intro-text">
                Your company coordinator account has been successfully set up in the <strong>PHILCST College of Computer Studies OJT Management System</strong>@if(!empty($companyName)) for <strong>{{ $companyName }}</strong>@endif. You can now access the portal to monitor, verify, and evaluate student trainees assigned to your organization.
            </p>

            {{-- Credentials Box --}}
            <div class="credentials-card">
                <div class="credentials-title">
                    🔑 Your Official Login Credentials
                </div>

                <div class="credential-row">
                    <span class="credential-label">Username / Registered Email:</span>
                    <div class="credential-value">{{ $username }}</div>
                </div>

                <div class="credential-row">
                    <span class="credential-label">Temporary Password:</span>
                    <div class="credential-value">{{ $password }}</div>
                </div>

                <div class="credential-row">
                    <span class="credential-label">OJT System Portal Link:</span>
                    <div class="portal-url-value">
                        <a href="{{ $loginUrl }}" target="_blank" style="color:#4f46e5; text-decoration:none;">{{ $loginUrl }}</a>
                    </div>
                </div>
            </div>

            {{-- Action Button --}}
            <div class="button-container">
                <a href="{{ $loginUrl }}" target="_blank" class="cta-button">
                    👉 Click Here to Log In to the OJT System
                </a>
            </div>

            <div class="direct-link">
                Or copy and paste this URL into your browser:<br>
                <a href="{{ $loginUrl }}" target="_blank">{{ $loginUrl }}</a>
            </div>

            {{-- Portal Features --}}
            <div class="features-box">
                <h4>What you can do in your Coordinator Portal:</h4>
                <ul>
                    <li><strong>Daily Time Records (DTR):</strong> Review, verify, or reject student trainee clock-in and clock-out logs.</li>
                    <li><strong>Progress Reports:</strong> Review and endorse submitted weekly and monthly student accomplishment reports.</li>
                    <li><strong>Student Evaluations:</strong> Complete the official OJT performance evaluation and rating for your trainees.</li>
                </ul>
            </div>

            {{-- Security Notice --}}
            <div class="important-note">
                <strong>⚠️ Security Reminders:</strong>
                <ul style="padding-left: 18px; margin: 0;">
                    <li>Please change your password immediately upon your first successful login.</li>
                    <li>Keep your login credentials strictly confidential and do not share them.</li>
                    <li>This is an automated system message. Do not reply directly to this email.</li>
                </ul>
            </div>
        </div>

        {{-- Footer --}}
        <div class="footer">
            <p><strong>Philippine College of Science and Technology</strong></p>
            <p>College of Computer Studies — On-the-Job Training Management Office</p>
            <p>&copy; {{ date('Y') }} PHILCST CCS OJT System. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
