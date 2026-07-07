<?php
// Generate weekly dummy purchase data for kepiting A/B/C
$startYear = 2025;
$startMonth = 8; // August
$endYear = 2026;
$endMonth = 7; // July
$endDayLimitForJuly = 3; // up to July 3, 2026

$products = [
    'kepiting A' => 120,
    'kepiting B' => 80,
    'kepiting C' => 50,
];
// Monthly seasonal multipliers (typical yearly pattern)
$monthlyMultiplier = [
    1 => 1.15, // Jan: post-holiday moderate
    2 => 1.05, // Feb
    3 => 1.00, // Mar
    4 => 0.95, // Apr
    5 => 0.95, // May
    6 => 0.90, // Jun: lower
    7 => 1.00, // Jul
    8 => 1.05, // Aug
    9 => 1.00, // Sep
    10 => 1.05, // Oct
    11 => 1.25, // Nov: rising demand
    12 => 1.30, // Dec: peak season
];

$rows = [];
$rows[] = 'product_name_type,date,year,month,week,quantity';

for ($y = $startYear; $y <= $endYear; $y++) {
    $mStart = ($y === $startYear) ? $startMonth : 1;
    $mEnd = ($y === $endYear) ? $endMonth : 12;

    for ($m = $mStart; $m <= $mEnd; $m++) {
        // For July 2026, only include weeks that exist up to day limit
        $weeks = [1,2,3,4];
        if ($y === 2026 && $m === 7) {
            // Only week 1 up to July 3
            $weeks = [1];
        }

        foreach ($weeks as $w) {
            foreach ($products as $prod => $base) {
                $mult = $monthlyMultiplier[$m] ?? 1.0;
                // Add a small weekly trend (earlier weeks slightly higher/lower)
                $weekFactor = 1.0 + ($w - 2.5) * 0.02; // -3%..+3%
                // Add pseudo-random but deterministic noise using crc32 of key
                $key = "$prod|$y|$m|$w";
                $noise = ((crc32($key) % 21) - 10) / 100.0; // -0.10 .. +0.10

                $qty = round($base * $mult * $weekFactor * (1 + $noise));
                if ($qty < 1) $qty = 1;

                // estimate week start date as day 1 + (week-1)*7 days
                $date = date('Y-m-d', strtotime("$y-$m-01 +" . (($w - 1) * 7) . " days"));
                $rows[] = implode(',', [$prod, $date, $y, $m, $w, $qty]);
            }
        }
    }
}

$storagePath = __DIR__ . '/../storage/app/public/dataperminggutes.csv';
$resourcePath = __DIR__ . '/../resources/data-templates/dataperminggutes.csv';

file_put_contents($storagePath, implode("\n", $rows) . "\n", LOCK_EX);
file_put_contents($resourcePath, implode("\n", $rows) . "\n", LOCK_EX);

echo "Wrote " . count($rows) - 1 . " data rows to:\n" . realpath($storagePath) . "\n" . realpath($resourcePath) . "\n";
