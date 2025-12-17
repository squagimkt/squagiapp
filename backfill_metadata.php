<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\ActivityLog;
use App\Models\ActivityLogMeta;
use App\Models\User;
use App\Models\Invoice;
use App\Models\Expense;
use App\Models\Lead;
use App\Models\Estimate;

echo "=== POPULATING RETROACTIVE METADATA ===\n\n";

// Get all logs without metadata
$logsWithoutMeta = ActivityLog::where('model_type', 'User')
    ->whereDoesntHave('meta')
    ->get();

echo "Found " . count($logsWithoutMeta) . " User logs without metadata\n\n";

foreach ($logsWithoutMeta as $log) {
    echo "Processing log ID {$log->id} (Action: {$log->action}, Model ID: {$log->model_id})...\n";
    
    // Try to find the model
    $model = User::find($log->model_id);
    
    if ($model) {
        echo "  ✓ Model found: " . $model->first_name . " " . $model->last_name . "\n";
        
        // Create metadata
        $metadata = [
            'user_id' => $model->id,
            'user_name' => trim($model->first_name . ' ' . $model->last_name),
            'user_email' => $model->email,
            'user_phone' => $model->phone ?? 'Não informado',
        ];
        
        if ($log->action === 'delete') {
            $metadata['deleted_id'] = $metadata['user_id'];
            $metadata['deleted_name'] = $metadata['user_name'];
            $metadata['deleted_email'] = $metadata['user_email'];
            $metadata['deleted_phone'] = $metadata['user_phone'];
        } elseif ($log->action === 'created') {
            $metadata['created_user_id'] = $metadata['user_id'];
            $metadata['created_user_name'] = $metadata['user_name'];
            $metadata['created_email'] = $metadata['user_email'];
            $metadata['created_phone'] = $metadata['user_phone'];
        }
        
        foreach ($metadata as $key => $value) {
            ActivityLogMeta::create([
                'activity_log_id' => $log->id,
                'key' => $key,
                'value' => $value,
            ]);
        }
        
        echo "  ✓ Metadata stored: " . count($metadata) . " fields\n";
    } else {
        echo "  ✗ Model not found (deleted user)\n";
    }
}

echo "\n=== Done! ===\n";

// Verify
$logsNow = ActivityLog::where('model_type', 'User')->with('meta')->get();
echo "\nVerifying results:\n";
foreach ($logsNow as $log) {
    echo "Log ID {$log->id}: " . count($log->meta) . " metadata records\n";
}
