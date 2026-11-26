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
echo "ALL SUPERVISOR & COORDINATOR ACCOUNTS\n";
echo "===============================================\n\n";

// Get supervisors
$supervisors = User::where('role', 'supervisor')
    ->orderBy('lname')
    ->orderBy('fname')
    ->get();

echo "SUPERVISORS (" . $supervisors->count() . ")\n";
echo "------------------------------------\n";
if ($supervisors->isEmpty()) {
    echo "No supervisors found.\n";
} else {
    echo "ID | Name | Email | Company | Status\n";
    echo str_repeat("-", 100) . "\n";
    foreach ($supervisors as $supervisor) {
        echo $supervisor->id . " | " 
            . $supervisor->fname . " " . $supervisor->lname . " | " 
            . $supervisor->email . " | " 
            . ($supervisor->company_name ?? 'N/A') . " | " 
            . ($supervisor->status ?? 'N/A') . "\n";
    }
}

echo "\n\nCOORDINATORS (" . User::where('role', 'coordinator')->count() . ")\n";
echo "------------------------------------\n";

// Get coordinators
$coordinators = User::where('role', 'coordinator')
    ->orderBy('lname')
    ->orderBy('fname')
    ->get();

if ($coordinators->isEmpty()) {
    echo "No coordinators found.\n";
} else {
    echo "ID | Name | Email | Status\n";
    echo str_repeat("-", 100) . "\n";
    foreach ($coordinators as $coordinator) {
        echo $coordinator->id . " | " 
            . $coordinator->fname . " " . $coordinator->lname . " | " 
            . $coordinator->email . " | " 
            . ($coordinator->status ?? 'N/A') . "\n";
    }
}

echo "\n";
