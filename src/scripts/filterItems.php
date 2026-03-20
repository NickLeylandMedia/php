<?php

require '../../vendor/autoload.php';

use League\Csv\Reader;

$inputJsonFile = '../outputs/orders.json';
$orderNumbersFile = '../inputs/numbers.csv';
$outputFolder = '../outputs';

// make sure outputs folder exists
if (!is_dir($outputFolder)) {
    mkdir($outputFolder, 0777, true);
}

// --- Load existing orders from JSON ---
if (!file_exists($inputJsonFile)) {
    die("❌ Could not find input JSON: $inputJsonFile\n");
}

$orders = json_decode(file_get_contents($inputJsonFile), true);

// --- Load order numbers from CSV ---
if (!file_exists($orderNumbersFile)) {
    die("❌ Could not find order numbers CSV: $orderNumbersFile\n");
}

$csv = Reader::createFromPath($orderNumbersFile, 'r');
$csv->setHeaderOffset(0); // assumes first row is header
$records = $csv->getRecords();

$allowedOrderNumbers = [];
foreach ($records as $record) {
    // adjust if your column is named differently
    $allowedOrderNumbers[] = $record['Number'];
}
$allowedOrderNumbers = array_unique($allowedOrderNumbers);

// --- Filter orders ---
$filtered = array_values(array_filter($orders, function ($order) use ($allowedOrderNumbers) {
    // remove if not in allowed list
    if (!in_array($order['order_number'], $allowedOrderNumbers)) {
        return false;
    }

    // normalize total price to numeric and filter out zero
    $price = floatval($order['total_price']);
    if ($price <= 0) {
        return false;
    }

    return true;
}));

// --- Output JSON with unique name ---
$timestamp = date('Ymd_His');
$outputFile = $outputFolder . "/orders_filtered_{$timestamp}.json";
file_put_contents($outputFile, json_encode($filtered, JSON_PRETTY_PRINT));

echo "✅ Filtered orders written to: $outputFile\n";
