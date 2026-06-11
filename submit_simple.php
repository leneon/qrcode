<?php
// submit_simple.php
//
// Receives two uploaded files (input1, input2).
// Creates a unique job directory, writes a “status.txt”, and
// spawns the processing in the background. Returns JSON { job_id: … }.
//
// Directory structure assumed (all inside the same folder as these PHP files):
//   /jobs/
//     job_12345abc/             ← each job gets its own subfolder
//       input1.ext
//       input2.ext
//       status.txt              ← holds “processing” or “done” or “failed”
//       output.xlsx             ← final result (once done)
//   process_excel_separate.php  ← your existing CLI‐style processor
//

header('Content-Type: application/json');

// 1) Log that this endpoint was hit
error_log("[submit_simple] invoked");

// 3) Make sure the job‐folder root exists
$baseDir = __DIR__;
$jobsDir = $baseDir . '/jobs';
if (!is_dir($jobsDir)) {
    mkdir($jobsDir, 0777, true);
    error_log("[submit_simple] Created jobs directory: $jobsDir");
}

// 4) Check the basic presence and PHP error‐code for each upload
$missing1 = !isset($_FILES['input1']);
$missing2 = !isset($_FILES['input2']);
$err1     = isset($_FILES['input1']['error']) ? $_FILES['input1']['error'] : 'n/a';
$err2     = isset($_FILES['input2']['error']) ? $_FILES['input2']['error'] : 'n/a';

if ($missing1 || $missing2 || $err1 !== UPLOAD_ERR_OK || $err2 !== UPLOAD_ERR_OK) {
    error_log("[submit_simple] Upload check failed:"
        . " input1 missing? " . ($missing1 ? 'yes' : 'no')
        . ", input1 error={$err1}"
        . " | input2 missing? " . ($missing2 ? 'yes' : 'no')
        . ", input2 error={$err2}"
    );
    echo json_encode(['error' => 'Both files (input1 and input2) are required.']);
    exit;
}

// 2) Validate offsets exist:
if (!isset($_POST['offset_x']) || !isset($_POST['offset_y'])) {
    error_log("[submit_simple] Missing offset_x or offset_y in POST");
    echo json_encode(['error' => 'Both offset_x and offset_y are required.']);
    exit;
}

$offsetX = trim($_POST['offset_x']);
$offsetY = trim($_POST['offset_y']);
error_log("[submit_simple] User offsets – X: $offsetX, Y: $offsetY");

// 5) At this point, both files exist and reported UPLOAD_ERR_OK
$original1 = $_FILES['input1']['name'];
$original2 = $_FILES['input2']['name'];
error_log("[submit_simple] Received input1: $original1, input2: $original2");

// 6) Create a unique job folder
$jobId  = 'job_' . time() . '_' . bin2hex(random_bytes(4));
$jobDir = "$jobsDir/$jobId";
if (!mkdir($jobDir, 0777, true)) {
    error_log("[submit_simple] Failed to create job directory: $jobDir");
    echo json_encode(['error' => 'Unable to create job directory.']);
    exit;
}
error_log("[submit_simple] Created job directory: $jobDir");

// 7) Move each uploaded file into the job folder
$in1ClientName = basename($original1);
$in2ClientName = basename($original2);

$in1Dest = "$jobDir/in1_" . preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $in1ClientName);
$in2Dest = "$jobDir/in2_" . preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $in2ClientName);

if (!move_uploaded_file($_FILES['input1']['tmp_name'], $in1Dest)) {
    error_log("[submit_simple] Failed to move input1 from {$_FILES['input1']['tmp_name']} to $in1Dest");
    echo json_encode(['error' => 'Failed to move uploaded input1 into job folder.']);
    exit;
}
if (!move_uploaded_file($_FILES['input2']['tmp_name'], $in2Dest)) {
    error_log("[submit_simple] Failed to move input2 from {$_FILES['input2']['tmp_name']} to $in2Dest");
    echo json_encode(['error' => 'Failed to move uploaded input2 into job folder.']);
    exit;
}
error_log("[submit_simple] Moved input1 to: $in1Dest, input2 to: $in2Dest");

// 8) Write “processing” to status.txt
$statusFile = "$jobDir/status.txt";
file_put_contents($statusFile, "processing\n");
error_log("[submit_simple] Wrote status 'processing' to $statusFile");

// 9) Define the eventual output file path
$outputFile = "$jobDir/output.xlsx";

// 10) Build the background‐job shell command
$phpBinary = (stripos(PHP_OS, 'WIN') === 0)
    ? trim((string)shell_exec('where php'))
    : trim((string)shell_exec('which php'));
    
error_log("[submit_simple] Using PHP binary: $phpBinary");

if (empty($phpBinary)) {
    // Fallback pour Windows si "where php" ne fonctionne pas
    //  $phpBinary = 'php';
    $phpBinary = 'C:\\wamp64\\bin\\php\\php8.2.26\\php.exe';
}

error_log("[submit_simple] Using PHP binary: $phpBinary");

// Absolute paths for our two scripts:
$scriptCombine = escapeshellarg(__DIR__ . '/process_simple_combined.php');
$scriptQrPdf   = escapeshellarg(__DIR__ . '/generate_simple_qr_pdf.php');

// The two input files (already moved to $in1Dest, $in2Dest) are absolute paths:
$quotedIn1    = escapeshellarg($in1Dest);
$quotedIn2    = escapeshellarg($in2Dest);

// Define where the combined XLSX will be written:
$outputXlsx   = "$jobDir/output.xlsx";
$quotedOutXlsx = escapeshellarg($outputXlsx);

// Define where the PDF should go (same folder, just different extension):
$outputPdf    = "$jobDir/output_qr.pdf";
$quotedOutPdf  = escapeshellarg($outputPdf);

// Status file path:
$quotedStatus = escapeshellarg($statusFile);

// IMPORTANT: escape the user’s offsets too
$quotedOffsetX = escapeshellarg($offsetX);
$quotedOffsetY = escapeshellarg($offsetY);

// Offset values for your QR script (adjust as needed):
// For example: offset_x = -7.5 mm, offset_y = 4.5 mm
// $offsetX = '-7.5';
// $offsetY = '4.5';

// Build a single chained shell command:
//   1) php process_simple_combined.php <in1> <in2> <out.xlsx>
//   2) && php generate_simple_qr_pdf.php <out.xlsx> <out.pdf> <offsetX> <offsetY>
//   3) && echo "done" > status.txt
//   4) || echo "failed" > status.txt
//
// We append “> /dev/null 2>&1 &” at the end so that it detaches into background
// (stdout/stderr all discarded).
//
$cmd = sprintf(
    '"%s" %s %s %s %s && "%s" %s %s %s %s %s && echo done > %s || echo failed > %s',
    $phpBinary,
    $scriptCombine,
    escapeshellarg($in1Dest),
    escapeshellarg($in2Dest),
    escapeshellarg($outputXlsx),
    $phpBinary,
    $scriptQrPdf,
    escapeshellarg($outputXlsx),
    escapeshellarg($outputPdf),
    escapeshellarg($offsetX),
    escapeshellarg($offsetY),
    escapeshellarg($statusFile),
    escapeshellarg($statusFile)
);

// Finally, detach it into the background:
// Lancer en arrière-plan (Windows vs Linux/Mac)
$fullCommand = "start /B cmd /C $cmd";
error_log("[submit_simple] Executing background command: $fullCommand");
pclose(popen($fullCommand, "r"));

error_log("[submit_simple] Executing background command: $fullCommand");
exec($fullCommand);

// 11) Return the job ID immediately
echo json_encode(['job_id' => $jobId]);
exit;