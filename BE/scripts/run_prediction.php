<?php
require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';

// Make container instance available to helpers
Illuminate\Container\Container::setInstance($app);

// Optionally set Facade application
if (class_exists('Illuminate\Support\Facades\Facade')) {
    Illuminate\Support\Facades\Facade::setFacadeApplication($app);
}

// Instantiate PredictionService from container
/** @var \App\Services\PredictionService $predictionService */
$predictionService = $app->make(\App\Services\PredictionService::class);

// Call dashboard predictions without month/year to use latest
$result = $predictionService->getDashboardPredictions();

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
