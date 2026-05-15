#!/usr/bin/env php
<?php

// ─── Configuration ────────────────────────────────────────────────────────────

$allSkusFile  = '../inputs/invSkus.json';
$soldSkusFile = '../inputs/soldSkus.json';
$outputFile   = '../outputs/unsold.json';

// ─── Load JSON files ──────────────────────────────────────────────────────────

$allSkus  = loadJson($allSkusFile);
$soldSkus = loadJson($soldSkusFile);

// ─── Compare ──────────────────────────────────────────────────────────────────

$unsoldSkus = array_values(array_diff($allSkus, $soldSkus));

// ─── Output ───────────────────────────────────────────────────────────────────

file_put_contents($outputFile, json_encode($unsoldSkus, JSON_PRETTY_PRINT));

echo "Total SKUs:  " . count($allSkus)   . "\n";
echo "Sold SKUs:   " . count($soldSkus)  . "\n";
echo "Unsold SKUs: " . count($unsoldSkus) . "\n";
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
