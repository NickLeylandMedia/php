<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use League\Csv\Reader;
use League\Csv\Exception;

// Paths
$inputFile = __DIR__ . '/../inputs/master.csv';
$outputFile = __DIR__ . '/../outputs/grouped.json';

try {
    // Load CSV
    $csv = Reader::createFromPath($inputFile, 'r');
    $csv->setHeaderOffset(0); // use first row as header

    $records = $csv->getRecords(); // iterable of associative arrays

    $grouped = [];

    foreach ($records as $row) {
        $brand = trim($row['Brand']);
        $model = trim($row['Model']);
        $color = trim($row['Color']);

        if ($brand === '' || $model === '' || $color === '') {
            continue; // skip empty rows
        }

        // Use "Brand - Model" as key
        $key = "$brand - $model";

        // Initialize array if key not seen yet
        if (!isset($grouped[$key])) {
            $grouped[$key] = [];
        }

        // Add color if not already in array
        if (!in_array($color, $grouped[$key])) {
            $grouped[$key][] = $color;
        }
    }

    // Sort colors alphabetically for consistency (optional)
    foreach ($grouped as &$colors) {
        sort($colors);
    }

    // Save to JSON
    file_put_contents($outputFile, json_encode($grouped, JSON_PRETTY_PRINT));

    echo "Grouping complete! Output saved to: $outputFile" . PHP_EOL;
} catch (Exception $e) {
    echo "Error reading CSV: " . $e->getMessage() . PHP_EOL;
}
