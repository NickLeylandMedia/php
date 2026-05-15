#!/usr/bin/env php
<?php

// ─── Configuration ────────────────────────────────────────────────────────────

$unsoldSkusFile = '../inputs/unsold.json';
$inventoryFile  = '../inputs/orders/inv.csv';
$outputFile     = '../outputs/unsold_in_stock.csv';

$skuColumn = 'Variant SKU';
$qtyColumn = 'Variant Inventory Qty';

$delimiter = ',';
$enclosure = '"';

// ─── Load unsold SKUs ─────────────────────────────────────────────────────────

$unsoldSkus = loadJson($unsoldSkusFile);
$unsoldSet  = array_flip($unsoldSkus); // for O(1) lookups

// ─── Open inventory CSV ───────────────────────────────────────────────────────

$fh = fopen($inventoryFile, 'r');
if ($fh === false) {
    fail("Could not open inventory file: $inventoryFile");
}

$headers = fgetcsv($fh, 0, $delimiter, $enclosure);
if ($headers === false || $headers === null) {
    fail("Could not read headers from: $inventoryFile");
}

$headers  = array_map('trim', $headers);
$skuIndex = array_search($skuColumn, $headers);
$qtyIndex = array_search($qtyColumn, $headers);

if ($skuIndex === false) {
    fail("Column \"$skuColumn\" not found in inventory CSV.");
}
if ($qtyIndex === false) {
    fail("Column \"$qtyColumn\" not found in inventory CSV.");
}

// ─── Cross-reference ──────────────────────────────────────────────────────────

$results = [];

while (($row = fgetcsv($fh, 0, $delimiter, $enclosure)) !== false) {
    if ($row === [null] || implode('', $row) === '') {
        continue;
    }

    $sku = trim($row[$skuIndex] ?? '');
    $qty = intval($row[$qtyIndex] ?? 0);

    if ($sku === '' || $qty <= 0) {
        continue;
    }

    if (isset($unsoldSet[$sku])) {
        $results[$sku] = $qty;
    }
}

fclose($fh);

// ─── Output ───────────────────────────────────────────────────────────────────

$out = fopen($outputFile, 'w');
if ($out === false) {
    fail("Could not open output file for writing: $outputFile");
}

fputcsv($out, ['Variant SKU', 'Variant Inventory Qty']);
foreach ($results as $sku => $qty) {
    fputcsv($out, [$sku, $qty]);
}

fclose($out);

echo "Unsold SKUs checked: " . count($unsoldSkus) . "\n";
echo "Unsold + in stock:   " . count($results)     . "\n";
echo "\nOutput written to: $outputFile\n";

// ─── Helpers ──────────────────────────────────────────────────────────────────

function loadJson(string $path): array
{
    if (!file_exists($path)) {
        fail("File not found: $path");
    }

    $raw = file_get_contents($path);
    if ($raw === false) {
        fail("Could not read file: $path");
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        fail("Invalid JSON or not an array in: $path");
    }

    return array_map('trim', $data);
}

function fail(string $msg): never
{
    fwrite(STDERR, "ERROR: $msg\n");
    exit(1);
}
