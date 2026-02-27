<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\ServiceLogo;

$logo = ServiceLogo::find(5);
echo "Service Logo ID 5:\n";
echo "reference_file_path type: " . gettype($logo->reference_file_path) . "\n";
echo "reference_file_path value: " . var_export($logo->reference_file_path, true) . "\n";
echo "reference_file_path is null: " . (is_null($logo->reference_file_path) ? 'YES' : 'NO') . "\n";
echo "reference_file_path is empty: " . (empty($logo->reference_file_path) ? 'YES' : 'NO') . "\n";
