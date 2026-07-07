<?php
require __DIR__ . '/../vendor/autoload.php';

$storage = __DIR__ . '/../storage/app/public/dataperminggutes.csv';
$template = __DIR__ . '/../resources/data-templates/dataperminggutes.csv';
$now = date('YmdHis');

function safe_copy($src, $dst) {
    if (!file_exists($src)) return false;
    // try multiple times if locked
    for ($i=0;$i<3;$i++) {
        if (@copy($src,$dst)) return true;
        usleep(200000);
    }
    return false;
}

// backup storage if exists
if (file_exists($storage)) {
    $bak = $storage . '.bak.' . $now;
    if (safe_copy($storage, $bak)) {
        echo "Backed up $storage to $bak\n";
    } else {
        echo "Failed to backup $storage (file may be locked).\n";
    }
}

// overwrite storage with template
if (file_exists($template)) {
    $ok = safe_copy($template, $storage);
    if ($ok) echo "Overwrote $storage with template.\n";
    else echo "Failed to overwrite $storage (locked).\n";
} else {
    echo "Template not found: $template\n";
}

// run local prediction and print
passthru('php scripts/run_prediction_local.php', $exit);
exit($exit);
