<?php
require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
\Illuminate\Container\Container::setInstance($app);
if (class_exists(\Illuminate\Support\Facades\Facade::class)) {
    \Illuminate\Support\Facades\Facade::setFacadeApplication($app);
}

$service = $app->make(\App\Services\PredictionService::class);
$result = $service->getDashboardPredictions(8, 2025);

echo json_encode([
    'meta' => $result['meta'] ?? null,
    'count' => isset($result['data']) ? count($result['data']) : null,
    'first' => $result['data'][0] ?? null,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
