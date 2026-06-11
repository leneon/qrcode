<?php
$statusFile = __DIR__ . '/process_status.txt';
if (file_exists($statusFile)) {
    $statusContent = trim(file_get_contents($statusFile));
    if (strpos($statusContent, 'finished-step1:') === 0) {
         // For step1, generate XLSX download
         $fullPath = substr($statusContent, strlen('finished-step1:'));
         $generatedFile = basename($fullPath);
         $fileUrl = "/download/" . $generatedFile;
         echo '<div class="alert alert-success shadow-lg">
                 Processing finished.
                 <a href="' . htmlspecialchars($fileUrl) . '" class="btn btn-primary" target="_blank" download="' . htmlspecialchars($generatedFile) . '" onclick="setTimeout(function(){ window.location.reload(); }, 200);">
                   Download XLSX
                 </a>
               </div>';
    } elseif (strpos($statusContent, 'finished-step2:') === 0) {
         // For step2, generate PDF download
         $fullPath = substr($statusContent, strlen('finished-step2:'));
         $generatedFile = basename($fullPath);
         $fileUrl = "/download/" . $generatedFile;
         echo '<div class="alert alert-success shadow-lg">
                 Processing finished.
                 <a href="' . htmlspecialchars($fileUrl) . '" class="btn btn-primary" target="_blank" download="' . htmlspecialchars($generatedFile) . '" onclick="setTimeout(function(){ window.location.reload(); }, 200);">
                   Download PDF
                 </a>
               </div>';
    } elseif (strpos($statusContent, 'finished:') === 0) {
         // For the "both" mode, assume PDF is the final output
         $fullPath = substr($statusContent, strlen('finished:'));
         $generatedFile = basename($fullPath);
         $fileUrl = "/download/" . $generatedFile;
         echo '<div class="alert alert-success shadow-lg">
                 Processing finished.
                 <a href="' . htmlspecialchars($fileUrl) . '" class="btn btn-primary" target="_blank" download="' . htmlspecialchars($generatedFile) . '" onclick="setTimeout(function(){ window.location.reload(); }, 200);">
                   Download PDF
                 </a>
               </div>';
    } elseif ($statusContent === 'processing') {
         echo '<div class="alert alert-warning shadow-lg">Processing is in progress...</div>';
    } else {
         // If status is anything else (like custom in-progress info)
         echo '<div class="alert alert-warning shadow-lg">Processing in progress (status: ' . htmlspecialchars($statusContent) . ')</div>';
    }
} else {
    echo '<div class="alert alert-info shadow-lg">No process is running.</div>';
}
?>
