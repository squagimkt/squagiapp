<?php
// One-off script to normalize `companies.document` values.
// Usage: php scripts/normalize_company_documents.php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "Starting normalization of companies.document\n";

$rows = DB::table('companies')->select('id', 'name', 'document')->get();

$toUpdate = [];
$invalid = [];

foreach ($rows as $r) {
    $doc = $r->document;
    $norm = $doc === null ? null : preg_replace('/[^0-9]/', '', $doc);
    $len = $norm === null ? 0 : strlen($norm);

    if ($norm !== null && ($len === 11 || $len === 14)) {
        // If normalized differs from stored, schedule update
        if ($norm !== $doc) {
            $toUpdate[] = ['id' => $r->id, 'old' => $doc, 'new' => $norm];
        }
    } else {
        // still invalid or null
        $invalid[] = ['id' => $r->id, 'name' => $r->name, 'document' => $doc, 'digits' => $len];
    }
}

if (empty($toUpdate)) {
    echo "No rows require normalization.\n";
} else {
    echo "Will update " . count($toUpdate) . " row(s):\n";
    foreach ($toUpdate as $u) {
        echo " - id={$u['id']} : {$u['old']} => {$u['new']}\n";
    }

    // Apply updates within transaction
    DB::beginTransaction();
    try {
        foreach ($toUpdate as $u) {
            DB::table('companies')->where('id', $u['id'])->update(['document' => $u['new']]);
        }
        DB::commit();
        echo "Updates applied.\n";
    } catch (Exception $e) {
        DB::rollBack();
        echo "Error applying updates: " . $e->getMessage() . "\n";
        exit(1);
    }
}

if (!empty($invalid)) {
    echo "\nRows that remain NULL/invalid (sample up to 50):\n";
    $i = 0;
    foreach ($invalid as $s) {
        echo " - id={$s['id']} name={$s['name']} document=" . ($s['document']===null?'<NULL>':$s['document']) . " digits={$s['digits']}\n";
        $i++; if ($i >= 50) break;
    }
    echo "\nYou must manually fix or delete these records before running the NOT NULL migration.\n";
} else {
    echo "\nNo remaining invalid rows detected. You can now run php artisan migrate.\n";
}

echo "Done.\n";
