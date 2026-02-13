<?php

$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

$user = \App\Models\User::first();
auth()->login($user);

$lead = \App\Models\Lead::first();
echo "Lead: " . $lead->id . "\n";

// Check if notes table has lead_id column
$columns = \Illuminate\Support\Facades\Schema::getColumns('notes');
echo "Columns in notes table:\n";
foreach ($columns as $col) {
    echo "- " . $col['name'] . "\n";
}

echo "\nCreating a note...\n";
$note = $lead->notes()->create([
    'description' => 'Test at ' . date('Y-m-d H:i:s'),
    'user_id' => 1,
]);

echo "Note created: ID " . $note->id . "\n";
echo "Note lead_id attribute: " . var_export($note->lead_id, true) . "\n";
echo "Note attributes: " . json_encode($note->getAttributes(), JSON_PRETTY_PRINT) . "\n";
