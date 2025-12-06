<?php
require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Http\Request;
use App\Models\Estimate;

function runQuery($pageNum) {
    echo "\n--- Query page {$pageNum} ---\n";
    $perPage = 10;
    $query = Estimate::with(['items','company','lead']);
    $paginator = $query->orderBy('created_at','desc')->paginate($perPage, ['*'], 'page', $pageNum);
    $arr = $paginator->toArray();
    echo "current_page={$arr['current_page']} last_page={$arr['last_page']} total={$arr['total']} per_page={$arr['per_page']}\n";
    echo "data count=" . count($arr['data']) . "\n";
}

runQuery(1);
runQuery(2);
runQuery(3);

echo "\nDone.\n";
