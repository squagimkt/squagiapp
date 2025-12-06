<?php
require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Http\Request;
use App\Http\Controllers\Admin\EstimateController;

function showMeta($pageNum) {
    $request = Request::create('/admin/estimates', 'GET', ['page' => $pageNum, 'perPage' => 10]);
    $controller = new EstimateController();
    $response = $controller->index($request);

    if (method_exists($response, 'toArray')) {
        $arr = $response->toArray();
        echo "\n--- Page {$pageNum} ---\n";
        if (isset($arr['props']['estimates'])) {
            $est = $arr['props']['estimates'];
            // If object with toArray
            if (is_object($est) && method_exists($est, 'toArray')) {
                $estArr = $est->toArray();
            } elseif (is_array($est)) {
                $estArr = $est;
            } else {
                echo "estimates is unexpected type: " . gettype($est) . "\n";
                var_dump($est);
                return;
            }
            echo "has data: " . (isset($estArr['data']) ? 'yes' : 'no') . "\n";
            echo "has meta: " . (isset($estArr['meta']) ? 'yes' : 'no') . "\n";
            if (isset($estArr['meta'])) {
                echo "meta keys: " . implode(', ', array_keys($estArr['meta'])) . "\n";
                echo "current_page=" . ($estArr['meta']['current_page'] ?? 'null') . " last_page=" . ($estArr['meta']['last_page'] ?? 'null') . " total=" . ($estArr['meta']['total'] ?? 'null') . " per_page=" . ($estArr['meta']['per_page'] ?? 'null') . "\n";
            }
        } else {
            echo "props.estimates missing\n";
        }
    } else {
        echo "response not toArray\n";
    }
}

showMeta(1);
showMeta(2);
showMeta(3);

echo "\nDone.\n";
