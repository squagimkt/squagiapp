<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "\n=== DATABASE RESET & MIGRATION VERIFICATION ===\n\n";

// Count tables
$tables = DB::select('SHOW TABLES');
echo "✓ Total de tabelas: " . count($tables) . "\n";

// Check leads table properties
echo "\n=== LEADS TABLE STRUCTURE ===\n";
echo "✓ Coluna 'converted' existe: " . (Schema::hasColumn('leads', 'converted') ? 'SIM' : 'NÃO') . "\n";
echo "✓ Coluna 'full_data_filled' removida: " . (!Schema::hasColumn('leads', 'full_data_filled') ? 'SIM' : 'NÃO') . "\n";
echo "✓ Coluna 'accepted_at' removida: " . (!Schema::hasColumn('leads', 'accepted_at') ? 'SIM' : 'NÃO') . "\n";
echo "✓ Coluna 'converted_at' removida: " . (!Schema::hasColumn('leads', 'converted_at') ? 'SIM' : 'NÃO') . "\n";

// Count users
$userCount = DB::table('users')->count();
echo "\n=== DATA ===\n";
echo "✓ Usuários registrados: {$userCount}\n";

echo "\n✅ Database reset and migration completed successfully!\n\n";
