<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use League\Csv\Reader;
use League\Csv\Writer;

// Paths
$inputCsv = __DIR__ . '/../inputs/curcat.csv';
$groupedJson = __DIR__ . '/../outputs/grouped.json';
$step1Csv = __DIR__ . '/../outputs/step1_options.csv';
$step2Csv = __DIR__ . '/../outputs/step2_variations.csv';
$logFile = __DIR__ . '/../outputs/option_variation_log.txt';

// Load grouped JSON
$grouped = json_decode(file_get_contents($groupedJson), true);
if ($grouped === null) die("Failed to load grouped.json\n");

// Load curcat CSV
$csv = Reader::createFromPath($inputCsv, 'r');
$csv->setHeaderOffset(0);

// Normalize headers
$records = [];
foreach ($csv->getRecords() as $row) {
    $lowerRow = [];
    foreach ($row as $k => $v) $lowerRow[strtolower($k)] = $v;
    $records[] = $lowerRow;
}

// Prepare arrays
$step1Rows = [];
$step2Rows = [];
$matchedProducts = [];
$unmatchedProducts = [];

// Loop through products
foreach ($records as $row) {
    $type = strtolower(trim($row['type'] ?? ''));
    if ($type !== 'product') continue;

    $productName = trim($row['product_name'] ?? '');
    if ($productName === '') continue;

    $internalId = $row['product_internal_id'] ?? '';
    $sku = $row['product_sku'] ?? '';
    $productPrice = $row['product_price'] ?? 0;

    if (!isset($grouped[$productName])) {
        $unmatchedProducts[] = $productName;
        continue;
    }

    $matchedProducts[] = $productName;
    $colors = $grouped[$productName];

    // Step 1: Include parent product row
    $step1Rows[] = $row;

    // Step 1: Add option rows
    foreach ($colors as $color) {
        $step1Rows[] = [
            'type' => 'product_option',
            'product_name' => '',
            'product_internal_id' => $internalId,
            'product_sku' => $sku,
            'product_option_name' => 'Color',
            'product_option_type' => 'RADIOBUTTON',
            'product_option_is_required' => 'TRUE',
            'product_option_value' => $color,
            'product_option_markup' => 0,
            'product_option_is_default_option_selection' => 'FALSE',
        ];
    }

    // Step 2: Add variation rows
    foreach ($colors as $color) {
        $step2Rows[] = [
            'type' => 'product_variation',
            'product_name' => '',
            'product_internal_id' => $internalId,
            'product_sku' => $sku,
            'product_price' => $productPrice,
            'product_is_inventory_tracked' => 'TRUE',
            'product_quantity' => 0,
            'product_weight' => 0,
            'product_is_shipping_required' => 'TRUE',
            'product_variation_option_Color' => $color,
        ];
    }
}

// Collect headers for Step 1
$allHeadersStep1 = [];
foreach ($step1Rows as $r) $allHeadersStep1 = array_unique(array_merge($allHeadersStep1, array_keys($r)));

// Collect headers for Step 2
$allHeadersStep2 = [];
foreach ($step2Rows as $r) $allHeadersStep2 = array_unique(array_merge($allHeadersStep2, array_keys($r)));

// Fill missing columns
foreach ($step1Rows as &$r) foreach ($allHeadersStep1 as $h) if (!isset($r[$h])) $r[$h] = '';
foreach ($step2Rows as &$r) foreach ($allHeadersStep2 as $h) if (!isset($r[$h])) $r[$h] = '';

// Write Step 1 CSV (products + options)
$writer1 = Writer::createFromPath($step1Csv, 'w+');
$writer1->insertOne($allHeadersStep1);
foreach ($step1Rows as $r) {
    $rowToWrite = [];
    foreach ($allHeadersStep1 as $h) $rowToWrite[] = $r[$h];
    $writer1->insertOne($rowToWrite);
}

// Write Step 2 CSV (variations)
$writer2 = Writer::createFromPath($step2Csv, 'w+');
$writer2->insertOne($allHeadersStep2);
foreach ($step2Rows as $r) {
    $rowToWrite = [];
    foreach ($allHeadersStep2 as $h) $rowToWrite[] = $r[$h];
    $writer2->insertOne($rowToWrite);
}

// Log matched/unmatched products
$logContent = "Matched products (" . count($matchedProducts) . "):\n" . implode("\n", $matchedProducts) . "\n\n";
$logContent .= "Unmatched products (" . count($unmatchedProducts) . "):\n" . implode("\n", $unmatchedProducts) . "\n";
file_put_contents($logFile, $logContent);

echo "Step 1 CSV (products + options) generated: $step1Csv\n";
echo "Step 2 CSV (variations) generated: $step2Csv\n";
echo "Log file created: $logFile\n";
