<?php
// run_all.php

$debugFile = __DIR__ . '/run_all_debug.txt';
file_put_contents($debugFile, "run_all.php started at " . date('Y-m-d H:i:s') . "\n");

if ($argc < 5) {
    file_put_contents($debugFile, "Usage error: block_marker, offset_x and offset_y required\n", FILE_APPEND);
    exit(1);
}

$block_marker = $argv[1];
$offset_x = $argv[2];
$offset_y = $argv[3];
$separateShoeSize = $argv[4];

file_put_contents($debugFile, "Block Marker: $block_marker, Offsets: $offset_x, $offset_y\n", FILE_APPEND);

$baseDir = __DIR__;

// Define paths for script1 and script2
$script1 = $baseDir . '/process_excel.php';  // Script that generates Input_qrcode.xlsx
if ($separateShoeSize === 'yes') {
    $script1 = $baseDir . '/process_excel_separate.php';
}
$script2 = $baseDir . '/generate_pdf.php';     // Script that generates the PDF using the offsets

// Path to the status file to update progress
$statusFile = $baseDir . '/process_status.txt';

// Run Script 1 (processing the uploaded files) with the block marker as an argument
$command1 = "  php " . escapeshellarg($script1) . " " . escapeshellarg($block_marker) . " 2>&1";
file_put_contents($debugFile, "Running script1: $command1\n", FILE_APPEND);
exec($command1, $output1, $return1);
file_put_contents($debugFile, "Script1 return code: $return1\n", FILE_APPEND);
file_put_contents($debugFile, "Script1 output: " . print_r($output1, true) . "\n", FILE_APPEND);
if ($return1 !== 0) {
    file_put_contents($statusFile, 'error: script1 failed');
    file_put_contents($debugFile, "Script1 failed.\n", FILE_APPEND);
    exit(1);
}

// Verify that Input_qrcode.xlsx was generated
$inputXlsx = $baseDir . '/Input_qrcode.xlsx';
if (!file_exists($inputXlsx)) {
    file_put_contents($statusFile, 'error: Input_qrcode.xlsx not found');
    file_put_contents($debugFile, "Input_qrcode.xlsx not found.\n", FILE_APPEND);
    exit(1);
}

// Run Script 2 (PDF generation) with the offset parameters
$command2 = "  php " . escapeshellarg($script2) . " " . escapeshellarg($offset_x) . " " . escapeshellarg($offset_y) . " 2>&1";
file_put_contents($debugFile, "Running script2: $command2\n", FILE_APPEND);
exec($command2, $output2, $return2);
file_put_contents($debugFile, "Script2 return code: $return2\n", FILE_APPEND);
file_put_contents($debugFile, "Script2 output: " . print_r($output2, true) . "\n", FILE_APPEND);
if ($return2 !== 0) {
    file_put_contents($statusFile, 'error: script2 failed');
    file_put_contents($debugFile, "Script2 failed.\n", FILE_APPEND);
    exit(1);
}

// Extract the generated file name from the output of script2.
// We assume script2 echoes a line in the format: "Fichier PDF généré : <filename>"
$generatedFile = '';
foreach ($output2 as $line) {
    if (strpos($line, 'Fichier PDF généré :') !== false) {
        $generatedFile = trim(str_replace('Fichier PDF généré :', '', $line));
        break;
    }
}

if ($generatedFile == '') {
    $generatedFile = 'result.pdf';
}

file_put_contents($statusFile, 'finished:' . $generatedFile);
file_put_contents($debugFile, "Finished with generated file: $generatedFile\n", FILE_APPEND);

exit(0);
?>
