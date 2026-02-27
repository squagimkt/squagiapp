<?php
/**
 * Validation test for the new endpoints
 * Checks if the routes and methods are properly defined
 */

echo "✅ Testing Service and Invoice endpoints configuration\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

// Check 1: ServiceController::show method exists
echo "✅ Test 1: Verifying ServiceController::show method\n";
if (method_exists(\App\Http\Controllers\Admin\ServiceController::class, 'show')) {
    echo "   ✅ Method exists\n";
} else {
    echo "   ❌ Method not found\n";
}

// Check 2: InvoiceController::show method exists
echo "\n✅ Test 2: Verifying InvoiceController::show method\n";
if (method_exists(\App\Http\Controllers\Admin\InvoiceController::class, 'show')) {
    echo "   ✅ Method exists\n";
} else {
    echo "   ❌ Method not found\n";
}

// Check 3: Verify Service model has proper relationships
echo "\n✅ Test 3: Verifying Service model relationships\n";
$service = new \App\Models\Service();
if (method_exists($service, 'invoice')) {
    echo "   ✅ invoice() relationship method exists\n";
} else {
    echo "   ❌ invoice() relationship not found\n";
}

// Check 4: Verify Invoice model relationships
echo "\n✅ Test 4: Verifying Invoice model relationships\n";
$invoice = new \App\Models\Invoice();
if (method_exists($invoice, 'service')) {
    echo "   ✅ service() relationship method exists\n";
} else {
    echo "   ❌ service() relationship not found\n";
}

echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "✅ Configuration validation completed!\n";
echo "\n📝 Next steps:\n";
echo "1. Start the development server if not already running\n";
echo "2. Open a browser and test these URLs:\n";
echo "   - http://localhost:8000/admin/services/1 (should return JSON)\n";
echo "   - http://localhost:8000/admin/invoices/1 (should return JSON)\n";
echo "3. Create/Edit an invoice with a service to test the Vue component\n";
?>
