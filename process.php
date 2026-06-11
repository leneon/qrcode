<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Path to the status file
$statusFile = __DIR__ . '/process_status.txt';

// Read process mode (default to "both" if not provided)
$processMode = isset($_POST['process_mode']) ? $_POST['process_mode'] : 'both';

// Separate shoe size
$separateShoeSize = isset($_POST['separate_shoe_size']) ? $_POST['separate_shoe_size'] : 'no';

// Set status to "processing"
file_put_contents($statusFile, 'processing');

// Define the uploads folder and clear it
$uploadDir = __DIR__ . '/uploads';
if (is_dir($uploadDir)) {
    foreach (glob($uploadDir . '/*') as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
} else {
    mkdir($uploadDir, 0777, true);
}

// Save uploaded files to the uploads folder
if (!empty($_FILES['input_files'])) {
    $files = $_FILES['input_files'];
    for ($i = 0; $i < count($files['name']); $i++) {
        $filename = basename($files['name'][$i]);
        $targetFile = $uploadDir . '/' . $filename;
        if (!move_uploaded_file($files['tmp_name'][$i], $targetFile)) {
            file_put_contents($statusFile, "error: file upload failed for $filename");
            echo "Error uploading file: " . $filename;
            exit;
        }
    }
} else {
    file_put_contents($statusFile, 'error: no files uploaded');
    echo "No files uploaded.";
    exit;
}

// Retrieve offset values from the form
$offset_x = isset($_POST['offset_x']) ? floatval($_POST['offset_x']) : -7.5;
$offset_y = isset($_POST['offset_y']) ? floatval($_POST['offset_y']) : 4.5;

// Save the offset values to a text file (for Script 2)
$offsetConfigFile = __DIR__ . '/offset_config.txt';
file_put_contents($offsetConfigFile, $offset_x . "," . $offset_y);

// Determine the full path of the PHP executable
$phpPath = trim(shell_exec('which php'));
if (empty($phpPath)) {
    $phpPath = '  php';
    // $phpPath = '/usr/local/php8.2/bin/php;
}

if ($processMode === 'step1') {
    // STEP 1 ONLY: Generate XLSX from the uploaded files.
    $script1 = __DIR__ . '/process_excel.php';
    if ($separateShoeSize === 'yes') {
        $script1 = __DIR__ . '/process_excel_separate.php';
    }
    // Read the block marker from POST (default to "PA" if not provided)
    $block_marker = isset($_POST['block_marker']) ? trim($_POST['block_marker']) : "PA";
    
    // Pass the marker as the first argument to process_excel.php
    $command = $phpPath . " " . escapeshellarg($script1) . " " . escapeshellarg($block_marker) . " 2>&1";
    exec($command, $output, $returnCode);
    if ($returnCode !== 0) {
        file_put_contents($statusFile, 'error: step1 failed');
        echo "Error in step1.";
        exit;
    }
    // Assume process_excel.php now saves the XLSX into the download folder.
    $downloadDir = __DIR__ . '/download';
    if (!is_dir($downloadDir)) {
        mkdir($downloadDir, 0777, true);
    }
    $generatedXlsx = $downloadDir . '/Input_qrcode.xlsx';
    if (!file_exists($generatedXlsx)) {
        file_put_contents($statusFile, 'error: generated XLSX not found');
        echo "Generated XLSX file not found.";
        exit;
    }
    file_put_contents($statusFile, 'finished-step1:' . "/download/" . basename($generatedXlsx));
    echo "Processing finished. Please check the status.";
    exit;
} elseif ($processMode === 'step2') {
    // STEP 2 ONLY: Generate PDF from an uploaded XLSX file.
    // Use the first uploaded file as the XLSX source.
    $firstFile = $uploadDir . '/' . basename($_FILES['input_files']['name'][0]);
    $targetXlsx = __DIR__ . '/Input_qrcode.xlsx';
    if (!copy($firstFile, $targetXlsx)) {
        file_put_contents($statusFile, 'error: failed to prepare XLSX file for PDF generation');
        echo "Failed to prepare XLSX file for PDF generation.";
        exit;
    }
    // Run generate_pdf.php synchronously.
    $script2 = __DIR__ . '/generate_pdf.php';
    $command = $phpPath . " " . escapeshellarg($script2) . " " . escapeshellarg($offset_x) . " " . escapeshellarg($offset_y) . " 2>&1";
    exec($command, $output, $returnCode);
    if ($returnCode !== 0) {
        file_put_contents($statusFile, 'error: step2 failed');
        echo "Error in step2.";
        exit;
    }
    // Extract the generated PDF filename from output.
    $generatedFile = '';
    foreach ($output as $line) {
        if (strpos($line, 'Fichier PDF généré :') !== false) {
            $generatedFile = trim(str_replace('Fichier PDF généré :', '', $line));
            break;
        }
    }
    if ($generatedFile == '') {
        $generatedFile = 'result.pdf';
    }
    // Update status with finished-step2 and relative URL.
    file_put_contents($statusFile, 'finished-step2:' . "/download/" . basename($generatedFile));
    echo "Processing finished. Please check the status.";
    exit;
} else {
    // BOTH: Run both steps in background using run_all.php.
    // Retrieve the block marker from POST (default to "PA" if not provided)
    $block_marker = isset($_POST['block_marker']) ? trim($_POST['block_marker']) : "PA";
    
    $runAllDebugFile = __DIR__ . '/run_all_debug.txt';
    $processDebugFile = __DIR__ . '/process_debug.txt';
    // Now pass the block_marker as first argument to run_all.php, then offset_x and offset_y.
    $command = $phpPath . " " 
             . escapeshellarg(__DIR__ . "/run_all.php") . " " 
             . escapeshellarg($block_marker) . " " 
             . escapeshellarg($offset_x) . " " 
             . escapeshellarg($offset_y) . " "
             . escapeshellarg($separateShoeSize)
             . " > " . escapeshellarg($runAllDebugFile) . " 2>&1 &";
    file_put_contents($processDebugFile, date('[Y-m-d H:i:s] ') . "Launching run_all.php with command: $command\n", FILE_APPEND);
    exec($command, $output, $returnCode);
    file_put_contents($processDebugFile, date('[Y-m-d H:i:s] ') . "exec() return code: $returnCode\n", FILE_APPEND);
    if (!empty($output)) {
        file_put_contents($processDebugFile, date('[Y-m-d H:i:s] ') . "exec() output: " . print_r($output, true) . "\n", FILE_APPEND);
    }
    echo "Processing started. Please check the status.";
}

?>
