php artisan tinker << 'EOF'
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

echo "=== LEADS TABLE COLUMNS ===\n";
$columns = DB::select('DESCRIBE leads');
foreach ($columns as $col) {
    echo $col->Field . " (" . $col->Type . ")\n";
}

echo "\n=== CRITICAL CHECKS ===\n";
echo "✓ 'converted' exists: " . (Schema::hasColumn('leads', 'converted') ? 'YES' : 'NO') . "\n";
echo "✗ 'full_data_filled' exists: " . (Schema::hasColumn('leads', 'full_data_filled') ? 'YES (ERROR!)' : 'NO ✓') . "\n";
echo "✗ 'accepted_at' exists: " . (Schema::hasColumn('leads', 'accepted_at') ? 'YES (ERROR!)' : 'NO ✓') . "\n";

echo "\n=== LEAD MODEL ===\n";
$lead = new \App\Models\Lead();
echo "Fillable: " . implode(', ', array_slice($lead->getFillable(), 0, 5)) . "...\n";
exit();
EOF
