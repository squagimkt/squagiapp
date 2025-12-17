<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\ActivityLog;
use App\Models\ActivityLogMeta;
use App\Models\Invoice;

echo "=== UPDATING INVOICE METADATA WITH COMPANY INFO ===\n\n";

// Get all Invoice logs
$invoiceLogs = ActivityLog::where('model_type', 'Invoice')->get();

echo "Found " . count($invoiceLogs) . " Invoice logs\n\n";

foreach ($invoiceLogs as $log) {
    echo "Processing log ID {$log->id} (Action: {$log->action}, Model ID: {$log->model_id})...\n";
    
    // Try to find the invoice
    $invoice = Invoice::find($log->model_id);
    
    if ($invoice && $invoice->company_id) {
        echo "  ✓ Invoice found with company_id: " . $invoice->company_id . "\n";
        
        // Check if metadata already exists
        $existingCompanyId = $log->meta()->where('key', 'invoice_company_id')->first();
        $existingCompanyName = $log->meta()->where('key', 'invoice_company_name')->first();
        
        if (!$existingCompanyId) {
            ActivityLogMeta::create([
                'activity_log_id' => $log->id,
                'key' => 'invoice_company_id',
                'value' => $invoice->company_id,
            ]);
            echo "  ✓ Added invoice_company_id\n";
        } else {
            echo "  - invoice_company_id already exists\n";
        }
        
        if (!$existingCompanyName && $invoice->company) {
            ActivityLogMeta::create([
                'activity_log_id' => $log->id,
                'key' => 'invoice_company_name',
                'value' => $invoice->company->name,
            ]);
            echo "  ✓ Added invoice_company_name: " . $invoice->company->name . "\n";
        } elseif (!$existingCompanyName) {
            echo "  - Could not find company\n";
        } else {
            echo "  - invoice_company_name already exists\n";
        }
        
        // Remove old invoice_company key if it exists
        $oldKey = $log->meta()->where('key', 'invoice_company')->first();
        if ($oldKey) {
            $oldKey->delete();
            echo "  ✓ Removed old invoice_company key\n";
        }
    } else {
        echo "  ✗ Invoice not found or no company_id\n";
    }
}

echo "\n=== Done! ===\n";
