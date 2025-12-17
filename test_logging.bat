#!/bin/bash

# Test script for activity logging

cd "p:\\Estudo\\squagi-app"

# Create a test user and check logs
php artisan tinker << 'EOF'
$user = App\Models\User::create([
    'first_name' => 'Debug',
    'last_name' => 'User',
    'email' => 'debug-' . time() . '@test.com',
    'phone' => '11911111111',
    'password' => bcrypt('test'),
    'role' => 'user',
]);

dd($user->id);

$logs = App\Models\ActivityLog::latest()->limit(5)->get();
dd($logs->toArray());
EOF
