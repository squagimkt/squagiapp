<?php

require 'bootstrap/app.php';

$app = app();

use Illuminate\Support\Facades\Route;

// Simular uma requisição GET para /cron/index
$request = \Illuminate\Http\Request::create('/cron/index', 'GET');

$response = $app['router']->dispatch($request);

echo $response->getContent();
?>
