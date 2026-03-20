<?php
require '../../vendor/autoload.php';

use League\Csv\Reader;
use League\Csv\Writer;

// Define file paths (one directory above this script in "inputs/")
$baseDir = __DIR__ . '/../inputs/';
$locationFile = $baseDir . 'location.csv';
$salesFile    = $baseDir . 'sales.csv';
$outputFile   = __DIR__ . '/../outputs/merged.csv';

// Load location.csv
$locationCsv = Reader::createFromPath($locationFile, 'r');
$locationCsv->setHeaderOffset(0);
$locationRecords = iterator_to_array($locationCsv->getRecords());

// Load sales.csv
$salesCsv = Reader::createFromPath($salesFile, 'r');
$salesCsv->setHeaderOffset(0);
$salesRecords = iterator_to_array($salesCsv->getRecords());

// Index sales by SKU
$salesBySku = [];
foreach ($salesRecords as $row) {
    $sku = $row['Product variant SKU'] ?? null;
    if ($sku) {
        $salesBySku[$sku] = $row;
    }
}

// Collect headers
$locationHeaders = $locationCsv->getHeader();
$salesHeaders = $salesCsv->getHeader();

// Only take sales headers that are not already in location.csv
$salesHeadersToAdd = array_filter($salesHeaders, fn($h) => !in_array($h, $locationHeaders));

// Final header order
$headers = array_merge($locationHeaders, $salesHeadersToAdd);

// Build merged dataset
$merged = [];
foreach ($locationRecords as $locRow) {
    $sku = $locRow['Product variant SKU'] ?? null;
    if ($sku && isset($salesBySku[$sku])) {
        $salesRow = $salesBySku[$sku];

        // Start with location row
        $mergedRow = $locRow;

        // Add only non-duplicate sales columns
        foreach ($salesHeadersToAdd as $h) {
            $mergedRow[$h] = $salesRow[$h] ?? '';
        }

        $merged[] = $mergedRow;
    }
}

// Write output CSV
$outputCsv = Writer::createFromPath($outputFile, 'w+');
$outputCsv->insertOne($headers);
$outputCsv->insertAll($merged);

echo "✅ Merged report created: $outputFile\n";
