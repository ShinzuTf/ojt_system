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
echo "ALL STUDENT ACCOUNTS\n";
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

echo "ID | Name | Email | Student # | Course | Year\n";
echo str_repeat("-", 100) . "\n";

foreach ($students as $student) {
    echo $student->id . " | " 
        . $student->fname . " " . $student->lname . " | " 
        . $student->email . " | " 
        . ($student->student_number ?? 'N/A') . " | " 
        . ($student->course ?? 'N/A') . " | " 
        . ($student->year_level ?? 'N/A') . "\n";
}

echo "\n⚠️  NOTE: Passwords are hashed and cannot be retrieved.\n";
echo "To login for testing, you need to reset passwords using:\n";
echo "php artisan tinker\n";
echo ">>> User::where('role', 'student')->first()->update(['password' => bcrypt('temp123')])\n";
