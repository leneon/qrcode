<?php
// process_simple_combined.php
// A CLI script to combine two CSV/Excel files (operations & quantities) into one Excel output.
// Now also processes a "Numero Operateur" column from operations file for QR generation.
// Usage:
//   php process_simple_combined.php /path/to/operations.csv /path/to/quantities.csv /path/to/output.xlsx

require __DIR__ . '/vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;

if (php_sapi_name() !== 'cli') {
    echo "This script must be run from the command line.\n";
    exit(1);
}

if ($argc < 4) {
    echo "Usage: php process_simple_combined.php operations.csv quantities.csv output.xlsx\n";
    exit(1);
}

$operationsFile  = $argv[1];
$quantitiesFile  = $argv[2];
$outputXlsxPath  = $argv[3];

// 1) Read operations file (CSV or XLSX) with columns: Operations, Temps, Numero Operateur
$operations = [];
try {
    $reader = IOFactory::createReaderForFile($operationsFile);
    $spreadsheet = $reader->load($operationsFile);
    $sheet = $spreadsheet->getActiveSheet();
    $rows = $sheet->toArray(null, true, true, true);
    $header = array_map('trim', $rows[1]);
    $idxOp      = array_search('Operations', $header);
    $idxTime    = array_search('Temps', $header);
    $idxOperator= array_search('Numero Operateur', $header);
    if ($idxOp === false || $idxTime === false || $idxOperator === false) {
        throw new \Exception("operations file must have headers 'Operations', 'Temps', and 'Numero Operateur'.");
    }
    foreach ($rows as $i => $row) {
        if ($i === 1) continue;
        $op   = trim($row[$idxOp]);
        $tpu  = floatval($row[$idxTime]);
        $numOp= intval(trim($row[$idxOperator]));
        if ($op !== '') {
            $operations[$op] = [
                'time'     => $tpu,
                'operator' => $numOp
            ];
        }
    }
} catch (\Throwable $e) {
    fwrite(STDERR, "Error reading operations file: " . $e->getMessage() . "\n");
    exit(1);
}

// 2) Read quantities file (CSV or XLSX)
$quantities = [];
try {
    $reader = IOFactory::createReaderForFile($quantitiesFile);
    $spreadsheet = $reader->load($quantitiesFile);
    $sheet = $spreadsheet->getActiveSheet();
    $rows = $sheet->toArray(null, true, true, true);
    $header = array_map('trim', $rows[1]);
    $idxPrg    = array_search('Prg', $header);
    $idxOdf    = array_search('Odf', $header);
    $idxModel  = array_search('Modèle', $header);
    if ($idxPrg === false || $idxOdf === false || $idxModel === false) {
        throw new \Exception("quantities file must have headers 'Prg', 'Odf', 'Modèle', and size columns.");
    }
    $sizeCols = [];
    foreach ($header as $col => $name) {
        if (is_numeric($name) && (int)$name >= 10) {
            $sizeCols[(int)$name] = $col;
        }
    }
    foreach ($rows as $i => $row) {
        if ($i === 1) continue;
        $prg   = trim($row[$idxPrg]);
        $odf   = trim($row[$idxOdf]);
        $mod   = trim($row[$idxModel]);
        if ($prg === '' || $odf === '' || $mod === '') continue;
        $entry = ['Prg'=>$prg, 'Odf'=>$odf, 'Modèle'=>$mod, 'Sizes'=>[]];
        foreach ($sizeCols as $size => $colKey) {
            $qty = intval($row[$colKey]);
            if ($qty > 0) {
                $entry['Sizes'][$size] = $qty;
            }
        }
        $quantities[] = $entry;
    }
} catch (\Throwable $e) {
    fwrite(STDERR, "Error reading quantities file: " . $e->getMessage() . "\n");
    exit(1);
}

// 3) Combine into new Spreadsheet with extra column 'Numero Operateur'
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('CombinedData');

$headers = ['Prg','Odf','Modèle','Opération','Pointure','Tps U','Numéro Opérateur','Quantité','Tps total'];
$col = 'A';
foreach ($headers as $h) {
    $sheet->setCellValue("{$col}1", $h);
    $col++;
}

$rowNum = 2;
foreach ($quantities as $entry) {
    $prg = $entry['Prg'];
    $odf = $entry['Odf'];
    $mod = $entry['Modèle'];
    foreach ($entry['Sizes'] as $size => $qty) {
        foreach ($operations as $opName => $info) {
            $tpu      = $info['time'];
            $numOp    = $info['operator'];
            $tpsTotal = round($tpu * $qty, 4);
            $sheet->setCellValue("A{$rowNum}", $prg);
            $sheet->setCellValue("B{$rowNum}", $odf);
            $sheet->setCellValue("C{$rowNum}", $mod);
            $sheet->setCellValue("D{$rowNum}", $opName);
            $sheet->setCellValue("E{$rowNum}", $size);
            $sheet->setCellValue("F{$rowNum}", $tpu);
            $sheet->setCellValue("G{$rowNum}", $numOp);
            $sheet->setCellValue("H{$rowNum}", $qty);
            $sheet->setCellValue("I{$rowNum}", $tpsTotal);
            $rowNum++;
        }
    }
}

foreach (range('A','I') as $c) {
    $sheet->getColumnDimension($c)->setAutoSize(true);
}

// 4) Write to output
try {
    $writer = new Xlsx($spreadsheet);
    $writer->save($outputXlsxPath);
    exit(0);
} catch (\Throwable $e) {
    fwrite(STDERR, "Error writing output file: " . $e->getMessage() . "\n");
    exit(1);
}
