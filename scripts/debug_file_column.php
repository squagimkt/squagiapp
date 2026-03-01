<?php

require_once __DIR__ . '/../bootstrap/app.php';
require_once __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Get latest record
$records = \App\Models\ServiceArtFile::where('service_art_id', 7)
    ->orderBy('id', 'desc')
    ->limit(5)
    ->get();

echo "=== DEBUG: Last 5 service_art_files records ===\n\n";

foreach ($records as $idx => $record) {
    echo "Record #" . ($idx + 1) . ":\n";
    echo "  ID: " . $record->id . "\n";
    echo "  File column raw: " . $record->file . "\n";
    echo "  File column length: " . strlen($record->file) . " characters\n";
    echo "  Type: " . $record->type_file . "\n";
    echo "  Created: " . $record->created_at . "\n";
    
    // Try to decode
    $decoded = json_decode($record->file, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        echo "  JSON Valid: YES\n";
        echo "  Array count: " . count($decoded) . "\n";
        foreach ($decoded as $idx2 => $path) {
            echo "    [$idx2] $path\n";
        }
    } else {
        echo "  JSON Valid: NO - Error: " . json_last_error_msg() . "\n";
    }
    echo "\n";
}

// Check column type in database
echo "=== Column Type Check ===\n";
$table = \Illuminate\Support\Facades\Schema::getColumns('service_art_files');
foreach ($table as $col) {
    if ($col['name'] === 'file') {
        echo "Column: " . $col['name'] . "\n";
        echo "Type: " . $col['type'] . "\n";
        echo "Collation: " . ($col['collation'] ?? 'N/A') . "\n";
        echo "Nullable: " . ($col['nullable'] ? 'YES' : 'NO') . "\n";
        echo "Max length (if applicable): " . ($col['length'] ?? 'N/A') . "\n";
    }
}
