<?php
require __DIR__ . '/../vendor/autoload.php';

// Parse env for DB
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
if (empty($env['DB_HOST'])) {
    echo "DB not configured in .env\n"; exit(1);
}
$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $env['DB_HOST'], $env['DB_PORT'] ?? '3306', $env['DB_DATABASE']);
try {
    $pdo = new PDO($dsn, $env['DB_USERNAME'] ?? 'root', $env['DB_PASSWORD'] ?? null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (Exception $e) {
    echo "DB connect failed: " . $e->getMessage() . "\n"; exit(1);
}

$backupDir = __DIR__ . '/../scripts/backups';
if (!is_dir($backupDir)) mkdir($backupDir, 0755, true);
$tables = ['sales_order_detail','sales_order','purchase_order_detail','purchase_order','stock_in','stock_out','delivery'];
foreach ($tables as $t) {
    try {
        $stmt = $pdo->query("SELECT * FROM `$t`");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $out = fopen($backupDir . "/$t.csv", 'w');
        if ($rows) {
            fputcsv($out, array_keys($rows[0]));
            foreach ($rows as $r) fputcsv($out, $r);
        }
        fclose($out);
        echo "Backed up $t to backups/$t.csv\n";
    } catch (Exception $e) {
        echo "Warning: could not backup $t: " . $e->getMessage() . "\n";
    }
}

// Disable FK checks
$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
foreach ($tables as $t) {
    try {
        $pdo->exec("TRUNCATE TABLE `$t`");
        echo "Truncated $t\n";
    } catch (Exception $e) {
        echo "Warning truncate $t failed: " . $e->getMessage() . "\n";
    }
}
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');

// Update units from current_stocks.csv
$stocksPath = __DIR__ . '/../resources/data-templates/current_stocks.csv';
if (file_exists($stocksPath)) {
    $h = fopen($stocksPath,'r');
    $hdr = [];
    while (($r = fgetcsv($h)) !== false) {
        if (count(array_filter($r, fn($v)=>trim((string)$v) !== '')) === 0) continue;
        if (empty($hdr)) { $hdr = array_map(fn($v)=>strtolower(trim((string)$v)),$r); continue; }
        $d = array_combine($hdr, array_map(fn($v)=>trim((string)$v),$r));
        if ($d === false) continue;
        $name = $d['product_name_type'] ?? '';
        $stock = floatval(str_replace(',','.', $d['current_stock'] ?? 0));
        if (empty($name)) continue;
        // find unit id by joining product_type
        $stmt = $pdo->prepare('SELECT u.id FROM unit u JOIN product_type pt ON u.id_product_type = pt.id WHERE pt.product_name_type = :name LIMIT 1');
        $stmt->execute([':name' => $name]);
        $id = $stmt->fetchColumn();
        if ($id) {
            $minStock = max(1, ceil($stock * 0.2));
            $u = $pdo->prepare('UPDATE unit SET stock = :stock, min_stock = :min_stock WHERE id = :id');
            $u->execute([':stock'=>$stock,':min_stock'=>$minStock,':id'=>$id]);
            echo "Updated unit id $id for $name stock=$stock min_stock=$minStock\n";
        } else {
            // try to create product_type and unit minimal
            $pdo->beginTransaction();
            try {
                $pdo->exec("INSERT INTO product (product_name) VALUES ('AUTO PRODUCT')");
                $prodId = $pdo->lastInsertId();
                $pdo->exec("INSERT INTO product_type (id_product, product_name_type) VALUES ($prodId, '" . addslashes($name) . "')");
                $ptId = $pdo->lastInsertId();
                $minStock = max(1, ceil($stock * 0.2));
                $pdo->exec("INSERT INTO unit (id_product_type, unit_name, price, cost_price, stock, min_stock) VALUES ($ptId, 'AUTO', 0, 0, $stock, $minStock)");
                $pdo->commit();
                echo "Created product/unit for $name with stock=$stock\n";
            } catch (Exception $e) {
                $pdo->rollBack();
                echo "Failed to create unit for $name: " . $e->getMessage() . "\n";
            }
        }
    }
    fclose($h);
}

echo "Done.\n";
