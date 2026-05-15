#!/usr/bin/env php
<?php

// ─── Configuration ────────────────────────────────────────────────────────────

$inputFiles = [
    '../inputs/orders/ord1.csv',
    '../inputs/orders/ord2.csv',
    '../inputs/orders/ord3.csv',
    '../inputs/orders/ord4.csv',
    '../inputs/orders/ord5.csv',
    '../inputs/orders/ord6.csv',
];

$outputFile = '../outputs/combinedOrds.csv';

$delimiter = ',';
$enclosure = '"';

// ─── Validate input files ─────────────────────────────────────────────────────

$validFiles = [];
foreach ($inputFiles as $file) {
    if (!file_exists($file)) {
        fail("File not found: $file");
    }
    if (!is_readable($file)) {
        fail("File not readable: $file");
    }
    if (filesize($file) === 0) {
        fail("File is empty: $file");
    }
    $validFiles[] = $file;
}

// ─── Read and validate headers ────────────────────────────────────────────────

$referenceHeaders = null;
$referenceFile    = null;

foreach ($validFiles as $file) {
    $fh = fopen($file, 'r');
    if ($fh === false) {
        fail("Could not open file: $file");
    }
    $headers = fgetcsv($fh, 0, $delimiter, $enclosure);
    fclose($fh);

    if ($headers === false || $headers === null) {
        fail("Could not read headers from: $file");
    }

    $normalized = array_map('trim', $headers);

    if ($referenceHeaders === null) {
        $referenceHeaders = $normalized;
        $referenceFile    = $file;
    } elseif ($normalized !== $referenceHeaders) {
        echo "Header mismatch detected!\n";
        echo "  Reference ($referenceFile): " . implode(', ', $referenceHeaders) . "\n";
        echo "  Mismatched ($file):         " . implode(', ', $normalized) . "\n";
        exit(1);
    }
}

// ─── Write output ─────────────────────────────────────────────────────────────

$out = fopen($outputFile, 'w');
if ($out === false) {
    fail("Could not open output file for writing: $outputFile");
}

fputcsv($out, $referenceHeaders, $delimiter, $enclosure);

$totalRows = 0;

foreach ($validFiles as $file) {
    $fh = fopen($file, 'r');
    if ($fh === false) {
        fail("Could not open for reading: $file");
    }

    fgetcsv($fh, 0, $delimiter, $enclosure); // skip header

    $fileRows = 0;
    while (($row = fgetcsv($fh, 0, $delimiter, $enclosure)) !== false) {
        if ($row === [null] || implode('', $row) === '') {
            continue;
        }
        fputcsv($out, $row, $delimiter, $enclosure);
        $fileRows++;
    }

    fclose($fh);

    echo "✓ $file — $fileRows row(s)\n";
    $totalRows += $fileRows;
}

fclose($out);

echo "\nDone! $totalRows total row(s) written to: $outputFile\n";

// ─── Helpers ──────────────────────────────────────────────────────────────────

function fail(string $msg): never
{
    fwrite(STDERR, "ERROR: $msg\n");
    exit(1);
}
