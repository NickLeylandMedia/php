<?php

$inputFolder = '../inputs';
$files = [
    'filtered_1.json',
    'filtered_2.json',
    'filtered_3.json',
    'filtered_4.json'
];

$grandTotal = 0;

foreach ($files as $file) {
    $path = $inputFolder . '/' . $file;

    if (!file_exists($path)) {
        echo "❌ File not found: $path\n";
        continue;
    }

    $orders = json_decode(file_get_contents($path), true);

    $sum = 0;
    foreach ($orders as $order) {
        $sum += floatval($order['total_price']);
    }

    echo "📊 {$file} total: " . number_format($sum, 2) . "\n";

    $grandTotal += $sum;
}

echo "💰 Grand total of all files: " . number_format($grandTotal, 2) . "\n";
