<?php
require '../../vendor/autoload.php';

use League\Csv\Reader;
use League\Csv\Writer;

// Define input and output paths
$inputDir = __DIR__ . '/../inputs/';
$outputDir = __DIR__ . '/../outputs/';

$specsFile = $inputDir . 'specs.csv';
$catalogFile = $inputDir . 'catalog.csv';
$outputCatalogFile = $outputDir . 'catalog_updated.csv';
$successLogFile = $outputDir . 'success_log.csv';
$unmatchedLogFile = $outputDir . 'unmatched_log.csv';

// Ensure output directory exists
if (!is_dir($outputDir)) {
    mkdir($outputDir, 0755, true);
}

// Define column mappings
$columnMappings = [
    'Boat Weight Exact(lbs)' => 'product_attribute_{Boat Weight Exact(lbs)}',
    'Boat Weight (lbs)' => 'product_attribute_{Boat Weight (lbs)}',
    'Boat Length (feet, inches)' => ['product_attribute_{Boat Length (feet, inches)}', 'product_attribute_{Boat Length (feet, inches) Exact}'],
    'Boat Width (inches)' => 'product_attribute_{Boat Width (inches)}',
    'Boat Width (inches) Exact' => 'product_attribute_{Boat Width (inches) Exact}',
    'Capacity (lbs) Exact' => 'product_attribute_{Capacity (lbs) Exact}',
    'Primary Propulsion' => 'product_attribute_{Primary Propulsion}',
    'Single or Tandem' => 'product_attribute_{Single or Tandem}',
    'Sit-In, Sit-On-Top' => 'product_attribute_{Sit-In, Sit-On-Top}',
    'If Sit-in, Cockpit Size (LXW) inches)' => 'product_attribute_{If Sit-in, Cockpit Size (LXW) inches)}',
    'Seat' => 'product_attribute_Seat',
    'Construction Type' => 'product_attribute_{Construction Type}',
    'Type' => 'product_attribute_Type'
];

try {
    // Read specs.csv
    $specsReader = Reader::createFromPath($specsFile, 'r');
    $specsReader->setHeaderOffset(0);
    $specsRecords = $specsReader->getRecords();

    // Build lookup array from specs.csv
    $specsLookup = [];
    foreach ($specsRecords as $record) {
        $brand = trim($record['Brand'] ?? '');
        $model = trim($record['Model'] ?? '');

        if ($brand && $model) {
            $key = strtolower($brand . ' - ' . $model);
            $specsLookup[$key] = $record;
        }
    }

    // Read catalog.csv
    $catalogReader = Reader::createFromPath($catalogFile, 'r');
    $catalogReader->setHeaderOffset(0);
    $catalogHeaders = $catalogReader->getHeader();
    $catalogRecords = iterator_to_array($catalogReader->getRecords());

    // Prepare output arrays
    $updatedCatalog = [];
    $successLog = [];
    $unmatchedLog = [];

    // Process catalog records
    foreach ($catalogRecords as $index => $catalogRecord) {
        // Try to find matching column for Brand - Model format
        $matchKey = null;
        $matchedColumn = null;

        foreach ($catalogRecord as $colName => $value) {
            $normalized = strtolower(trim($value));
            if (isset($specsLookup[$normalized])) {
                $matchKey = $normalized;
                $matchedColumn = $colName;
                break;
            }
        }

        if ($matchKey && isset($specsLookup[$matchKey])) {
            // Match found - transplant data
            $specsData = $specsLookup[$matchKey];

            foreach ($columnMappings as $sourceCol => $targetCol) {
                if (isset($specsData[$sourceCol])) {
                    if (is_array($targetCol)) {
                        // Handle Boat Length which maps to two columns
                        foreach ($targetCol as $target) {
                            $catalogRecord[$target] = $specsData[$sourceCol];
                        }
                    } else {
                        $catalogRecord[$targetCol] = $specsData[$sourceCol];
                    }
                }
            }

            // Log success
            $successLog[] = [
                'catalog_row' => $index + 2, // +2 for header and 0-index
                'matched_key' => $matchKey,
                'matched_column' => $matchedColumn
            ];
        } else {
            // No match found - log unmatched
            $unmatchedLog[] = [
                'catalog_row' => $index + 2,
                'row_data' => json_encode($catalogRecord)
            ];
        }

        $updatedCatalog[] = $catalogRecord;
    }

    // Write updated catalog
    $catalogWriter = Writer::createFromPath($outputCatalogFile, 'w+');
    $catalogWriter->insertOne($catalogHeaders);
    $catalogWriter->insertAll($updatedCatalog);

    // Write success log
    if (!empty($successLog)) {
        $successWriter = Writer::createFromPath($successLogFile, 'w+');
        $successWriter->insertOne(['catalog_row', 'matched_key', 'matched_column']);
        $successWriter->insertAll($successLog);
        echo "Success log written: " . count($successLog) . " matches found.\n";
    }

    // Write unmatched log
    if (!empty($unmatchedLog)) {
        $unmatchedWriter = Writer::createFromPath($unmatchedLogFile, 'w+');
        $unmatchedWriter->insertOne(['catalog_row', 'row_data']);
        $unmatchedWriter->insertAll($unmatchedLog);
        echo "Unmatched log written: " . count($unmatchedLog) . " rows without matches.\n";
    }

    echo "\nProcessing complete!\n";
    echo "Total catalog rows processed: " . count($catalogRecords) . "\n";
    echo "Matched: " . count($successLog) . "\n";
    echo "Unmatched: " . count($unmatchedLog) . "\n";
    echo "\nOutput files:\n";
    echo "- Updated catalog: $outputCatalogFile\n";
    echo "- Success log: $successLogFile\n";
    echo "- Unmatched log: $unmatchedLogFile\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
