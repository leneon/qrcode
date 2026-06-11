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
        fgetcsv($handle);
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

    // Loop through rows
    for ($row = 2; $row <= $highestRow; $row++) {
        $rowData = [];
        for ($col = 1; $col <= $highestColumnIndex; $col++) {
            $rowData[$headers[$col]] = trim(
                $sheet->getCell(Coordinate::stringFromColumnIndex($col) . $row)
                      ->getValue() ?? ''
            );
        }
        $atelier          = $rowData['Atelier'] ?? '';
        $modele           = $rowData['Modèle'] ?? '';
        $prg              = $rowData['Prg'] ?? '';
        $odf              = $rowData['Odf'] ?? '';
        $operation        = $rowData['Opération'] ?? '';
        $numero_operation = $rowData['Numéro opération'] ?? '';
        $pointure         = $rowData['Pointure'] ?? '';
        $tps_u            = $rowData['Tps U'] ?? '';
        $quantite         = $rowData['Quantité'] ?? '';
        $tps_total        = $rowData['Tps total'] ?? '';
        $code_value = implode(";", [
            $atelier, $modele, $prg, $odf,
            $operation, $numero_operation,
            $pointure, $tps_u, $quantite, $tps_total
        ]);
        $dataList[] = [
            'atelier'          => $atelier,
            'modele'           => $modele,
            'prg'              => $prg,
            'odf'              => $odf,
            'operation'        => $operation,
            'numero_operation' => $numero_operation,
            'pointure'         => $pointure,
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
 * Generates a PDF with labels, splitting groups into pages of up to 24 items,
 * grouping by Odf and drawing cut lines.
 */
function generateLabelsAbsolute($xlsxFile, $outputPDF, $offset_x_mm, $offset_y_mm) {
    debug_log("Starting PDF generation.");
    debug_log("Offset X: $offset_x_mm mm, Offset Y: $offset_y_mm mm");

    $dataList = prepareDataList($xlsxFile);
    $operationNumbers = loadOperationNumbers(__DIR__ . '/OPERATIONS_NUMBER.csv');
    if (empty($dataList)) {
        debug_log("No data to process from Excel.");
        echo "No data to process from Excel.
";
        return;
    }
    // Group by Odf
    $groups = [];
    foreach ($dataList as $item) {
        $groups[$item['odf']][] = $item;
    }

    // Init PDF
    $pdf = new TCPDF('P', 'mm', 'A4');
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(0, 0, 0);
    $pdf->SetAutoPageBreak(false);

    // Layout params
    $offset_x      = $offset_x_mm;
    $offset_y      = $offset_y_mm;
    $pageWidth     = 210;
    $labelWidth    = 45;
    $labelHeight   = 32;
    $spaceTop      = 11;
    $xPositions    = [23.5, 92.5, 163.5];
    $labelsPerRow  = count($xPositions);
    $maxPerPage    = 24;
    $marginInternal  = 2.5;
    $textAreaHeight  = ($labelHeight - 2 * $marginInternal) / 2;
    $lineHeight      = 3;
    $totalTextHeight = 4 * $lineHeight;

    // Start first page
    $pdf->AddPage();
    $pageLabelCount = 0;

    foreach ($groups as $odf => $items) {
        // Split into chunks of maxPerPage
        $chunks = array_chunk($items, $maxPerPage);
        foreach ($chunks as $ci => $chunk) {
            // For first chunk of group, ensure start at new row if not at row start
            if ($ci === 0 && $pageLabelCount % $labelsPerRow !== 0) {
                $pageLabelCount = intval(ceil($pageLabelCount / $labelsPerRow)) * $labelsPerRow;
            }
            $chunkSize = count($chunk);
            // New page if chunk doesn't fit remaining slots
            if ($pageLabelCount + $chunkSize > $maxPerPage) {
                $pdf->AddPage();
                $pageLabelCount = 0;
            }
            // Compute start pos
            $row = intdiv($pageLabelCount, $labelsPerRow);
            $col = $pageLabelCount % $labelsPerRow;
            // Draw top cut line at chunk start
            $yLineTop = $spaceTop + $row * $labelHeight + $offset_y;
            debug_log("Odf {$odf} chunk {$ci}: top line at Y={$yLineTop}");
            $pdf->Line(0, $yLineTop, $pageWidth, $yLineTop);

            // Place labels
            $pdf->SetFont('helvetica', '', 6);
            foreach ($chunk as $item) {
                $xLabel = $xPositions[$col] + $offset_x;
                $yLabel = $spaceTop + $row * $labelHeight + $offset_y;
                $pdf->Rect($xLabel, $yLabel, $labelWidth, $labelHeight);
                // Text block
                $textStartY = $yLabel + $marginInternal + (($textAreaHeight - $totalTextHeight) / 2);
                $textX = $xLabel + $marginInternal;
                $pdf->SetXY($textX, $textStartY);
                $pdf->Cell(0, $lineHeight, "Atelier: {$item['atelier']}-Modèle: {$item['modele']}", 0, 2);
                $pdf->Cell(0, $lineHeight, "Prg: {$item['prg']}-Odf: {$item['odf']}-N op: {$item['numero_operation']}-Pt: {$item['pointure']}", 0, 2);
                $pdf->Cell(0, $lineHeight, "Opération: {$item['operation']}", 0, 2);
                $pdf->Cell(0, $lineHeight, "Tps U: {$item['tps_u']}-Qté: {$item['quantite']}-Tps total: {$item['tps_total']}", 0, 2);
                // Big number + QR
                $bigNumber = $operationNumbers[$item['operation']] ?? 0;
                $pdf->SetFont('helvetica', 'B', 18);
                $pdf->SetXY($xLabel + $marginInternal, $yLabel + $marginInternal + $textAreaHeight + 2);
                $pdf->Cell(15, 10, (string)$bigNumber, 0, 0, 'L');
                $pdf->SetFont('helvetica', '', 6);
                $qrSize = $textAreaHeight;
                $qrX = $xLabel + $marginInternal + 15 + 1;
                $qrY = $yLabel + $labelHeight - $marginInternal - $qrSize;
                $pdf->write2DBarcode($item['code_value'], 'QRCODE,H', $qrX, $qrY, $qrSize, $qrSize, ['border'=>0,'padding'=>0,'fgcolor'=>[0,0,0],'bgcolor'=>false,'module_width'=>1], 'N');
                // Advance
                $col++;
                $pageLabelCount++;
                if ($col >= $labelsPerRow) {
                    $col = 0;
                    $row++;
                }
            }
            // Draw bottom cut line
            $endRow = intdiv($pageLabelCount - 1, $labelsPerRow);
            $yLineBot = $spaceTop + ($endRow + 1) * $labelHeight + $offset_y;
            debug_log("Odf {$odf} chunk {$ci}: bottom line at Y={$yLineBot}");
            $pdf->Line(0, $yLineBot, $pageWidth, $yLineBot);
        }
    }

    // Output
    try {
        $pdf->Output($outputPDF, 'F');
        debug_log("PDF generated: $outputPDF");
        echo "Fichier PDF généré : $outputPDF
";
    } catch (Exception $e) {
        debug_log("Error generating PDF: " . $e->getMessage());
        echo "Error generating PDF: " . $e->getMessage() . "
";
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
        debug_log("Offset from file: x={$offset_x}, y={$offset_y}");
    } else {
        $offset_x = -7.5;
        $offset_y = 4.5;
        debug_log("Using default offset: x={$offset_x}, y={$offset_y}");
    }
    $download= $currentDir . '/download/Input_qrcode.xlsx';
    $uploadDir = __DIR__ . '/uploads';

    // Detect uploaded file via glob
    $uploadedFiles = glob($uploadDir . '/Input_qrcode*.xlsx');
    if (!empty($uploadedFiles)) {
        $xlsxFile = $uploadedFiles[0];
        debug_log("Using uploaded file: $xlsxFile");
    } elseif (file_exists($download)) {
        $xlsxFile = $download;
    } else {
        echo "Input file not found.\n";
        return;
    }
    $today = date('Ymd');
    $dir   = $currentDir . '/download';
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    $i = 1;
    do {
        $output = "$dir/Qr_code_{$today}-$i.pdf";
        $i++;
    } while(file_exists($output));
    debug_log("Output path: $output");
    generateLabelsAbsolute($xlsxFile, $output, $offset_x, $offset_y);
    debug_log("generate_pdf.php finished.");
}
main();
?>
