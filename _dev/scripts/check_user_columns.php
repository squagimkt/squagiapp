<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = \App\Models\User::first();
if ($user) {
    echo "User columns:\n";
    print_r($user->getAttributes());
    echo "\nUser fillable: \n";
    print_r($user->getFillable());
} else {
    echo "No users found\n";
}
