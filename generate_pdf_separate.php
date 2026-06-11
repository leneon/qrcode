<?php
// generate_pdf.php
// Include Composer's autoloader
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
// TCPDF is in the global namespace

/**
 * Writes a debug message to generate_pdf_debug.txt.
 */
function debug_log($message) {
    $debugFile = __DIR__ . '/generate_pdf_debug.txt';
    file_put_contents($debugFile, date('[Y-m-d H:i:s] ') . $message . "\n", FILE_APPEND);
}

/**
 * Reads mapping from OPERATIONS_NUMBER.csv into an associative array.
 */
function loadOperationNumbers($csvFile) {
    debug_log("Loading operation numbers from: $csvFile");
    $mapping = [];
    if (!file_exists($csvFile)) {
        debug_log("Mapping CSV not found: $csvFile");
        return $mapping;
    }
    if (($handle = fopen($csvFile, 'r')) !== false) {
        $header = fgetcsv($handle);
        while (($row = fgetcsv($handle)) !== false) {
            list($line, $operation) = $row;
            $mapping[trim($operation)] = intval($line);
        }
        fclose($handle);
    }
    debug_log("Loaded " . count($mapping) . " operation numbers.");
    return $mapping;
}

/**
 * Reads the XLSX file and builds an array of data.
 */
function prepareDataList($xlsxFile) {
    debug_log("Reading XLSX file: $xlsxFile");
    $dataList = [];
    try {
        $spreadsheet = IOFactory::load($xlsxFile);
    } catch (Exception $e) {
        debug_log("Error reading Excel file: " . $e->getMessage());
        echo "Error reading Excel file: " . $e->getMessage() . "\n";
        return $dataList;
    }
    $sheet = $spreadsheet->getActiveSheet();
    $highestRow = $sheet->getHighestDataRow();
    $highestColumn = $sheet->getHighestDataColumn();
    $highestColumnIndex = Coordinate::columnIndexFromString($highestColumn);

    // Build header-to-index mapping
    $headers = [];
    for ($col = 1; $col <= $highestColumnIndex; $col++) {
        $headers[$col] = trim($sheet->getCell(Coordinate::stringFromColumnIndex($col) . '1')->getValue() ?? '');
    }
    debug_log("Headers: " . implode(", ", $headers));

    for ($row = 2; $row <= $highestRow; $row++) {
        $rowData = [];
        for ($col = 1; $col <= $highestColumnIndex; $col++) {
            $rowData[$headers[$col]] = trim($sheet->getCell(Coordinate::stringFromColumnIndex($col) . $row)->getValue() ?? '');
        }
        $atelier          = $rowData['Atelier'] ?? '';
        $modele           = $rowData['Modèle'] ?? '';
        $prg              = $rowData['Prg'] ?? '';
        $odf              = $rowData['Odf'] ?? '';
        $operation        = $rowData['Opération'] ?? '';
        $numero_operation = $rowData['Numéro opération'] ?? '';
        $tps_u            = $rowData['Tps U'] ?? '';
        $quantite         = $rowData['Quantité'] ?? '';
        $tps_total        = $rowData['Tps total'] ?? '';
        $code_value = "{$atelier};{$modele};{$prg};{$odf};{$operation};{$numero_operation};{$tps_u};{$quantite};{$tps_total}";
        $dataList[] = [
            'atelier'          => $atelier,
            'modele'           => $modele,
            'prg'              => $prg,
            'odf'              => $odf,
            'operation'        => $operation,
            'numero_operation' => $numero_operation,
            'tps_u'            => $tps_u,
            'quantite'         => $quantite,
            'tps_total'        => $tps_total,
            'code_value'       => $code_value
        ];
    }
    debug_log("Total labels processed: " . count($dataList));
    return $dataList;
}

/**
 * Generates a PDF with labels, grouping by Odf and drawing cut lines.
 */
function generateLabelsAbsolute($xlsxFile, $outputPDF, $offset_x_mm, $offset_y_mm) {
    debug_log("Starting PDF generation.");
    debug_log("Offset X: $offset_x_mm mm, Offset Y: $offset_y_mm mm");

    // Load data and mapping
    $dataList = prepareDataList($xlsxFile);
    $operationNumbers = loadOperationNumbers(__DIR__ . '/OPERATIONS_NUMBER.csv');

    if (empty($dataList)) {
        debug_log("No data to process from Excel.");
        echo "No data to process from Excel.\n";
        return;
    }
    // Group by Odf
    $groups = [];
    foreach ($dataList as $item) {
        $groups[$item['odf']][] = $item;
    }

    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(0, 0, 0);
    $pdf->SetAutoPageBreak(false);
    $pdf->AddPage();

    // Basic layout settings
    $offset_x    = $offset_x_mm;
    $offset_y    = $offset_y_mm;
    $pageWidth   = 210;
    $labelWidth  = 45;
    $labelHeight = 32;
    $spaceTop    = 11;
    $xPositions  = [23.5, 92.5, 163.5];
    $nbRowsPrint = 8;
    $labelsPerRow = count($xPositions);
    
    // Internal margins and text layout
    $marginInternal  = 2.5;
    $textAreaHeight  = ($labelHeight - 2 * $marginInternal) / 2;
    $lineHeight      = 3;
    $totalTextHeight = 4 * $lineHeight;

    $pdf->SetFont('helvetica', '', 6);

    $currentRow = 0;
    $currentCol = 0;

    foreach ($groups as $odf => $items) {
        $count      = count($items);
        $neededRows = (int)ceil($count / $labelsPerRow);
        if ($currentCol !== 0) { $currentRow++; $currentCol = 0; }
        if ($currentRow >= $nbRowsPrint) { $pdf->AddPage(); $currentRow = 0; }
        if ($neededRows > ($nbRowsPrint - $currentRow)) { $pdf->AddPage(); $currentRow = 0; $currentCol = 0; }
        // Top cut line
        $yLine = $spaceTop + $currentRow * $labelHeight + $offset_y;
        $pdf->Line(0, $yLine, $pageWidth, $yLine);

        $startRow = $currentRow;
        foreach ($items as $item) {
            $xLabel = $xPositions[$currentCol] + $offset_x;
            $yLabel = $spaceTop + $currentRow * $labelHeight + $offset_y;
            // Border
            $pdf->Rect($xLabel, $yLabel, $labelWidth, $labelHeight);

            // Text area
            $textStartY = $yLabel + $marginInternal + (($textAreaHeight - $totalTextHeight) / 2);
            $textX      = $xLabel + $marginInternal;
            $pdf->SetXY($textX, $textStartY);
            $pdf->Cell(0, $lineHeight, "Atelier: {$item['atelier']}-Modèle: {$item['modele']}", 0, 2);
            $pdf->Cell(0, $lineHeight, "Prg: {$item['prg']}-Odf: {$item['odf']}-N op: {$item['numero_operation']}", 0, 2);
            $pdf->Cell(0, $lineHeight, "Opération: {$item['operation']}", 0, 2);
            $pdf->Cell(0, $lineHeight, "Tps U: {$item['tps_u']}-Qté: {$item['quantite']}-Tps total: {$item['tps_total']}", 0, 2);

            // Big number and QR row
            $bigNumber = $operationNumbers[trim($item['operation'])] ?? 0;
            $bigNumWidth = 15; // width for big number cell in mm
            $qrGap = 1;       // gap between big number and QR in mm

            // Big number
            $pdf->SetFont('helvetica', 'B', 18);
            $pdf->SetXY($xLabel + $marginInternal, $yLabel + $marginInternal + $textAreaHeight + 2);
            $pdf->Cell($bigNumWidth, 10, (string)$bigNumber, 0, 0, 'L', false, '', 0, false, 'T', 'M');

            // QR code next to big number
            $pdf->SetFont('helvetica', '', 6);
            $qrSize = $textAreaHeight;
            $qrX    = $xLabel + $marginInternal + $bigNumWidth + $qrGap;
            $qrY    = $yLabel + $labelHeight - $marginInternal - $qrSize;
            $pdf->write2DBarcode(
                $item['code_value'], 'QRCODE,H',
                $qrX, $qrY, $qrSize, $qrSize,
                ['border'=>0,'padding'=>0,'fgcolor'=>[0,0,0],'bgcolor'=>false,'module_width'=>1],
                'N'
            );

            // Advance
            $currentCol++;
            if ($currentCol >= $labelsPerRow) { $currentCol = 0; $currentRow++; }
        }
        // Bottom cut line
        $endRow = $startRow + $neededRows - 1;
        $yLine = $spaceTop + ($endRow + 1) * $labelHeight + $offset_y;
        $pdf->Line(0, $yLine, $pageWidth, $yLine);
        if ($currentCol !== 0) { $currentRow++; $currentCol = 0; }
        if ($currentRow >= $nbRowsPrint) { $pdf->AddPage(); $currentRow = 0; $currentCol = 0; }
    }

    try {
        $pdf->Output($outputPDF, 'F');
        debug_log("PDF successfully generated: $outputPDF");
        echo "Fichier PDF généré : $outputPDF\n";
    } catch (Exception $e) {
        debug_log("Error generating PDF: " . $e->getMessage());
        echo "Error generating PDF: " . $e->getMessage() . "\n";
    }
}

function main() {
    debug_log("generate_pdf.php started.");
    $currentDir = __DIR__;
    $offsetFile = __DIR__ . '/offset_config.txt';
    if (file_exists($offsetFile)) {
        list($offset_x, $offset_y) = explode(',', trim(file_get_contents($offsetFile)));
        $offset_x = floatval($offset_x);
        $offset_y = floatval($offset_y);
        debug_log("Offset read from file: offset_x={$offset_x}, offset_y={$offset_y}");
    } else {
        $offset_x = -7.5;
        $offset_y = 4.5;
        debug_log("Offset config file not found. Using defaults: offset_x={$offset_x}, offset_y={$offset_y}");
    }
    $uploadXlsx   = $currentDir . '/uploads/Input_qrcode.xlsx';
    $downloadXlsx = $currentDir . '/download/Input_qrcode.xlsx';
    if (file_exists($uploadXlsx)) {
        $xlsxFile = $uploadXlsx;
        debug_log("Using XLSX file from uploads folder: {$xlsxFile}");
    } elseif (file_exists($downloadXlsx)) {
        $xlsxFile = $downloadXlsx;
        debug_log("Using XLSX file from download folder: {$xlsxFile}");
    } else {
        debug_log("Input XLSX file not found.");
        echo "Le fichier d'entrée 'Input_qrcode.xlsx' n'a pas été trouvé.\n";
        return;
    }
    $todayStr = date("Ymd");
    $counter  = 1;
    $downloadDir = $currentDir . '/download';
    if (!is_dir($downloadDir)) mkdir($downloadDir, 0777, true);
    $outputFile = $downloadDir . "/Qr_code_{$todayStr}-{$counter}.pdf";
    while (file_exists($outputFile)) { $counter++; $outputFile = $downloadDir . "/Qr_code_{$todayStr}-{$counter}.pdf"; }
    debug_log("Output PDF will be: {$outputFile}");
    generateLabelsAbsolute($xlsxFile, $outputFile, $offset_x, $offset_y);
    debug_log("generate_pdf.php finished.");
}

main();
?>
