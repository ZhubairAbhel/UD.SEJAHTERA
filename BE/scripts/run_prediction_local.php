<?php
require __DIR__ . '/../vendor/autoload.php';
use Carbon\Carbon;

$csvPath = __DIR__ . '/../resources/data-templates/dataperminggutes.csv';
$stocksPath = __DIR__ . '/../resources/data-templates/current_stocks.csv';
if (!file_exists($csvPath)) {
    echo json_encode(['success' => false, 'message' => 'CSV not found: ' . $csvPath]);
    exit(1);
}

$forecastPeriods = 4;
$historyWeeks = 12;
$safetyBuffer = 0.1;

// Read CSV
$handle = fopen($csvPath, 'r');
$headers = [];
$rows = [];
while (($row = fgetcsv($handle)) !== false) {
    if (count(array_filter($row, fn($v) => trim((string)$v) !== '')) === 0) continue;
    if (empty($headers)) {
        $headers = array_map(fn($v) => strtolower(trim((string)$v)), $row);
        // clean possible UTF-8 BOM on first header
        if (!empty($headers[0])) {
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
        }
        continue;
    }
    $data = array_combine($headers, array_map(fn($v) => trim((string)$v), $row));
    if ($data === false) continue;
    // normalize
    $date = $data['date'] ?? null;
    $type = $data['product_name_type'] ?? ($data['type'] ?? null);
    $qty = $data['quantity'] ?? ($data['qty'] ?? null);
    if (!$date || !$type || $qty === null) continue;
    try { $dt = Carbon::parse($date); } catch (Exception $e) { continue; }
    $rows[] = ['date' => $dt, 'type' => strtoupper($type), 'qty' => floatval(str_replace(',', '.', $qty))];
}
fclose($handle);

// Read current stocks mapping if available
$currentStocks = [];

// Try to read current stocks from DB `unit` table using .env DB settings
function parseEnv($path) {
    $data = [];
    if (!file_exists($path)) return $data;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $ln) {
        if (strpos(trim($ln), '#') === 0) continue;
        if (!str_contains($ln,'=')) continue;
        [$k,$v] = explode('=', $ln, 2);
        $v = trim($v);
        $v = trim($v, "\"'");
        $data[trim($k)] = $v;
    }
    return $data;
}

$env = parseEnv(__DIR__ . '/../.env');
try {
    if (!empty($env['DB_HOST'])) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $env['DB_HOST'] ?? '127.0.0.1', $env['DB_PORT'] ?? '3306', $env['DB_DATABASE'] ?? '');
        $pdo = new PDO($dsn, $env['DB_USERNAME'] ?? 'root', $env['DB_PASSWORD'] ?? null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $stmt = $pdo->query("SELECT u.stock, pt.product_name_type FROM unit u LEFT JOIN product_type pt ON u.id_product_type = pt.id");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $name = strtoupper(trim($row['product_name_type'] ?? ''));
            if ($name !== '') $currentStocks[$name] = floatval($row['stock'] ?? 0);
        }
    }
} catch (Exception $e) {
    // fallback to CSV
    $currentStocks = [];
}

// If DB read failed or empty, fallback to CSV file
if (empty($currentStocks) && file_exists($stocksPath)) {
    $h = fopen($stocksPath, 'r');
    $hdr = [];
    while (($r = fgetcsv($h)) !== false) {
        if (count(array_filter($r, fn($v)=>trim((string)$v) !== '')) === 0) continue;
        if (empty($hdr)) { $hdr = array_map(fn($v)=>strtolower(trim((string)$v)),$r); continue; }
        $d = array_combine($hdr, array_map(fn($v)=>trim((string)$v),$r));
        if ($d === false) continue;
        $name = strtoupper($d['product_name_type'] ?? '');
        $currentStocks[$name] = floatval(str_replace(',', '.', $d['current_stock'] ?? 0));
    }
    fclose($h);
}

// Determine latest date
$latest = null;
foreach ($rows as $r) {
    if ($latest === null || $r['date']->gt($latest)) $latest = $r['date'];
}
if (!$latest) {
    echo json_encode(['success' => false, 'message' => 'No data rows']);
    exit(1);
}

$selectedEnd = $latest->copy()->endOfMonth();
$end = $selectedEnd->copy()->startOfWeek();
$start = $end->copy()->subWeeks($historyWeeks - 1);

// build weekly
$weekly = [];
foreach ($rows as $r) {
    if ($r['date']->lt($start) || $r['date']->gt($end->copy()->endOfWeek())) continue;
    $week = $r['date']->startOfWeek()->format('Y-m-d');
    if ($r['qty'] <= 0) continue;
    $weekly[$r['type']][$week] = ($weekly[$r['type']][$week] ?? 0) + $r['qty'];
}

// fill series
$weekKeys = [];
for ($i = 0; $i < $historyWeeks; $i++) {
    $weekKeys[] = $start->copy()->addWeeks($i)->format('Y-m-d');
}
$series = [];
foreach ($weekly as $product => $weeks) {
    foreach ($weekKeys as $wk) {
        $series[$product][$wk] = $weeks[$wk] ?? 0;
    }
}

// forecasting helper functions
function estimatePhi(array $diffs): float {
    if (count($diffs) < 2) return 0.0;
    $mean = array_sum($diffs) / count($diffs);
    $num = 0.0; $den = 0.0;
    for ($i = 1; $i < count($diffs); $i++) {
        $num += ($diffs[$i] - $mean) * ($diffs[$i-1] - $mean);
        $den += pow($diffs[$i-1] - $mean, 2);
    }
    if ($den === 0.0) return 0.0;
    return max(-0.99, min(0.99, $num / $den));
}

function forecastArimaSeries(array $series, int $forecastPeriods): array {
    if (count($series) < 2) return array_fill(0, $forecastPeriods, 0);
    $diffs = [];
    for ($i = 1; $i < count($series); $i++) $diffs[] = $series[$i] - $series[$i-1];
    $phi = estimatePhi($diffs);
    $lastDiff = end($diffs);
    $forecast = [];
    $nextDiff = $phi * $lastDiff;
    $lastValue = end($series);
    for ($i = 0; $i < $forecastPeriods; $i++) {
        $nextValue = $lastValue + $nextDiff;
        $forecast[] = max(0, round($nextValue, 2));
        $lastValue = $nextValue;
        $nextDiff *= $phi;
    }
    // fallback if forecast all zeros: use average of last non-zero values
    if (array_sum($forecast) == 0) {
        $n = min(4, count($series));
        $lastSlice = array_slice($series, -$n);
        $nonZero = array_values(array_filter($lastSlice, fn($v) => $v > 0));
        if (count($nonZero) === 0) {
            $avg = array_sum($series) / max(1, count($series));
        } else {
            $avg = array_sum($nonZero) / count($nonZero);
        }
        $fallback = max(0, round($avg, 2));
        return array_fill(0, $forecastPeriods, $fallback);
    }

    return $forecast;
}

function buildRecommendation(array $forecast, ?float $currentStock, float $safetyBuffer = 0.1): array {
    $forecastTotal = array_sum($forecast);
    $targetStock = $forecastTotal * (1 + $safetyBuffer);
    if ($currentStock === null) {
        return [
            'forecast_total' => round($forecastTotal,2),
            'target_stock' => round($targetStock,2),
            'stock_needed' => null,
            'recommended_order' => null,
            'priority' => 'UNKNOWN',
            'note' => 'Current stock not provided',
        ];
    }
    $stockNeeded = max(0, $targetStock - $currentStock);
    $recommendedOrder = (int) ceil($stockNeeded);
    if ($currentStock <= 0) $priority = 'HIGH';
    elseif ($stockNeeded > $forecastTotal * 0.5) $priority = 'HIGH';
    elseif ($stockNeeded > $forecastTotal * 0.2) $priority = 'MEDIUM';
    else $priority = 'LOW';
    return [
        'forecast_total' => round($forecastTotal,2),
        'target_stock' => round($targetStock,2),
        'stock_needed' => round($stockNeeded,2),
        'recommended_order' => $recommendedOrder,
        'priority' => $priority,
        'note' => 'Calculated from 4-week forecast + buffer',
    ];
}

// Prepare output
$predictions = [];
foreach ($series as $product => $data) {
    $values = array_values($data);
    $forecast = forecastArimaSeries($values, $forecastPeriods);
    $cs = $currentStocks[$product] ?? null;
    $recommendation = buildRecommendation($forecast, $cs, $safetyBuffer);
    $predictions[] = [
        'product_name_type' => $product,
        'history' => array_values($data),
        'history_weeks' => array_keys($data),
        'forecast' => $forecast,
        'recommendation' => $recommendation,
        'current_stock' => $cs,
    ];
}

usort($predictions, fn($a,$b) => array_sum($b['forecast']) <=> array_sum($a['forecast']));

echo json_encode(['success' => true, 'data' => $predictions], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
