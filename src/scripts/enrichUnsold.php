#!/usr/bin/env php
<?php

// ─── Configuration ────────────────────────────────────────────────────────────

$unsoldFile    = '../inputs/uis.csv';
$inventoryFile = '../inputs/orders/inv.csv';
$outputFile    = '../outputs/unsold_in_stock_titled.csv';

$matchColumn = 'Variant SKU';
$titleColumn = 'Title';

$delimiter = ',';
$enclosure = '"';

// ─── Build SKU → Title lookup from inventory ──────────────────────────────────

$fh = fopen($inventoryFile, 'r');
if ($fh === false) {
    fail("Could not open inventory file: $inventoryFile");
}

$headers = fgetcsv($fh, 0, $delimiter, $enclosure);
if ($headers === false || $headers === null) {
    fail("Could not read headers from: $inventoryFile");
}

$headers   = array_map('trim', $headers);
$skuIndex  = array_search($matchColumn, $headers);
$titleIndex = array_search($titleColumn, $headers);

if ($skuIndex === false) {
    fail("Column \"$matchColumn\" not found in inventory CSV.");
}
if ($titleIndex === false) {
    fail("Column \"$titleColumn\" not found in inventory CSV.");
}

$titleLookup = [];

while (($row = fgetcsv($fh, 0, $delimiter, $enclosure)) !== false) {
    if ($row === [null] || implode('', $row) === '') {
        continue;
    }
    $sku   = trim($row[$skuIndex] ?? '');
    $title = trim($row[$titleIndex] ?? '');
    if ($sku !== '' && $title !== '') {
        $titleLookup[$sku] = $title;
    }
}

fclose($fh);

// ─── Read unsold CSV and enrich with Title ────────────────────────────────────

$in = fopen($unsoldFile, 'r');
if ($in === false) {
    fail("Could not open unsold file: $unsoldFile");
}

$out = fopen($outputFile, 'w');
if ($out === false) {
    fail("Could not open output file for writing: $outputFile");
}

// Write new header
$inHeaders = fgetcsv($in, 0, $delimiter, $enclosure);
fputcsv($out, array_merge($inHeaders, [$titleColumn]));

$matched   = 0;
$unmatched = 0;

while (($row = fgetcsv($in, 0, $delimiter, $enclosure)) !== false) {
    if ($row === [null] || implode('', $row) === '') {
        continue;
    }
    $sku   = trim($row[0]);
    $title = $titleLookup[$sku] ?? '';

    if ($title === '') {
        $unmatched++;
    } else {
        $matched++;
    }

    fputcsv($out, array_merge($row, [$title]));
}

fclose($in);
fclose($out);

// ─── Summary ──────────────────────────────────────────────────────────────────

echo "Matched with title:   $matched\n";
echo "No title found:       $unmatched\n";
echo "\nOutput written to: $outputFile\n";

// ─── Helpers ──────────────────────────────────────────────────────────────────

function fail(string $msg): never
{
    fwrite(STDERR, "ERROR: $msg\n");
    exit(1);
}
