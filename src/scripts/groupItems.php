<?php

require '../../vendor/autoload.php';

use League\Csv\Reader;
use League\Csv\Writer;

$inputFile = '../inputs/orders.csv';
$outputFolder = '../outputs';

// make sure outputs folder exists
if (!is_dir($outputFolder)) {
    mkdir($outputFolder, 0777, true);
}

// Load CSV
$csv = Reader::createFromPath($inputFile, 'r');
$csv->setHeaderOffset(0);

$records = $csv->getRecords();

$orders = [];

// Group by order number
foreach ($records as $record) {
    $orderNumber = $record['Name'];

    if (!isset($orders[$orderNumber])) {
        $orders[$orderNumber] = [
            'order_number' => $orderNumber,
            'total_price'  => $record['Price: Current Total'],
            'line_items'   => [],
        ];
    }

    $orders[$orderNumber]['line_items'][] = [
        'name' => $record['Line: Name'],
    ];
}

// Re-index orders into a plain array
$orders = array_values($orders);

// --- Output JSON file ---
$jsonFile = $outputFolder . '/orders.json';
file_put_contents($jsonFile, json_encode($orders, JSON_PRETTY_PRINT));

// --- Output CSV file ---
// Flatten structure: each line item gets its own row
$csvFile = $outputFolder . '/orders.csv';
$writer = Writer::createFromPath($csvFile, 'w+');

// Write header
$writer->insertOne(['order_number', 'total_price', 'line_item']);

// Write rows
foreach ($orders as $order) {
    foreach ($order['line_items'] as $item) {
        $writer->insertOne([
            $order['order_number'],
            $order['total_price'],
            $item['name']
        ]);
    }
}

echo "✅ Done! Outputs written to: $jsonFile and $csvFile\n";
