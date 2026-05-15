#!/usr/bin/env php
<?php

// ─── Configuration ────────────────────────────────────────────────────────────

$inputFile  = '../inputs/orders/inv.csv';
$columnName = 'Variant SKU';
$uniqueOnly = true;

$delimiter = ',';
$enclosure = '"';

// ─── Open file ────────────────────────────────────────────────────────────────

$fh = fopen($inputFile, 'r');
if ($fh === false) {
    fail("Could not open file: $inputFile");
}

// ─── Find column index ────────────────────────────────────────────────────────

$headers = fgetcsv($fh, 0, $delimiter, $enclosure);
if ($headers === false || $headers === null) {
    fail("Could not read headers from: $inputFile");
}

$headers     = array_map('trim', $headers);
$columnIndex = array_search($columnName, $headers);

if ($columnIndex === false) {
    fclose($fh);
    echo "Column \"$columnName\" not found.\n";
    echo "Available columns:\n";
    foreach ($headers as $h) {
        echo "  - $h\n";
    }
    exit(1);
}

// ─── Extract values ───────────────────────────────────────────────────────────

$values = [];

while (($row = fgetcsv($fh, 0, $delimiter, $enclosure)) !== false) {
    if ($row === [null] || implode('', $row) === '') {
        continue;
    }
    if (isset($row[$columnIndex])) {
        $values[] = trim($row[$columnIndex]);
    }
}

fclose($fh);

if ($uniqueOnly) {
    $values = array_values(array_unique($values));
}

// ─── Output ───────────────────────────────────────────────────────────────────

$outputFile = '../outputs/invSkus.json';

file_put_contents($outputFile, json_encode($values, JSON_PRETTY_PRINT));

$label = $uniqueOnly ? 'unique value(s)' : 'value(s)';
echo "Extracted " . count($values) . " $label from \"$columnName\" → $outputFile\n";

// ─── Helpers ──────────────────────────────────────────────────────────────────

function fail(string $msg): never
{
    fwrite(STDERR, "ERROR: $msg\n");
    exit(1);
}
