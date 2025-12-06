<?php
// Debug script to call EstimateController@index and dump estimates payload for given pages
require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Http\Request;
use App\Http\Controllers\Admin\EstimateController;

function dumpEstimatesForPage($pageNum) {
    $request = Request::create('/admin/estimates', 'GET', ['page' => $pageNum, 'perPage' => 10]);
    $controller = new EstimateController();
    $response = $controller->index($request);

    // The Inertia response stores props in a 'props' attribute when converted to array
    if (method_exists($response, 'toArray')) {
        $arr = $response->toArray();
        echo "\n=== Page {$pageNum} Inertia render toArray keys ===\n";
        print_r(array_keys($arr));
        if (isset($arr['props']['estimates'])) {
            echo "estimates keys:\n";
            $est = $arr['props']['estimates'];
            if (is_array($est)) {
                if (isset($est['data'])) echo "- has data\n";
                if (isset($est['meta'])) echo "- has meta\n";
                echo "estimates structure:\n";
                print_r(array_keys($est));
                if (isset($est['meta'])) print_r($est['meta']);
            } else {
                echo "estimates is not array, it is: " . gettype($est) . "\n";
                var_dump($est);
            }
        } else {
            echo "props.estimates not present in Inertia response\n";
            var_dump($arr['props']);
        }
    } else {
        echo "Response does not implement toArray()\n";
        var_dump($response);
    }
}

// Run for page 1 and 2
dumpEstimatesForPage(1);
dumpEstimatesForPage(2);

echo "\nDone.\n";
