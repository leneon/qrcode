<?php
// status_simple.php
//
// Given GET parameter job_id=XXX, read jobs/XXX/status.txt
// and return JSON with both XLSX and PDF download URLs when done.

header('Content-Type: application/json');

if (!isset($_GET['job_id']) || trim($_GET['job_id']) === '') {
    echo json_encode(['error' => 'Missing job_id']);
    exit;
}

$jobId = preg_replace('/[^A-Za-z0-9_\-]/', '', $_GET['job_id']);
$jobDir = __DIR__ . "/jobs/{$jobId}";

$statusFile = $jobDir . '/status.txt';
$elapsed    = 0;

// If the folder doesn’t exist or status.txt doesn’t exist → error
if (!is_dir($jobDir) || !file_exists($statusFile)) {
    echo json_encode(['error' => 'Invalid job_id or job not found']);
    exit;
}

// Read the status.txt
$statusContents = trim(file_get_contents($statusFile));
$statusLines    = explode("\n", $statusContents);
$status         = $statusLines[0] ?? 'processing';

// Compute “elapsed” by comparing current time vs job‐ID timestamp.
// Our job IDs start with “job_{UNIX_TS}_…”, so we can extract UNIX_TS:
$parts = explode('_', $jobId);
if (isset($parts[1]) && is_numeric($parts[1])) {
    $startTimestamp = intval($parts[1]);
    $elapsed = time() - $startTimestamp;
} else {
    $elapsed = 0;
}

// If the status is “done,” return both URLs (XLSX + PDF)
if ($status === 'done') {
    $xlsxFile = $jobDir . '/output.xlsx';
    $pdfFile  = $jobDir . '/output_qr.pdf';

    $existsXlsx = file_exists($xlsxFile);
    $existsPdf  = file_exists($pdfFile);

    if ($existsXlsx && $existsPdf) {
        // Both files exist, so we send their public URLs:
        // We assume “/jobs/{jobId}/…” is web‐accessible
        $publicXlsx = "/jobs/{$jobId}/output.xlsx";
        $publicPdf  = "/jobs/{$jobId}/output_qr.pdf";

        echo json_encode([
          'status'             => 'done',
          'elapsed'            => $elapsed,
          'download_url_xlsx'  => $publicXlsx,
          'download_url_pdf'   => $publicPdf
        ]);
        exit;
    }
    // If PDF is missing but XLSX exists, or vice versa, treat as “failed”:
    else {
        $missing = !$existsXlsx
            ? 'XLSX file missing'
            : (!$existsPdf ? 'PDF file missing' : 'Both missing');
        echo json_encode([
          'status'  => 'failed',
          'message' => $missing
        ]);
        exit;
    }
}

// If “failed,” include optional error details
if ($status === 'failed') {
    echo json_encode([
      'status'  => 'failed',
      'elapsed' => $elapsed,
      'message' => 'Processing script exited with an error'
    ]);
    exit;
}

// Otherwise (anything else), it’s still “processing”
echo json_encode([
  'status'  => 'processing',
  'elapsed' => $elapsed
]);
exit;
