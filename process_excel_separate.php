<?php
// process_excel.php
// Include Composer's autoloader
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;


/**
 * Helper to get a cell using a column index and row number.
 */
function getCell($sheet, $col, $row) {
    $colLetter = Coordinate::stringFromColumnIndex($col);
    return $sheet->getCell($colLetter . $row);
}

/**
 * Helper to set a cell value using a column index and row number.
 */
function setCellValueByColumnAndRow($sheet, $col, $row, $value) {
    $colLetter = Coordinate::stringFromColumnIndex($col);
    $sheet->setCellValue($colLetter . $row, $value);
}

/**
 * Convert a cell value to a trimmed string.
 * If the value is numeric and a float with no fractional part,
 * convert it to an integer string.
 */
function formatValue($cellValue) {
    if ($cellValue === null || $cellValue === "") {
        return "";
    }
    $cellValue = trim($cellValue);
    if (is_numeric($cellValue)) {
        if (floatval($cellValue) == intval($cellValue)) {
            return strval(intval($cellValue));
        } else {
            return strval($cellValue);
        }
    }
    return $cellValue;
}

/**
 * Process a string in the format "0,45 *   5 =  2,25"
 * Returns an array: [tps_u, quantity, tps_total]
 */
function processNextValue($value) {
    $parts = explode('*', $value);
    if (count($parts) < 2) {
        return [null, null, null];
    }
    $tps_u_raw = trim($parts[0] ?? '');
    $tps_u = str_replace(",", ".", $tps_u_raw);
    $remaining = trim(implode('*', array_slice($parts, 1)));
    $eq_parts = explode('=', $remaining);
    if (count($eq_parts) < 2) {
        return [null, null, null];
    }
    $quantity_raw = trim($eq_parts[0] ?? '');
    $tps_total_raw = trim($eq_parts[1] ?? '');
    $quantity = str_replace(",", ".", $quantity_raw);
    $tps_total = str_replace(",", ".", $tps_total_raw);
    return [$tps_u, $quantity, $tps_total];
}

/**
 * Starting from row (startRow+1) in the given column,
 * return the first non-empty cell's row index and its value.
 */
function findNextNonEmptyCellOffset($sheet, $startRow, $col) {
    $highestRow = $sheet->getHighestDataRow();
    for ($r = $startRow + 1; $r <= $highestRow; $r++) {
        $cellValue = getCell($sheet, $col, $r)->getValue();
        if ($cellValue !== null && trim($cellValue ?? '') !== "") {
            return [$r, trim($cellValue ?? '')];
        }
    }
    return [null, null];
}

/**
 * For a block starting at (startRow, startCol) with the given marker:
 * - Use the cell (startRow, startCol+1) as the header.
 * - Search downward in that column for the first non-empty cell as the operation.
 * Returns: [modelRow, operation, headerValue]
 */
function findModelGroupStartOffset($sheet, $startRow, $startCol, $marker) {
    $headerCell = getCell($sheet, $startCol + 1, $startRow)->getValue();
    if ($headerCell === null || trim($headerCell ?? '') === "") {
        return [null, null, null];
    }
    $modele = trim($headerCell ?? '');
    $highestRow = $sheet->getHighestDataRow();
    for ($r = $startRow + 1; $r <= $highestRow; $r++) {
        $cellValue = getCell($sheet, $startCol + 1, $r)->getValue();
        if ($cellValue !== null && trim($cellValue ?? '') !== "") {
            $operation = trim($cellValue ?? '');
            return [$r, $operation, $modele];
        }
    }
    return [null, null, $modele];
}

/**
 * Given the row index where the header group starts (modelRow)
 * and the base column,
 * extract:
 * - numero_operation: cell at baseCol + 3
 * - prg:                baseCol + 4
 * - odf:                baseCol + 5
 * - pointure (shoe size): baseCol + 6
 */
function extractOperationDataOffset($sheet, $modelRow, $baseCol) {
    $numero_operation = $prg = $odf = $pointure = "";
    try {
        $numero_operation = getCell($sheet, $baseCol + 3, $modelRow)->getValue();
    } catch (Exception $e) {}
    try {
        $prg = getCell($sheet, $baseCol + 4, $modelRow)->getValue();
    } catch (Exception $e) {}
    try {
        $odf = getCell($sheet, $baseCol + 5, $modelRow)->getValue();
    } catch (Exception $e) {}
    try {
        $rawPt = getCell($sheet, $baseCol + 6, $modelRow)->getValue();
        $pointure = $rawPt === null ? "" : trim($rawPt);
    } catch (Exception $e) {}

    return [
        formatValue($numero_operation),
        formatValue($prg),
        formatValue($odf),
        $pointure
    ];
}

/**
 * Process one block of data given its starting cell (startRow, startCol).
 * Uses the provided $marker to determine the start of a block.
 */
function processBlock($sheet, $startRow, $startCol, $marker) {
    $cellValue = getCell($sheet, $startCol, $startRow)->getValue();
    if (trim($cellValue ?? '') !== $marker) {
        return null;
    }

    list($nextRow, $nextValue) = findNextNonEmptyCellOffset($sheet, $startRow, $startCol);
    if ($nextValue === null) {
        return null;
    }
    list($tps_u, $quantity, $tps_total) = processNextValue($nextValue);

    list($modelRow, $operation, $modele) = findModelGroupStartOffset($sheet, $startRow, $startCol, $marker);
    if ($modelRow === null) {
        return null;
    }

    list($numero_operation, $prg, $odf, $pointure) = extractOperationDataOffset($sheet, $modelRow, $startCol + 1);

    list($barcodeRow, $barcodeValue) =
        findNextNonEmptyCellOffset($sheet, $modelRow, $startCol + 1);
    $barcode = trim($barcodeValue ?? '');

    return [
        "atelier"          => trim($cellValue ?? ''),
        "modele"           => $modele,
        "prg"              => $prg,
        "odf"              => $odf,
        "operation"        => $operation,
        "numero_operation" => $numero_operation,
        "pointure"         => $pointure,
        "tps_u"            => $tps_u,
        "quantity"         => $quantity,
        "tps_total"        => $tps_total,
        "barcode_number"   => $barcode,
        "block_start"      => [$startRow, $startCol],
        "model_group_start"=> [$modelRow, $startCol + 1],
    ];
}

/**
 * Reads the given Excel file and processes all blocks.
 * Scans columns A, P, and AE in top-down order for the marker.
 */
function processAllBlocks($xlsFile, $marker) {
    $blocks = [];
    try {
        $spreadsheet = IOFactory::load($xlsFile);
    } catch (Exception $e) {
        return [];
    }
    $sheet = $spreadsheet->getActiveSheet();
    $highestRow = $sheet->getHighestDataRow();
    $columnsToCheck = [1, 16, 31]; // A, P, AE

    foreach ($columnsToCheck as $col) {
        for ($r = 1; $r <= $highestRow; $r++) {
            $cellValue = getCell($sheet, $col, $r)->getValue();
            if (trim($cellValue ?? '') === $marker) {
                $block = processBlock($sheet, $r, $col, $marker);
                if ($block !== null) {
                    $blocks[] = $block;
                }
            }
        }
    }
    return $blocks;
}

/**
 * Saves the processed blocks to an XLSX file.
 * Combines identical composite keys and then sorts the final rows.
 */
function saveBlocksToExcel($blocks, $outputFile) {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // Headers (now including Pointure)
    $headers = [
        "Atelier", "Modèle", "Prg", "Odf",
        "Opération", "Numéro opération", "Pointure",
        "Tps U", "Quantité", "Tps total", "Barcode number"
    ];
    foreach ($headers as $i => $header) {
        setCellValueByColumnAndRow($sheet, $i + 1, 1, $header);
    }

    // Column widths
    $sheet->getColumnDimension('B')->setWidth(20);
    $sheet->getColumnDimension('E')->setWidth(35);
    $sheet->getColumnDimension('F')->setWidth(15);

    // Combine by composite key (including pointure)
    $combined = [];
    foreach ($blocks as $block) {
        $key = "{$block['prg']}|{$block['odf']}|{$block['operation']}|{$block['numero_operation']}|{$block['pointure']}";
        if (isset($combined[$key])) {
            $combined[$key]['quantity']  += floatval($block['quantity']);
            $combined[$key]['tps_total'] += floatval($block['tps_total']);
        } else {
            $combined[$key] = $block;
            $combined[$key]['quantity']  = floatval($block['quantity']);
            $combined[$key]['tps_total'] = floatval($block['tps_total']);
        }
    }
    $combinedBlocks = array_values($combined);

    // Sort by Prg, then Odf, then Numéro opération, then Pointure
    usort($combinedBlocks, function($a, $b) {
        $cmp = strnatcmp($a['prg'], $b['prg']);
        if ($cmp !== 0) return $cmp;
        $cmp = strnatcmp($a['odf'], $b['odf']);
        if ($cmp !== 0) return $cmp;
        $cmp = strnatcmp($a['numero_operation'], $b['numero_operation']);
        if ($cmp !== 0) return $cmp;
        return strnatcmp($a['pointure'], $b['pointure']);
    });

    // Write rows
    $rowIndex = 2;
    foreach ($combinedBlocks as $block) {
        $odf_val = $block["odf"];
        if (ctype_digit($odf_val)) {
            $odf_val = str_pad($odf_val, 4, "0", STR_PAD_LEFT);
        }
        $values = [
            $block["atelier"],
            $block["modele"],
            $block["prg"],
            $odf_val,
            $block["operation"],
            $block["numero_operation"],
            $block["pointure"],
            $block["tps_u"],
            $block["quantity"],
            $block["tps_total"],
            $block["barcode_number"]
        ];
        foreach ($values as $i => $val) {
            setCellValueByColumnAndRow($sheet, $i + 1, $rowIndex, $val);
        }
        $rowIndex++;
    }

    // figure out where the barcode column sits
    $barcodeColIndex  = count($headers);               // now 11
    $barcodeColLetter = Coordinate::stringFromColumnIndex($barcodeColIndex);
    $lastDataRow      = $rowIndex - 1;                 // rowIndex ended at N+1

    $sheet
        ->getStyle("{$barcodeColLetter}2:{$barcodeColLetter}{$lastDataRow}")
        ->getNumberFormat()
        ->setFormatCode(NumberFormat::FORMAT_NUMBER);


    $writer = new Xlsx($spreadsheet);
    $writer->save($outputFile);
    echo "Les données ont été enregistrées avec succès dans ce fichier : $outputFile\n";
}

// Main execution block

$basePath = __DIR__;

// Get marker from argv or POST (default "PA")
$marker = "PA";
if (isset($argv[1]) && trim($argv[1]) !== "") {
    $marker = trim($argv[1]);
} elseif (isset($_POST['block_marker']) && trim($_POST['block_marker']) !== "") {
    $marker = trim($_POST['block_marker']);
}

$uploadDir = "$basePath/uploads";
$inputFiles = array_merge(
    glob("$uploadDir/Tickets d'activités*.xls"),
    glob("$uploadDir/Tickets d'activités*.XLS"),
    glob("$uploadDir/Tickets d'activités*.xlsx"),
    glob("$uploadDir/Tickets d'activités*.XLSX")
);

usort($inputFiles, function($a, $b) {
    $aBase = basename($a);
    $bBase = basename($b);
    $pattern = "/^Tickets d'activités(\\.xls|\\.xlsx)$/i";
    $aIsBase = preg_match($pattern, $aBase);
    $bIsBase = preg_match($pattern, $bBase);
    if ($aIsBase && !$bIsBase) return -1;
    if (!$aIsBase && $bIsBase) return 1;
    return strcasecmp($aBase, $bBase);
});

if (empty($inputFiles)) {
    echo "Aucun fichier trouvé dans uploads pour le pattern Tickets d'activités*.[xX][lL][sS]\n";
    exit;
}

$downloadDir = "$basePath/download";
if (!is_dir($downloadDir)) mkdir($downloadDir, 0777, true);
$outputFile = "$downloadDir/Input_qrcode.xlsx";

$allBlocks = [];
foreach ($inputFiles as $infile) {
    $blocks = processAllBlocks($infile, $marker);
    $allBlocks = array_merge($allBlocks, $blocks);
}

saveBlocksToExcel($allBlocks, $outputFile);
