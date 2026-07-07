<?php

namespace App\Services;

use App\Models\SalesOrderDetail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PredictionService
{
    private const PREDICTION_CACHE_INDEX = 'prediction_cache_index';
    private const PREDICTION_CACHE_VERSION = 'v2';

    private $apiUrl;

    private $timeout;

    private $csvPath;

    public function __construct()
    {
        $this->apiUrl = config('prediction.api_url');
        $this->timeout = config('prediction.timeout');
        $this->csvPath = $this->resolveCsvPath();
    }

    /**
     * Get prediction for single product
     */
    public function getPrediction($productName, $currentStock, $minStock)
    {
        $normalizedName = strtoupper(trim((string) $productName));
        $normalizedStock = round((float) $currentStock, 2);
        $normalizedMinStock = round((float) $minStock, 2);
        $cacheKey = "prediction_".self::PREDICTION_CACHE_VERSION."_{$normalizedName}_{$normalizedStock}_{$normalizedMinStock}";

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $this->rememberPredictionCacheKey($cacheKey);

        $prediction = $this->fetchPrediction($productName, $currentStock, $minStock);

        if ($this->shouldCachePrediction($prediction)) {
            Cache::put($cacheKey, $prediction, 300);
        }

        return $prediction;
    }

    /**
     * Get batch predictions for multiple products
     */
    public function getBatchPredictions($products)
    {
        try {
            $response = Http::timeout($this->timeout + 30)->post("{$this->apiUrl}/predict-multiple", [
                'products' => $products,
                'csv_path' => $this->csvPath,
            ]);

            if ($response->successful()) {
                $data = $response->json();

                if ($data['success']) {
                    return $data['data'];
                }
            }

            Log::warning('Batch prediction API failed: '.$response->status());

        } catch (\Exception $e) {
            Log::error('Batch prediction exception: '.$e->getMessage());
        }

        // Fallback to individual predictions
        $results = [];
        foreach ($products as $product) {
            $results[] = $this->getPrediction(
                $product['product_name_type'],
                $product['current_stock'],
                $product['min_stock']
            );
        }

        return $results;
    }

    /**
     * Fetch prediction from API
     */
    private function fetchPrediction($productName, $currentStock, $minStock)
    {
        try {
            $localPrediction = $this->getLocalPrediction($productName, $currentStock, $minStock);
            if ($localPrediction !== null) {
                return $localPrediction;
            }

            $response = Http::timeout($this->timeout)->post("{$this->apiUrl}/predict-stock", [
                'product_name_type' => $productName,
                'csv_path' => $this->csvPath,
                'current_stock' => $currentStock,
                'min_stock' => $minStock,
            ]);

            if ($response->successful()) {
                $data = $response->json();

                if ($data['success']) {
                    return $data['data'];
                } else {
                    Log::warning("Prediction API error for {$productName}: ".$data['message']);
                }
            } else {
                Log::error("Prediction API request failed for {$productName}: ".$response->status());
            }

        } catch (\Exception $e) {
            Log::error("Exception in fetchPrediction for {$productName}: ".$e->getMessage());
        }

        return $this->getDefaultPrediction($productName, $currentStock, $minStock);
    }

    /**
     * Default prediction when API fails
     */
    private function getDefaultPrediction($productName, $currentStock, $minStock)
    {
        $weeklyAvg = max(1, $minStock * 0.5);
        $totalPredicted = $weeklyAvg * 4;
        $stockNeeded = max(0, $totalPredicted - $currentStock + $minStock);

        return [
            'product_name_type' => $productName,
            'current_stock' => $currentStock,
            'min_stock' => $minStock,
            'predicted_sales' => [
                'weekly_forecast' => [$weeklyAvg, $weeklyAvg, $weeklyAvg, $weeklyAvg],
                'total_4_weeks' => $totalPredicted,
            ],
            'recommendation' => [
                'stock_to_add' => $stockNeeded,
                'suggested_order' => round($stockNeeded * 1.2),
                'priority' => $currentStock <= $minStock ? 'HIGH' : 'MEDIUM',
            ],
            'forecast_accuracy' => [
                'model_aic' => null,
                'model_bic' => null,
            ],
            'note' => 'Prediction fallback calculation used because API and CSV/ARIMA local forecast were unavailable',
        ];
    }

    private function getLocalPrediction($productName, $currentStock, $minStock): ?array
    {
        try {
            $selectedDate = $this->resolveSelectedPredictionDate(null, null);
            $weeklyProducts = $this->buildWeeklySalesSeries(max(config('prediction.min_data_points', 5), 12), $selectedDate);
            $matchedProductName = $this->findMatchingProductName($weeklyProducts, $productName);

            if ($matchedProductName === null) {
                return null;
            }

            $series = array_values($weeklyProducts[$matchedProductName]);
            if (count($series) < 1) {
                return null;
            }

            $forecastPeriods = config('prediction.arima.forecast_periods', 4);
            $forecastStartDate = $selectedDate->copy()->endOfMonth()->addWeek();
            $model = $this->forecastArimaModel(array_values($series), $forecastPeriods, $forecastStartDate, $matchedProductName, true, $selectedDate);
            $forecast = $model['forecast'];

            return [
                'product_name_type' => $matchedProductName,
                'current_stock' => $currentStock,
                'min_stock' => $minStock,
                'history' => $series,
                'history_weeks' => array_keys($weeklyProducts[$matchedProductName]),
                'forecast' => $forecast,
                'forecast_note' => 'Forecast ARIMA '.implode(',', config('prediction.arima.order', [1, 1, 1])).' from CSV fallback',
                'predicted_sales' => [
                    'weekly_forecast' => $forecast,
                    'total_4_weeks' => array_sum($forecast),
                ],
                'recommendation' => $this->buildRecommendation($forecast, (float) $currentStock),
                'forecast_accuracy' => [
                    'model_aic' => $model['aic'],
                    'model_bic' => $model['bic'],
                    'validation_mae' => $model['validation_mae'],
                    'validation_mape' => $model['validation_mape'],
                ],
                'note' => 'Prediction calculated from CSV/ARIMA fallback',
            ];
        } catch (\Throwable $e) {
            Log::warning('Local prediction fallback failed for '.$productName.': '.$e->getMessage());

            return null;
        }
    }

    private function normalizePredictionKey(?string $value): string
    {
        return preg_replace('/[^a-z0-9]+/i', '', strtolower(trim((string) $value)));
    }

    private function findMatchingProductName(array $weeklyProducts, string $productName): ?string
    {
        $normalizedTarget = $this->normalizePredictionKey($productName);
        if ($normalizedTarget === '') {
            return null;
        }

        foreach ($weeklyProducts as $candidateName => $series) {
            $normalizedCandidate = $this->normalizePredictionKey((string) $candidateName);
            if ($normalizedCandidate === $normalizedTarget) {
                return $candidateName;
            }
        }

        foreach ($weeklyProducts as $candidateName => $series) {
            $normalizedCandidate = $this->normalizePredictionKey((string) $candidateName);
            if ($normalizedCandidate !== '' && (str_contains($normalizedCandidate, $normalizedTarget) || str_contains($normalizedTarget, $normalizedCandidate))) {
                return $candidateName;
            }
        }

        return null;
    }

    /**
     * Check if prediction API is healthy
     */
    public function checkApiHealth()
    {
        try {
            $response = Http::timeout(5)->get("{$this->apiUrl}/health");

            if ($response->successful()) {
                $data = $response->json();

                return $data['success'] ?? false;
            }

        } catch (\Exception $e) {
            Log::warning('Prediction API health check failed: '.$e->getMessage());
        }

        return false;
    }

    /**
     * Get dashboard prediction data using ARIMA
     */
    public function getDashboardPredictions(?int $month = null, ?int $year = null, array $currentStocks = []): array
    {
        $this->csvPath = $this->resolveCsvPath();

        $forecastPeriods = config('prediction.arima.forecast_periods', 4);
        $historyWeeks = max(config('prediction.min_data_points', 5), 12);

        $selectedDate = $this->resolveSelectedPredictionDate($month, $year);
        $weeklyProducts = $this->buildWeeklySalesSeries($historyWeeks, $selectedDate);
        $nextMonthActuals = $this->buildMonthlyActualTotals($selectedDate->copy()->addMonthNoOverflow());
        $predictions = [];

        foreach ($weeklyProducts as $productName => $series) {
            if (count($series) < config('prediction.min_data_points', 5)) {
                continue;
            }

            $forecastStartDate = $selectedDate->copy()->endOfMonth()->addWeek();
            $model = $this->forecastArimaModel(array_values($series), $forecastPeriods, $forecastStartDate, $productName, true, $selectedDate);
            $forecast = $model['forecast'];
            $prediction = [
                'product_name_type' => $productName,
                'history' => array_values($series),
                'history_weeks' => array_keys($series),
                'forecast' => $forecast,
                'forecast_note' => 'Forecast ARIMA ' . implode(',', config('prediction.arima.order', [1, 1, 1])) . ' | AIC: ' . ($model['aic'] !== null ? round($model['aic'], 2) : 'n/a') . ' | MAPE: ' . ($model['validation_mape'] !== null ? round($model['validation_mape'] * 100, 2) . '%' : 'n/a'),
            ];

            $currentStock = $currentStocks[$productName] ?? null;
            $actualNextMonth = $nextMonthActuals[$productName] ?? null;
            $forecastNextMonth = array_sum($forecast);
            $nextMonthError = null;
            $nextMonthMape = null;

            if ($actualNextMonth !== null) {
                $nextMonthError = abs($actualNextMonth - $forecastNextMonth);
                if ($actualNextMonth > 0) {
                    $nextMonthMape = abs(($actualNextMonth - $forecastNextMonth) / $actualNextMonth);
                }
            }

            $prediction['recommendation'] = $this->buildRecommendation($forecast, $currentStock, $model['validation_mape']);
            $prediction['current_stock'] = $currentStock;
            $prediction['forecast_accuracy'] = [
                'model_aic' => $model['aic'],
                'model_bic' => $model['bic'],
                'validation_mae' => $model['validation_mae'],
                'validation_mape' => $model['validation_mape'],
                'next_month_actual' => $actualNextMonth,
                'next_month_error' => $nextMonthError,
                'next_month_mape' => $nextMonthMape,
            ];
            $prediction['next_month_comparison'] = [
                'predicted_total' => $forecastNextMonth,
                'actual_total' => $actualNextMonth,
                'difference' => $nextMonthError,
                'mape' => $nextMonthMape,
            ];

            $predictions[] = $prediction;
        }

        usort($predictions, fn ($a, $b) => array_sum($b['forecast']) <=> array_sum($a['forecast']));

        $range = $this->getCsvDateRange();

        return [
            'data' => array_slice($predictions, 0, 6),
            'meta' => [
                'selected_month' => $selectedDate->month,
                'selected_year' => $selectedDate->year,
                'min_month' => $range['min_month'],
                'min_year' => $range['min_year'],
                'max_month' => $range['max_month'],
                'max_year' => $range['max_year'],
                'earliest_date' => $range['earliest_date']?->toDateString(),
                'latest_date' => $range['latest_date']?->toDateString(),
            ],
        ];
    }

    private function resolveCsvPath(): string
    {
        $candidates = [
            config('prediction.csv_path', 'storage/app/public/dataperminggutes.csv'),
            'storage/app/public/dataperminggutes.csv',
            'resources/data-templates/dataperminggutes.csv',
        ];

        $bestPath = null;
        $bestLatestDate = null;
        $bestRowCount = 0;

        foreach ($candidates as $candidate) {
            $absolutePath = $this->toAbsolutePath((string) $candidate);
            if (! is_file($absolutePath)) {
                continue;
            }

            $summary = $this->summarizeCsv($absolutePath);
            if ($summary['row_count'] < 5 || $summary['latest_date'] === null) {
                continue;
            }

            if (
                $bestLatestDate === null
                || $summary['latest_date']->gt($bestLatestDate)
                || ($summary['latest_date']->equalTo($bestLatestDate) && $summary['row_count'] > $bestRowCount)
            ) {
                $bestLatestDate = $summary['latest_date'];
                $bestRowCount = $summary['row_count'];
                $bestPath = $absolutePath;
            }
        }

        if ($bestPath !== null) {
            return $bestPath;
        }

        $fallback = $this->toAbsolutePath((string) config('prediction.csv_path', 'storage/app/public/dataperminggutes.csv'));

        return is_file($fallback)
            ? $fallback
            : $this->toAbsolutePath('resources/data-templates/dataperminggutes.csv');
    }

    private function toAbsolutePath(string $path): string
    {
        if ($path === '') {
            return base_path('storage/app/public/dataperminggutes.csv');
        }

        if (preg_match('/^(?:[A-Za-z]:[\\\\\/]|\/)/', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }

    private function summarizeCsv(string $csvPath): array
    {
        $handle = fopen($csvPath, 'r');
        if (! $handle) {
            return [
                'row_count' => 0,
                'latest_date' => null,
                'types' => [],
            ];
        }

        $headers = [];
        $rowCount = 0;
        $latestDate = null;
        $types = [];

        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            if (empty($headers)) {
                $headers = $this->normalizeCsvHeaders($row);
                continue;
            }

            $data = array_combine($headers, array_map(fn ($value) => trim((string) $value), $row));
            if ($data === false) {
                continue;
            }

            $dateValue = $data['tanggal'] ?? $data['date'] ?? null;
            $typeValue = $data['tipe'] ?? $data['type'] ?? $data['product_name_type'] ?? null;
            if (! $dateValue || ! $typeValue) {
                continue;
            }

            try {
                $recordDate = Carbon::parse($dateValue);
            } catch (\Throwable $e) {
                continue;
            }

            $rowCount++;
            $types[strtoupper(trim((string) $typeValue))] = true;

            if ($latestDate === null || $recordDate->gt($latestDate)) {
                $latestDate = $recordDate;
            }
        }

        fclose($handle);

        return [
            'row_count' => $rowCount,
            'latest_date' => $latestDate,
            'types' => array_keys($types),
        ];
    }

    private function resolveSelectedPredictionDate(?int $month, ?int $year): Carbon
    {
        $range = $this->getCsvDateRange();
        $minimumDate = $range['earliest_date'] ?? Carbon::now()->subMonths(6)->startOfMonth();
        $maximumDate = $range['latest_date'] ?? Carbon::now()->endOfMonth();

        if ($month && $year) {
            $requestedDate = Carbon::create($year, $month, 1, 0, 0, 0);

            if ($requestedDate->lt($minimumDate->copy()->startOfMonth())) {
                return $minimumDate->copy()->startOfMonth();
            }

            if ($requestedDate->gt($maximumDate->copy()->startOfMonth())) {
                return $requestedDate->copy()->endOfMonth();
            }

            return $requestedDate->copy()->endOfMonth();
        }

        return $maximumDate->copy()->endOfMonth();
    }

    private function getCsvDateRange(): array
    {
        if (!file_exists($this->csvPath)) {
            return [
                'min_month' => Carbon::now()->month,
                'min_year' => Carbon::now()->year,
                'max_month' => Carbon::now()->month,
                'max_year' => Carbon::now()->year,
                'earliest_date' => null,
                'latest_date' => null,
            ];
        }

        $handle = fopen($this->csvPath, 'r');
        if (! $handle) {
            return [
                'min_month' => Carbon::now()->month,
                'min_year' => Carbon::now()->year,
                'max_month' => Carbon::now()->month,
                'max_year' => Carbon::now()->year,
                'earliest_date' => null,
                'latest_date' => null,
            ];
        }

        $headers = [];
        $earliestDate = null;
        $latestDate = null;

        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            if (empty($headers)) {
                $headers = $this->normalizeCsvHeaders($row);
                continue;
            }

            $data = array_combine($headers, array_map(fn($value) => trim((string) $value), $row));
            if ($data === false) {
                continue;
            }

            $recordDate = $this->resolveCsvRecordDate($data);
            if ($recordDate === null) {
                continue;
            }

            if ($earliestDate === null || $recordDate->lt($earliestDate)) {
                $earliestDate = $recordDate;
            }

            if ($latestDate === null || $recordDate->gt($latestDate)) {
                $latestDate = $recordDate;
            }
        }

        fclose($handle);

        if ($earliestDate === null || $latestDate === null) {
            return [
                'min_month' => Carbon::now()->month,
                'min_year' => Carbon::now()->year,
                'max_month' => Carbon::now()->month,
                'max_year' => Carbon::now()->year,
                'earliest_date' => null,
                'latest_date' => null,
            ];
        }

        return [
            'min_month' => $earliestDate->month,
            'min_year' => $earliestDate->year,
            'max_month' => $latestDate->month,
            'max_year' => $latestDate->year,
            'earliest_date' => $earliestDate,
            'latest_date' => $latestDate,
        ];
    }

    private function buildWeeklySalesSeries(int $historyWeeks, ?Carbon $selectedDate = null): array
    {
        $csvSeries = $this->buildWeeklySeriesFromCsv($historyWeeks, $selectedDate);
        if (!empty($csvSeries)) {
            return $csvSeries;
        }

        return [];
    }

    private function buildWeeklySeriesFromCsv(int $historyWeeks, ?Carbon $selectedDate = null): array
    {
        if (!file_exists($this->csvPath)) {
            return [];
        }

        $handle = fopen($this->csvPath, 'r');
        if (! $handle) {
            return [];
        }

        $headers = [];
        $rows = [];
        $weekly = [];
        $latestDate = null;

        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            if (empty($headers)) {
                $headers = $this->normalizeCsvHeaders($row);
                continue;
            }

            $data = array_combine($headers, array_map(fn($value) => trim((string) $value), $row));
            if ($data === false) {
                continue;
            }

            $recordDate = $this->resolveCsvRecordDate($data);
            $typeValue = $data['tipe'] ?? $data['type'] ?? $data['product_name_type'] ?? null;
            $kgValue = $data['kg'] ?? $data['qty'] ?? $data['jumlah'] ?? $data['quantity'] ?? null;

            if ($recordDate === null || !$typeValue || $kgValue === null || $kgValue === '') {
                continue;
            }

            $rows[] = [
                'date' => $recordDate,
                'type' => strtoupper(trim($typeValue)),
                'qty' => floatval(str_replace(',', '.', $kgValue)),
            ];

            if ($latestDate === null || $recordDate->gt($latestDate)) {
                $latestDate = $recordDate;
            }
        }

        fclose($handle);

        if ($latestDate === null) {
            return [];
        }

        $selectedEnd = $selectedDate ? $selectedDate->copy()->endOfMonth() : $latestDate->copy()->endOfMonth();
        $end = $selectedEnd->copy()->startOfWeek();
        $start = $end->copy()->subWeeks($historyWeeks - 1);
        $weekKeys = [];
        for ($i = 0; $i < $historyWeeks; $i++) {
            $weekKeys[] = $start->copy()->addWeeks($i)->format('Y-m-d');
        }

        foreach ($rows as $row) {
            if ($row['date']->lt($start) || $row['date']->gt($end->copy()->endOfWeek())) {
                continue;
            }

            $week = $row['date']->startOfWeek()->format('Y-m-d');
            if ($row['qty'] <= 0) {
                continue;
            }

            $weekly[$row['type']][$week] = ($weekly[$row['type']][$week] ?? 0) + $row['qty'];
        }

        $series = [];
        foreach ($weekly as $productName => $weeks) {
            foreach ($weekKeys as $weekKey) {
                $series[$productName][$weekKey] = $weeks[$weekKey] ?? 0;
            }
        }

        return $series;
    }

    private function buildMonthlyActualTotals(Carbon $targetMonth): array
    {
        if (! file_exists($this->csvPath)) {
            return [];
        }

        $handle = fopen($this->csvPath, 'r');
        if (! $handle) {
            return [];
        }

        $headers = [];
        $totals = [];
        $targetYear = $targetMonth->year;
        $targetMonthNumber = $targetMonth->month;

        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            if (empty($headers)) {
                $headers = $this->normalizeCsvHeaders($row);
                continue;
            }

            $data = array_combine($headers, array_map(fn ($value) => trim((string) $value), $row));
            if ($data === false) {
                continue;
            }

            $typeValue = $data['tipe'] ?? $data['type'] ?? $data['product_name_type'] ?? null;
            $qtyValue = $data['kg'] ?? $data['qty'] ?? $data['jumlah'] ?? $data['quantity'] ?? null;

            $recordDate = $this->resolveCsvRecordDate($data);
            if ($recordDate === null || ! $typeValue || $qtyValue === null || $qtyValue === '') {
                continue;
            }

            if ($recordDate->year !== $targetYear || $recordDate->month !== $targetMonthNumber) {
                continue;
            }

            $productName = strtoupper(trim((string) $typeValue));
            $quantity = (float) str_replace(',', '.', (string) $qtyValue);
            if ($quantity <= 0) {
                continue;
            }

            $totals[$productName] = ($totals[$productName] ?? 0) + $quantity;
        }

        fclose($handle);

        return $totals;
    }

    private function buildRecentMonthlyWeeklyBaseline(?string $productName, Carbon $selectedDate, int $forecastPeriods): ?float
    {
        if (! is_file($this->csvPath)) {
            return null;
        }

        $handle = fopen($this->csvPath, 'r');
        if (! $handle) {
            return null;
        }

        $headers = [];
        $monthlyTotals = [];
        $normalizedProductName = $productName !== null ? $this->normalizePredictionKey($productName) : null;
        $targetBoundary = $selectedDate->copy()->startOfMonth();

        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            if (empty($headers)) {
                $headers = $this->normalizeCsvHeaders($row);
                continue;
            }

            $data = array_combine($headers, array_map(fn ($value) => trim((string) $value), $row));
            if ($data === false) {
                continue;
            }

            $recordDate = $this->resolveCsvRecordDate($data);
            $typeValue = $data['tipe'] ?? $data['type'] ?? $data['product_name_type'] ?? null;
            $qtyValue = $data['kg'] ?? $data['qty'] ?? $data['jumlah'] ?? $data['quantity'] ?? null;

            if ($recordDate === null || ! $typeValue || $qtyValue === null || $qtyValue === '') {
                continue;
            }

            if ($recordDate->gte($targetBoundary)) {
                continue;
            }

            $rowProduct = $this->normalizePredictionKey((string) $typeValue);
            if ($normalizedProductName !== null && $rowProduct !== $normalizedProductName) {
                continue;
            }

            $quantity = (float) str_replace(',', '.', (string) $qtyValue);
            if ($quantity <= 0) {
                continue;
            }

            $monthKey = $recordDate->format('Y-m');
            $monthlyTotals[$monthKey] = ($monthlyTotals[$monthKey] ?? 0) + $quantity;
        }

        fclose($handle);

        if (empty($monthlyTotals)) {
            return null;
        }

        ksort($monthlyTotals);
        $totals = array_values($monthlyTotals);
        $recentMonths = array_slice($totals, -min(3, count($totals)));
        if (empty($recentMonths)) {
            return null;
        }

        $lastMonthTotal = end($totals);
        $previousMonthTotal = count($totals) >= 2 ? $totals[count($totals) - 2] : $lastMonthTotal;
        $averageMonthlyTotal = array_sum($recentMonths) / count($recentMonths);

        $shortTrendRatio = $previousMonthTotal > 0 ? $lastMonthTotal / $previousMonthTotal : 1.0;
        $shortTrendRatio = max(0.92, min(1.08, $shortTrendRatio));

        $baselineMonthly = ((0.7 * $lastMonthTotal) + (0.3 * $averageMonthlyTotal)) * $shortTrendRatio;
        $lowerBound = min($lastMonthTotal, $averageMonthlyTotal) * 0.92;
        $upperBound = max($lastMonthTotal, $averageMonthlyTotal) * 1.08;
        $baselineMonthly = max($lowerBound, min($upperBound, $baselineMonthly));

        return $baselineMonthly / max(1, $forecastPeriods);
    }

    private function forecastArimaSeries(array $series, int $forecastPeriods, ?Carbon $forecastStartDate = null, ?string $productName = null, ?Carbon $selectedDate = null): array
    {
        return $this->forecastArimaModel($series, $forecastPeriods, $forecastStartDate, $productName, true, $selectedDate)['forecast'];
    }

    private function forecastArimaModel(array $series, int $forecastPeriods, ?Carbon $forecastStartDate = null, ?string $productName = null, bool $enableValidation = true, ?Carbon $selectedDate = null): array
    {
        $series = array_values(array_map('floatval', $series));

        if (count($series) < 3) {
            $average = count($series) > 0 ? array_sum($series) / count($series) : 0;

            return [
                'forecast' => array_fill(0, $forecastPeriods, max(0, round($average, 2))),
                'aic' => null,
                'bic' => null,
                'validation_mae' => null,
                'validation_mape' => null,
            ];
        }

        $diffs = [];
        for ($i = 1; $i < count($series); $i++) {
            $diffs[] = $series[$i] - $series[$i - 1];
        }

        $meanDiff = array_sum($diffs) / count($diffs);
        $centeredDiffs = array_map(fn ($value) => $value - $meanDiff, $diffs);
        $fit = $this->fitArima111($centeredDiffs);

        if ($fit === null) {
            $fallback = max(0, round($meanDiff + end($series), 2));

            return [
                'forecast' => array_fill(0, $forecastPeriods, $fallback),
                'aic' => null,
                'bic' => null,
                'validation_mae' => null,
                'validation_mape' => null,
            ];
        }

        $centeredForecasts = [];
        $lastCenteredDiff = end($centeredDiffs);
        $lastResidual = end($fit['residuals']);

        for ($i = 0; $i < $forecastPeriods; $i++) {
            $nextCenteredDiff = ($fit['phi'] * $lastCenteredDiff) + ($fit['theta'] * $lastResidual);
            $centeredForecasts[] = $nextCenteredDiff;
            $lastCenteredDiff = $nextCenteredDiff;
            $lastResidual = 0.0;
        }

        $forecast = [];
        $lastLevel = end($series);

        foreach ($centeredForecasts as $centeredDiff) {
            $nextLevel = $lastLevel + $meanDiff + $centeredDiff;
            $lastLevel = $nextLevel;
            $forecast[] = max(0, round($nextLevel, 2));
        }

        if (array_sum($forecast) == 0) {
            $n = min(4, count($series));
            $lastSlice = array_slice($series, -$n);
            $nonZero = array_values(array_filter($lastSlice, fn ($v) => $v > 0));
            $avg = count($nonZero) === 0
                ? array_sum($series) / max(1, count($series))
                : array_sum($nonZero) / count($nonZero);

            $fallback = max(0, round($avg, 2));

            return [
                'forecast' => array_fill(0, $forecastPeriods, $fallback),
                'aic' => null,
                'bic' => null,
                'validation_mae' => null,
                'validation_mape' => null,
            ];
        }

        $validationMae = null;
        $validationMape = null;
        if ($enableValidation && count($series) >= 8) {
            $holdoutSize = min($forecastPeriods, 4, intdiv(count($series), 3));
            if ($holdoutSize >= 1 && count($series) > $holdoutSize + 2) {
                $train = array_slice($series, 0, -$holdoutSize);
                $test = array_slice($series, -$holdoutSize);
                $validationStart = $forecastStartDate instanceof Carbon
                    ? $forecastStartDate->copy()->subWeeks($holdoutSize)
                    : null;
                $validationModel = $this->forecastArimaModel($train, $holdoutSize, $validationStart, $productName, false, null);
                $validationForecast = $validationModel['forecast'];

                $absoluteErrors = [];
                $percentageErrors = [];
                foreach ($test as $index => $actualValue) {
                    $predictedValue = $validationForecast[$index] ?? 0;
                    $absoluteErrors[] = abs($actualValue - $predictedValue);
                    if ($actualValue > 0) {
                        $percentageErrors[] = abs(($actualValue - $predictedValue) / $actualValue);
                    }
                }

                if (! empty($absoluteErrors)) {
                    $validationMae = array_sum($absoluteErrors) / count($absoluteErrors);
                }

                if (! empty($percentageErrors)) {
                    $validationMape = array_sum($percentageErrors) / count($percentageErrors);
                }
            }
        }

        return [
            'forecast' => $forecast,
            'aic' => $fit['aic'],
            'bic' => $fit['bic'],
            'validation_mae' => $validationMae,
            'validation_mape' => $validationMape,
        ];
    }

    private function getSeasonalFactors(?string $productName = null): array
    {
        $csvPath = $this->resolveCsvPath();
        if (! is_file($csvPath)) {
            return [];
        }

        $handle = fopen($csvPath, 'r');
        if (! $handle) {
            return [];
        }

        $headers = [];
        $monthlyTotals = [];
        $monthlyCounts = [];
        $overallTotal = 0.0;
        $overallCount = 0;
        $normalizedProductName = $productName !== null ? strtoupper(trim($productName)) : null;

        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            if (empty($headers)) {
                $headers = $this->normalizeCsvHeaders($row);
                continue;
            }

            $data = array_combine($headers, array_map(fn ($value) => trim((string) $value), $row));
            if ($data === false) {
                continue;
            }

            $typeValue = $data['tipe'] ?? $data['type'] ?? $data['product_name_type'] ?? null;
            $qtyValue = $data['kg'] ?? $data['qty'] ?? $data['jumlah'] ?? $data['quantity'] ?? null;

            $recordDate = $this->resolveCsvRecordDate($data);
            if ($recordDate === null || ! $typeValue || $qtyValue === null || $qtyValue === '') {
                continue;
            }

            $rowProduct = strtoupper(trim((string) $typeValue));
            if ($normalizedProductName !== null && $rowProduct !== $normalizedProductName) {
                continue;
            }

            $quantity = (float) str_replace(',', '.', (string) $qtyValue);
            if ($quantity <= 0) {
                continue;
            }

            $month = $recordDate->month;
            $monthlyTotals[$month] = ($monthlyTotals[$month] ?? 0) + $quantity;
            $monthlyCounts[$month] = ($monthlyCounts[$month] ?? 0) + 1;
            $overallTotal += $quantity;
            $overallCount++;
        }

        fclose($handle);

        if ($overallCount === 0) {
            return [];
        }

        $overallAverage = $overallTotal / $overallCount;
        if ($overallAverage <= 0) {
            return [];
        }

        $factors = [];
        for ($month = 1; $month <= 12; $month++) {
            if (! empty($monthlyCounts[$month])) {
                $monthAverage = $monthlyTotals[$month] / $monthlyCounts[$month];
                $factors[$month] = max(0.75, min(1.35, $monthAverage / $overallAverage));
            } else {
                $factors[$month] = 1.0;
            }
        }

        return $factors;
    }

    private function fitArima111(array $centeredDiffs): ?array
    {
        if (count($centeredDiffs) < 2) {
            return null;
        }

        $best = null;
        $bestScore = null;

        for ($phi = -0.8; $phi <= 0.8; $phi += 0.2) {
            for ($theta = -0.8; $theta <= 0.8; $theta += 0.2) {
                $residuals = [];
                $previousDiff = 0.0;
                $previousResidual = 0.0;
                $sse = 0.0;

                foreach ($centeredDiffs as $diff) {
                    $predicted = ($phi * $previousDiff) + ($theta * $previousResidual);
                    $residual = $diff - $predicted;
                    $residuals[] = $residual;
                    $sse += $residual * $residual;
                    $previousDiff = $diff;
                    $previousResidual = $residual;
                }

                if (! is_finite($sse) || $sse <= 0) {
                    continue;
                }

                $n = count($centeredDiffs);
                $k = 2;
                $sigma2 = max($sse / $n, 1e-6);
                $aic = ($n * log($sigma2)) + (2 * $k);
                $bic = ($n * log($sigma2)) + ($k * log($n));
                $score = $aic;

                if ($bestScore === null || $score < $bestScore) {
                    $bestScore = $score;
                    $best = [
                        'phi' => $phi,
                        'theta' => $theta,
                        'residuals' => $residuals,
                        'aic' => $aic,
                        'bic' => $bic,
                    ];
                }
            }
        }

        return $best;
    }

    private function resolveCsvRecordDate(array $data): ?Carbon
    {
        $dateValue = $data['tanggal'] ?? $data['date'] ?? null;
        if ($dateValue) {
            try {
                return Carbon::parse($dateValue);
            } catch (\Throwable $e) {
                // fall through to derived date fields
            }
        }

        $yearValue = $data['year'] ?? $data['tahun'] ?? null;
        $monthValue = $data['month'] ?? $data['bulan'] ?? null;
        if ($yearValue === null || $monthValue === null || $yearValue === '' || $monthValue === '') {
            return null;
        }

        $weekValue = $data['week'] ?? $data['minggu'] ?? 1;
        $year = (int) $yearValue;
        $month = (int) $monthValue;
        $week = max(1, (int) $weekValue);

        try {
            return Carbon::create($year, $month, 1, 0, 0, 0)->startOfMonth()->addWeeks($week - 1);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function normalizeCsvHeaders(array $row): array
    {
        $headers = array_map(function ($value) {
            $header = (string) $value;
            $header = str_replace("\u{FEFF}", '', $header);
            $header = preg_replace('/^\xEF\xBB\xBF/', '', $header);
            $header = preg_replace('/^[\x00-\x1F\x7F]+/u', '', $header) ?? $header;
            $header = trim($header);
            $header = preg_replace('/^["\']+|["\']+$/u', '', $header) ?? $header;

            return strtolower($header);
        }, $row);

        return $headers;
    }

    private function shouldCachePrediction(array $prediction): bool
    {
        $note = strtolower((string) ($prediction['note'] ?? ''));

        if ($note === '') {
            return true;
        }

        if (str_contains($note, 'api unavailable') || str_contains($note, 'default calculation')) {
            return false;
        }

        return true;
    }

    private function buildRecommendation(array $forecast, ?float $currentStock, ?float $validationMape = null): array
    {
        if (empty($forecast)) {
            return [
                'forecast_total' => 0,
                'target_stock' => 0,
                'stock_needed' => null,
                'recommended_order' => null,
                'priority' => 'UNKNOWN',
                'note' => 'Data forecast belum cukup untuk membuat rekomendasi stok.',
            ];
        }

        $forecastTotal = array_sum($forecast);
        $safetyBuffer = config('prediction.arima.safety_buffer', 0.1);
        $errorBuffer = $validationMape !== null ? min(0.25, max(0.0, $validationMape)) : 0.0;
        $effectiveBuffer = $safetyBuffer + ($errorBuffer / 2);
        $targetStock = $forecastTotal * (1 + $effectiveBuffer);

        if ($currentStock === null) {
            return [
                'forecast_total' => round($forecastTotal, 2),
                'target_stock' => round($targetStock, 2),
                'stock_needed' => null,
                'recommended_order' => null,
                'priority' => 'UNKNOWN',
                'note' => 'Current stock data not available. Tambahkan data unit untuk rekomendasi stok akurat.',
            ];
        }

        $stockNeeded = max(0, $targetStock - $currentStock);
        $recommendedOrder = (int) ceil($stockNeeded);

        if ($currentStock <= 0) {
            $priority = 'HIGH';
        } elseif ($stockNeeded > $forecastTotal * 0.5) {
            $priority = 'HIGH';
        } elseif ($stockNeeded > $forecastTotal * 0.2) {
            $priority = 'MEDIUM';
        } else {
            $priority = 'LOW';
        }

        return [
            'forecast_total' => round($forecastTotal, 2),
            'target_stock' => round($targetStock, 2),
            'stock_needed' => round($stockNeeded, 2),
            'recommended_order' => $recommendedOrder,
            'priority' => $priority,
            'note' => 'Rekomendasi stok dihitung dari forecast 4 minggu + buffer ' . round($effectiveBuffer * 100, 2) . '%.',
        ];
    }

    /**
     * Clear prediction cache
     */
    public function clearCache($productName = null)
    {
        $keys = Cache::get(self::PREDICTION_CACHE_INDEX, []);
        if (! is_array($keys)) {
            $keys = [];
        }

        $normalizedProductName = $productName !== null
            ? strtoupper(trim((string) $productName))
            : null;

        $remainingKeys = [];
        foreach ($keys as $key) {
            if (! is_string($key) || ! str_starts_with($key, 'prediction_')) {
                continue;
            }

            $isTarget = $normalizedProductName === null
                ? true
                : str_starts_with($key, "prediction_{$normalizedProductName}_");

            if ($isTarget) {
                Cache::forget($key);
                continue;
            }

            $remainingKeys[] = $key;
        }

        Cache::forever(self::PREDICTION_CACHE_INDEX, array_values(array_unique($remainingKeys)));
    }

    private function rememberPredictionCacheKey(string $cacheKey): void
    {
        $keys = Cache::get(self::PREDICTION_CACHE_INDEX, []);
        if (! is_array($keys)) {
            $keys = [];
        }

        $keys[] = $cacheKey;
        Cache::forever(self::PREDICTION_CACHE_INDEX, array_values(array_unique($keys)));
    }
}
