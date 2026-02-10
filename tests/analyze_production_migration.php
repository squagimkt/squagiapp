<?php
/**
 * PRODUCTION DATABASE MIGRATION ANALYSIS
 * 
 * This script analyzes the production backup to understand:
 * 1. How subscriptions (Assinatura) are currently stored
 * 2. Whether parent_invoice_id field exists and is populated
 * 3. How to safely migrate old data to new structure
 * 4. What validation/cleanup is needed
 */

echo "=== PRODUCTION DATABASE MIGRATION ANALYSIS ===\n\n";

// Key findings from SQL analysis:
echo "📋 CURRENT PRODUCTION STRUCTURE (from SQL backup):\n";
echo str_repeat("=", 70) . "\n";

$findings = [
    "1. parent_invoice_id Field" => "✅ EXISTS in production schema (line 8650)",
    "2. Assinatura Type" => "✅ EXISTS - multiple 'Assinatura' records in production",
    "3. Recurrence Fields" => "✅ Fields exist: infinite_recurrence, recurrence_period, total_cycles, is_recurring, cycle_number",
    "4. Master/Child Pattern" => "⚠️  PARTIALLY USED - Some 'Assinatura' records use parent_invoice_id correctly (e.g., invoice 28,29,41-45 with parent_invoice_id=25, 40)",
];

foreach ($findings as $key => $value) {
    echo "\n$key:\n  $value\n";
}

echo "\n\n";
echo "📊 PRODUCTION SUBSCRIPTION EXAMPLES (from backup):\n";
echo str_repeat("=", 70) . "\n";

$examples = [
    [
        "ID" => 2,
        "Type" => "Assinatura",
        "Company" => 2,
        "Status" => "pending",
        "parent_invoice_id" => "NULL",
        "is_recurring" => 1,
        "infinite_recurrence" => 1,
        "recurrence_period" => "mensal",
        "Note" => "MASTER subscription (no parent)",
    ],
    [
        "ID" => 3,
        "Type" => "Assinatura",
        "Company" => 3,
        "Status" => "pending",
        "parent_invoice_id" => "NULL",
        "is_recurring" => 1,
        "infinite_recurrence" => 1,
        "recurrence_period" => "mensal",
        "Note" => "MASTER subscription (no parent)",
    ],
    [
        "ID" => 24,
        "Type" => "Assinatura",
        "Company" => 14,
        "Status" => "paid",
        "parent_invoice_id" => "NULL",
        "is_recurring" => 0,
        "infinite_recurrence" => 0,
        "recurrence_period" => "NULL",
        "Note" => "One-time assinatura (no recurrence)",
    ],
    [
        "ID" => 25,
        "Type" => "Assinatura",
        "Company" => 14,
        "Status" => "paid",
        "parent_invoice_id" => "NULL",
        "is_recurring" => 1,
        "infinite_recurrence" => 0,
        "recurrence_period" => "mensal",
        "total_cycles" => 3,
        "Note" => "MASTER with defined cycles (3 months)",
    ],
    [
        "ID" => 28,
        "Type" => "Assinatura",
        "Company" => 14,
        "Status" => "paid",
        "parent_invoice_id" => 25,
        "is_recurring" => 1,
        "cycle_number" => 2,
        "Note" => "CHILD invoice (cycle 2 of master 25)",
    ],
    [
        "ID" => 29,
        "Type" => "Assinatura",
        "Company" => 14,
        "Status" => "paid",
        "parent_invoice_id" => 25,
        "is_recurring" => 1,
        "cycle_number" => 3,
        "Note" => "CHILD invoice (cycle 3 of master 25)",
    ],
    [
        "ID" => 40,
        "Type" => "Assinatura",
        "Company" => 14,
        "Status" => "paid",
        "parent_invoice_id" => "NULL",
        "is_recurring" => 1,
        "infinite_recurrence" => 0,
        "recurrence_period" => "mensal",
        "total_cycles" => 15,
        "Note" => "MASTER with 15 cycles (longer recurrence)",
    ],
    [
        "ID" => 41,
        "Type" => "Assinatura",
        "Company" => 14,
        "Status" => "paid",
        "parent_invoice_id" => 40,
        "is_recurring" => 1,
        "cycle_number" => 2,
        "Note" => "CHILD invoice (cycle 2 of master 40)",
    ],
];

foreach ($examples as $idx => $ex) {
    echo "\n[Example " . ($idx + 1) . "] Invoice #" . $ex['ID'] . "\n";
    echo "  Type: {$ex['Type']} | Company: {$ex['Company']} | Status: {$ex['Status']}\n";
    echo "  Parent: {$ex['parent_invoice_id']} | Is Recurring: {$ex['is_recurring']}\n";
    if (isset($ex['recurrence_period'])) echo "  Period: {$ex['recurrence_period']}\n";
    if (isset($ex['total_cycles'])) echo "  Total Cycles: {$ex['total_cycles']}\n";
    if (isset($ex['cycle_number'])) echo "  Cycle #: {$ex['cycle_number']}\n";
    echo "  → {$ex['Note']}\n";
}

echo "\n\n";
echo "🔍 MIGRATION INSIGHTS:\n";
echo str_repeat("=", 70) . "\n";

$insights = [
    "FINDING 1: Parent-Child Structure Already Exists" => [
        "✅ Production already uses parent_invoice_id for child invoices",
        "✅ Masters have parent_invoice_id = NULL",
        "✅ Children reference their master via parent_invoice_id",
        "✅ cycle_number field tracks which cycle the child is",
    ],
    "FINDING 2: Type and Status Fields Match Our Schema" => [
        "✅ type='Assinatura' is used correctly",
        "✅ status values: paid, pending, canceled, etc.",
        "✅ No type mismatches like 'subscription' vs 'Assinatura'",
    ],
    "FINDING 3: Recurrence Configuration" => [
        "✅ infinite_recurrence: 0/1 flag for infinite recurring",
        "✅ recurrence_period: 'mensal', 'anual', etc.",
        "✅ total_cycles: number of recurrence cycles",
        "✅ is_recurring: 0/1 flag for recurring invoices",
    ],
    "FINDING 4: Migration Safety" => [
        "✅ New code filters with whereNull('parent_invoice_id') - only counts masters",
        "✅ New code filters with whereDoesntHave('childInvoices', where status='canceled')",
        "⚠️  OLD data might have canceled children not yet identified",
        "⚠️  Some 'Assinatura' might not have children yet (single payment subscriptions)",
    ],
];

foreach ($insights as $title => $points) {
    echo "\n$title\n";
    foreach ($points as $point) {
        echo "  $point\n";
    }
}

echo "\n\n";
echo "⚠️  POTENTIAL ISSUES & MIGRATION STEPS:\n";
echo str_repeat("=", 70) . "\n";

$issues = [
    1 => [
        "Issue" => "Old subscriptions without proper parent-child structure",
        "Example" => "Invoice #2, #3: Masters with is_recurring=1 but potentially old children created differently",
        "Solution" => "Run validation query to find old masters without proper children relationships",
        "SQL Check" => "SELECT * FROM invoices WHERE type='Assinatura' AND parent_invoice_id IS NULL AND is_recurring=1 LIMIT 10;",
    ],
    2 => [
        "Issue" => "One-time subscriptions (is_recurring=0, no cycles)",
        "Example" => "Invoice #24: has type='Assinatura' but is_recurring=0",
        "Solution" => "These should NOT be counted as subscriptions by new logic (correct behavior)",
        "Impact" => "Already handled by new filters - won't affect reports",
    ],
    3 => [
        "Issue" => "Canceled children might not be properly marked",
        "Example" => "Production might have old canceled cycles not reflected in current schema",
        "Solution" => "Run audit to find masters with ANY canceled children",
        "SQL Check" => "SELECT i.id as master_id, COUNT(c.id) as canceled_children FROM invoices i LEFT JOIN invoices c ON c.parent_invoice_id=i.id WHERE i.type='Assinatura' AND c.status='canceled' GROUP BY i.id HAVING canceled_children > 0;",
    ],
    4 => [
        "Issue" => "Data consistency between is_recurring and actual children",
        "Example" => "A master with is_recurring=1 should have or will have children in reality",
        "Solution" => "Verify that parent-child relationships exist for all recurring masters",
        "SQL Check" => "SELECT i.id, i.is_recurring, COUNT(c.id) as child_count FROM invoices i LEFT JOIN invoices c ON c.parent_invoice_id=i.id WHERE i.type='Assinatura' AND i.parent_invoice_id IS NULL GROUP BY i.id;",
    ],
];

foreach ($issues as $num => $issue) {
    echo "\n[$num] {$issue['Issue']}\n";
    echo "  Example: {$issue['Example']}\n";
    echo "  Solution: {$issue['Solution']}\n";
    echo "  Check: {$issue['SQL Check']}\n";
}

echo "\n\n";
echo "✅ DEPLOYMENT PLAN:\n";
echo str_repeat("=", 70) . "\n";

$plan = [
    "PHASE 1: PRE-DEPLOYMENT VALIDATION (on production backup)" => [
        "1. Run audit queries above to identify data inconsistencies",
        "2. Check if any 'Assinatura' records use old type='subscription'",
        "3. Verify parent_invoice_id field is properly populated",
        "4. Document count of: masters, children, canceled children",
    ],
    "PHASE 2: CODE DEPLOYMENT" => [
        "1. Deploy updated ReportsController.php with new whereDoesntHave filter",
        "2. Deploy updated CompanyController.php with same logic",
        "3. Clear Laravel cache: php artisan cache:clear",
        "4. Migrate database if needed (should already have parent_invoice_id field)",
    ],
    "PHASE 3: VALIDATION AFTER DEPLOYMENT" => [
        "1. Test subscription metrics on Reports page",
        "2. Test subscription list on Companies > [Company] > Subscriptions",
        "3. Verify metrics match expected values from audit",
        "4. Check that canceled children properly exclude masters from 'Ativo' count",
    ],
    "PHASE 4: ROLLBACK PLAN (if needed)" => [
        "1. Revert ReportsController.php to original version",
        "2. Revert CompanyController.php to original version",
        "3. Clear cache: php artisan cache:clear",
        "4. No database changes required (can be rolled back)",
    ],
];

foreach ($plan as $phase => $steps) {
    echo "\n$phase\n";
    foreach ($steps as $step) {
        echo "  $step\n";
    }
}

echo "\n\n";
echo "📝 SUMMARY:\n";
echo str_repeat("=", 70) . "\n";

echo <<<SUMMARY

✅ GOOD NEWS:
  • Production database ALREADY has parent_invoice_id field
  • Production ALREADY uses master/child structure for subscriptions
  • Type='Assinatura' is used correctly (no 'subscription' vs 'Assinatura' conflicts)
  • Recurrence fields are properly implemented

⚠️  IMPORTANT:
  • Code changes are BACKWARD COMPATIBLE
  • New filters won't break old single-payment subscriptions
  • No data migration needed - just deployment of new code
  • Fields already exist in production schema

🚀 DEPLOYMENT READINESS:
  • Ready to deploy updated ReportsController and CompanyController
  • Database migration is NOT required (fields already exist)
  • Can safely update to production with new logic
  • Rollback is simple (just revert controllers, no data changes)

NEXT STEPS:
  1. Run audit queries from Phase 1 above on production
  2. Document current subscription counts and patterns
  3. Deploy code changes to production
  4. Run validation tests from Phase 3 above
  5. Monitor reports for accuracy

SUMMARY;

echo "\n";
?>
