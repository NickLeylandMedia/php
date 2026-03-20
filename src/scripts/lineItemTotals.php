<?php

$inputJsonFile = '../inputs/combined.json'; // adjust if your filename has timestamp
$outputFolder = '../outputs';

// Make sure outputs folder exists
if (!is_dir($outputFolder)) {
    mkdir($outputFolder, 0777, true);
}

// --- Load combined orders JSON ---
if (!file_exists($inputJsonFile)) {
    die("❌ Could not find input JSON: $inputJsonFile\n");
}

$orders = json_decode(file_get_contents($inputJsonFile), true);

// --- Aggregate line items ---
$aggregated = [];

foreach ($orders as $order) {
    foreach ($order['line_items'] as $item) {
        $name = $item['name'];
        $quantity = intval($item['quantity']);

        if (!isset($aggregated[$name])) {
            $aggregated[$name] = 0;
        }

        $aggregated[$name] += $quantity;
    }
}

// --- Prepare output array ---
$output = [];
foreach ($aggregated as $name => $quantity) {
    $output[] = [
        'name' => $name,
        'quantity' => $quantity
    ];
}

// --- Output JSON ---
$timestamp = date('Ymd_His');
$outputJsonFile = $outputFolder . "/line_items_totals_{$timestamp}.json";
file_put_contents($outputJsonFile, json_encode($output, JSON_PRETTY_PRINT));

echo "✅ Aggregated line item totals JSON written to: $outputJsonFile\n";
