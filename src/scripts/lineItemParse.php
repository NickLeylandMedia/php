<?php

require '../../vendor/autoload.php';

use League\Csv\Reader;

$orderFiles = [
    '../inputs/orders.csv',
    '../inputs/orders_1.csv',
    '../inputs/orders_2.csv',
    '../inputs/orders_3.csv'
];

$orderNumbersFile = '../inputs/numbers.csv';
$outputFolder = '../outputs';

// Make sure outputs folder exists
if (!is_dir($outputFolder)) {
    mkdir($outputFolder, 0777, true);
}

// --- Load allowed order numbers ---
if (!file_exists($orderNumbersFile)) {
    die("❌ Could not find order numbers CSV: $orderNumbersFile\n");
}

$csv = Reader::createFromPath($orderNumbersFile, 'r');
$csv->setHeaderOffset(0);
$records = $csv->getRecords();

$allowedOrderNumbers = [];
foreach ($records as $record) {
    $allowedOrderNumbers[] = $record['Number']; // adjust column name if needed
}
$allowedOrderNumbers = array_unique($allowedOrderNumbers);

// --- Parse all order CSVs and combine ---
$orders = [];

foreach ($orderFiles as $ordersCsvFile) {
    if (!file_exists($ordersCsvFile)) {
        echo "⚠️ File not found, skipping: $ordersCsvFile\n";
        continue;
    }

    $csv = Reader::createFromPath($ordersCsvFile, 'r');
    $csv->setHeaderOffset(0);
    $records = $csv->getRecords();

    foreach ($records as $record) {
        $orderNumber = $record['Name'];

        if (!in_array($orderNumber, $allowedOrderNumbers)) {
            continue; // skip orders not in allowed list
        }

        if (!isset($orders[$orderNumber])) {
            $orders[$orderNumber] = [
                'order_number' => $orderNumber,
                'line_items'   => []
            ];
        }

        $orders[$orderNumber]['line_items'][] = [
            'name'     => $record['Line: Name'],
            'quantity' => $record['Line: Quantity']
        ];
    }
}

// --- Output JSON ---
$timestamp = date('Ymd_His');
$outputJsonFile = $outputFolder . "/line_items_sales_combined_{$timestamp}.json";
file_put_contents($outputJsonFile, json_encode(array_values($orders), JSON_PRETTY_PRINT));

echo "✅ Combined line item sales JSON written to: $outputJsonFile\n";
