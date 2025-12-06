<?php
// Script to invoke Admin\EstimateController@index programmatically and print the estimates payload
require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Http\Request;

$query = [
    'dateEnd' => '2026-01-31',
    'dateStart' => '2025-11-01',
    'page' => 2,
    'perPage' => 10,
];

// Ensure PHP globals match (some internals read from globals for pagination)
$_GET = array_merge($_GET, $query);
$_REQUEST = array_merge($_REQUEST, $query);

$request = Request::create('/admin/estimates', 'GET', $query);
// Bind the request into the container so helpers use it
$app->instance('request', $request);
// mark as XHR/Inertia to get JSON props when rendering
$request->headers->set('X-Requested-With', 'XMLHttpRequest');
$request->headers->set('X-Inertia', 'true');
$request->headers->set('Accept', 'application/json');

try {
    $controller = new App\Http\Controllers\Admin\EstimateController();
    $resp = $controller->index($request);

    // If response is an Inertia\Response, convert to Http Response
    if (is_object($resp) && method_exists($resp, 'toResponse')) {
        $http = $resp->toResponse($request);
        $content = $http->getContent();
        // Inertia JSON may be wrapped; try decode
        $json = json_decode($content, true);
        if (json_last_error() === JSON_ERROR_NONE && isset($json['props'])) {
            echo "--- props.estimates ---\n";
            print_r($json['props']['estimates'] ?? $json['props']['page']['props']['estimates'] ?? null);
        } else {
            echo "--- raw content ---\n";
            echo $content . "\n";
        }
    } elseif (is_object($resp) || is_array($resp)) {
        echo "--- controller returned ---\n";
        print_r($resp);
    } else {
        echo "--- unexpected response type ---\n";
        var_dump($resp);
    }
} catch (\Throwable $e) {
    echo "Exception: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}

echo "Done.\n";
