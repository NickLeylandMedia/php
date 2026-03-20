<?php

require '../../vendor/autoload.php';

use League\Csv\Reader;

// Input/output files
$shimFile = __DIR__ . "/../inputs/shimprice.csv";
$allProdsFile = __DIR__ . "/../inputs/allprods.csv";
$outputFile = __DIR__ . "/../outputs/price_mismatches.csv";

// Helper to clean/normalize price
function normalizePrice($value)
{
    // Remove $ signs, commas, and spaces
    $clean = preg_replace('/[^\d.\-]/', '', $value);
    return round((float)$clean, 2); // round to 2 decimals
}

// Load shimprice.csv into associative array keyed by SKU
$shimData = [];
if (($handle = fopen($shimFile, "r")) !== false) {
    $headers = fgetcsv($handle);
    $skuIndex = array_search("Model/SKU", $headers);
    $priceIndex = array_search("MSRP", $headers);

    if ($skuIndex === false || $priceIndex === false) {
        die("Could not find required columns in shimprice.csv\n");
    }

    while (($row = fgetcsv($handle)) !== false) {
        $sku = trim($row[$skuIndex]);
        $price = normalizePrice($row[$priceIndex]);
        $shimData[$sku] = $price;
    }
    fclose($handle);
} else {
    die("Failed to open $shimFile\n");
}

// Open allprods.csv and compare
$mismatches = [];
if (($handle = fopen($allProdsFile, "r")) !== false) {
    $headers = fgetcsv($handle);
    $skuIndex = array_search("Variant SKU", $headers);
    $priceIndex = array_search("Variant Price", $headers);

    if ($skuIndex === false || $priceIndex === false) {
        die("Could not find required columns in allprods.csv\n");
    }

    while (($row = fgetcsv($handle)) !== false) {
        $sku = trim($row[$skuIndex]);
        $price = normalizePrice($row[$priceIndex]);

        if (isset($shimData[$sku])) {
            $shimPrice = $shimData[$sku];

            // Only mark as mismatch if they are truly different
            if ($shimPrice !== $price) {
                $mismatches[] = [$sku, $shimPrice, $price];
            }
        }
    }
    fclose($handle);
} else {
    die("Failed to open $allProdsFile\n");
}

// Write mismatches to output CSV (only mismatches + header)
if (($handle = fopen($outputFile, "w")) !== false) {
    fputcsv($handle, ["SKU", "Shim Price (MSRP)", "Allprods Price (Variant Price)"]);

    foreach ($mismatches as $row) {
        fputcsv($handle, $row);
    }
    fclose($handle);
    echo count($mismatches) . " mismatches exported to $outputFile\n";
} else {
    die("Failed to write $outputFile\n");
}
