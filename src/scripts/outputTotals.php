<?php

require '../../vendor/autoload.php';

use League\Csv\Writer;

$inputJsonFile = '../inputs/totals.json'; // your cleaned totals JSON
$outputFolder = '../outputs';

// Make sure outputs folder exists
if (!is_dir($outputFolder)) {
    mkdir($outputFolder, 0777, true);
}

// --- Load JSON ---
if (!file_exists($inputJsonFile)) {
    die("❌ Could not find input JSON: $inputJsonFile\n");
}

$totals = json_decode(file_get_contents($inputJsonFile), true);

// --- Output CSV ---
$outputCsvFile = $outputFolder . '/totals.csv';
$writer = Writer::createFromPath($outputCsvFile, 'w+');

// Write header
$writer->insertOne(['name', 'quantity']);

// Write rows
foreach ($totals as $item) {
    $writer->insertOne([$item['name'], $item['quantity']]);
}

echo "✅ Totals CSV written to: $outputCsvFile\n";
