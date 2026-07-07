<?php
// Generate weekly dummy purchase data for kepiting A/B/C and print CSV to stdout
$startYear = 2025;
$startMonth = 8; // August
$endYear = 2026;
$endMonth = 7; // July

$products = [
    'kepiting A' => 120,
    'kepiting B' => 80,
    'kepiting C' => 50,
];
$monthlyMultiplier = [
    1 => 1.15,2 => 1.05,3 => 1.00,4 => 0.95,5 => 0.95,6 => 0.90,
    7 => 1.00,8 => 1.05,9 => 1.00,10 => 1.05,11 => 1.25,12 => 1.30,
];

$rows = [];
$rows[] = 'product_name_type,date,year,month,week,quantity';

for ($y = $startYear; $y <= $endYear; $y++) {
    $mStart = ($y === $startYear) ? $startMonth : 1;
    $mEnd = ($y === $endYear) ? $endMonth : 12;

    for ($m = $mStart; $m <= $mEnd; $m++) {
        $weeks = [1,2,3,4];
        if ($y === 2026 && $m === 7) {
            $weeks = [1];
        }
        foreach ($weeks as $w) {
            foreach ($products as $prod => $base) {
                $mult = $monthlyMultiplier[$m] ?? 1.0;
                $weekFactor = 1.0 + ($w - 2.5) * 0.02;
                $key = "$prod|$y|$m|$w";
                $noise = ((crc32($key) % 21) - 10) / 100.0;
                $qty = round($base * $mult * $weekFactor * (1 + $noise));
                if ($qty < 1) $qty = 1;
                $date = date('Y-m-d', strtotime("$y-$m-01 +" . (($w - 1) * 7) . " days"));
                $rows[] = implode(',', [$prod, $date, $y, $m, $w, $qty]);
            }
        }
    }
}

echo implode("\n", $rows) . "\n";
