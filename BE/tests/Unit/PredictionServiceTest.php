<?php

use App\Services\PredictionService;
use Tests\TestCase;

uses(TestCase::class);

test('it limits dashboard history to the selected month and year from csv data', function () {
    $service = app(PredictionService::class);
    $baseline = $service->getDashboardPredictions();
    $minMonth = (int) $baseline['meta']['min_month'];
    $minYear = (int) $baseline['meta']['min_year'];

    $result = $service->getDashboardPredictions($minMonth, $minYear);

    expect($result['meta']['selected_month'])->toBe($minMonth)
        ->and($result['meta']['selected_year'])->toBe($minYear)
        ->and($result['meta']['min_month'])->toBe($minMonth)
        ->and($result['meta']['min_year'])->toBe($minYear)
        ->and($result['data'])->toBeArray();
});

test('it resets earlier selection to the earliest csv month', function () {
    $service = app(PredictionService::class);
    $baseline = $service->getDashboardPredictions();
    $minMonth = (int) $baseline['meta']['min_month'];
    $minYear = (int) $baseline['meta']['min_year'];

    $requestMonth = $minMonth - 1;
    $requestYear = $minYear;
    if ($requestMonth < 1) {
        $requestMonth = 12;
        $requestYear = $minYear - 1;
    }

    $result = $service->getDashboardPredictions($requestMonth, $requestYear);

    expect($result['meta']['selected_month'])->toBe($minMonth)
        ->and($result['meta']['selected_year'])->toBe($minYear);
});

test('it keeps later selection as a future prediction target', function () {
    $service = app(PredictionService::class);
    $result = $service->getDashboardPredictions(8, 2026);

    expect($result['meta']['selected_month'])->toBe(8)
        ->and($result['meta']['selected_year'])->toBe(2026);
});
