<?php
require 'vendor/autoload.php';

// Load Laravel application
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

use App\Models\User;

echo "===============================================\n";
echo "ALL STUDENT ACCOUNTS - EMAILS & PASSWORD RESET\n";
echo "===============================================\n\n";

$students = User::where('role', 'student')
    ->orderBy('lname')
    ->orderBy('fname')
    ->get();

if ($students->isEmpty()) {
    echo "No students found.\n";
    exit;
}

echo "Total Students: " . $students->count() . "\n\n";

// Display all emails
echo "STUDENT EMAILS:\n";
echo "---------------\n";
foreach ($students as $student) {
    echo $student->id . " | " . $student->fname . " " . $student->lname . " | " . $student->email . "\n";
}

echo "\n===============================================\n";
echo "RESETTING PASSWORDS TO TEMPORARY VALUE...\n";
echo "===============================================\n\n";

$tempPassword = 'StudentTemp2026!'; // Temporary password

foreach ($students as $student) {
    $student->password = bcrypt($tempPassword);
    $student->must_change_password = true;
    $student->save();
    echo "✓ Reset: " . $student->email . " → Temp Password: " . $tempPassword . "\n";
}

echo "\n✓ All student passwords have been reset to: " . $tempPassword . "\n";
echo "✓ Students must change password on first login.\n";
