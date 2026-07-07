<?php
require __DIR__ . '/../vendor/autoload.php';
use Carbon\Carbon;
$csv = __DIR__ . '/../resources/data-templates/dataperminggutes.csv';
$lines = file($csv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
echo "Total lines: " . count($lines) . "\n";
foreach (array_slice($lines,0,5) as $i=>$l) echo ($i+1).": $l\n";

$handle = fopen($csv,'r');
$headers = [];
$rows = [];
while (($row = fgetcsv($handle)) !== false) {
    if (count(array_filter($row, fn($v)=>trim((string)$v) !== '')) === 0) continue;
    if (empty($headers)) { $headers = array_map(fn($v)=>strtolower(trim((string)$v)),$row); continue; }
    $data = array_combine($headers, array_map(fn($v)=>trim((string)$v),$row));
    if ($data === false) continue;
    $date = $data['date'] ?? null;
    $type = $data['product_name_type'] ?? null;
    $qty = $data['quantity'] ?? null;
    echo "parsed row keys: ".implode('|',array_keys($data))."\n";
        echo "row data: "; var_export($data); echo "\n";
        foreach (array_keys($data) as $k) {
            echo "key hex: " . bin2hex($k) . " -> [$k]\n";
        }
    echo "date=[$date] type=[$type] qty=[$qty]\n";
    echo "type hex: ".bin2hex($type)."\n";
    try { $dt = Carbon::parse($date); echo "parsed date ok: " . $dt->format('Y-m-d') . "\n"; } catch (Exception $e) { echo "date parse fail\n"; }
    $rows[] = $data;
    if (count($rows) > 5) break;
}
fclose($handle);

echo "Parsed rows: " . count($rows) . "\n";
