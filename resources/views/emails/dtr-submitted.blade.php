<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; background:#f4f4f4; margin:0; padding:0; }
        .container { max-width:600px; margin:30px auto; background:#fff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08); }
        .header { background:linear-gradient(135deg,#4c1d95,#6d28d9); color:#fff; padding:28px 32px; }
        .header h1 { margin:0; font-size:1.3rem; }
        .header p { margin:6px 0 0; font-size:0.85rem; opacity:0.85; }
        .body { padding:28px 32px; color:#374151; }
        .info-box { background:#f9fafb; border:1px solid #e5e7eb; border-radius:8px; padding:16px 20px; margin:18px 0; }
        .info-row { display:flex; justify-content:space-between; margin-bottom:8px; font-size:0.9rem; }
        .info-row:last-child { margin-bottom:0; }
        .label { color:#6b7280; }
        .value { font-weight:600; color:#111827; }
        .btn { display:inline-block; margin-top:20px; padding:12px 28px; background:#6d28d9; color:#fff; text-decoration:none; border-radius:8px; font-weight:600; font-size:0.9rem; }
        .footer { background:#f9fafb; padding:16px 32px; font-size:0.78rem; color:#9ca3af; border-top:1px solid #e5e7eb; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>DTR Entry Submitted</h1>
        <p>Philippine College of Science and Technology — OJT System</p>
    </div>
    <div class="body">
        <p>Hi <strong>{{ $coordinatorName }}</strong>,</p>
        <p>A student has submitted a Daily Time Record entry that requires your approval.</p>

        <div class="info-box">
            <div class="info-row">
                <span class="label">Student</span>
                <span class="value">{{ $studentName }}</span>
            </div>
            <div class="info-row">
                <span class="label">Entry</span>
                <span class="value">{{ $slotLabel }}</span>
            </div>
            <div class="info-row">
                <span class="label">Time</span>
                <span class="value">{{ $timeValue }}</span>
            </div>
            <div class="info-row">
                <span class="label">Date</span>
                <span class="value">{{ $dtr->dtr_date ? \Carbon\Carbon::parse($dtr->dtr_date)->format('F d, Y') : now()->format('F d, Y') }}</span>
            </div>
        </div>

        <p>Please log in to review and approve or reject this DTR entry.</p>
        <a href="{{ $approveUrl }}" class="btn">View DTR</a>
    </div>
    <div class="footer">
        This is an automated notification from the PHILCST OJT System. Do not reply to this email.
    </div>
</div>
</body>
</html>

