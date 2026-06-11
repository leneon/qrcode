<?php
// index.php
// Read offset values from offset_config.txt, or use default values.
$default_offset_x = -7.5;
$default_offset_y = 4.5;
$offsetFile = __DIR__ . '/offset_config.txt';
if (file_exists($offsetFile)) {
    $contents = trim(file_get_contents($offsetFile));
    if ($contents !== "" && strpos($contents, ",") !== false) {
        list($offset_x, $offset_y) = explode(',', $contents);
        $offset_x = is_numeric($offset_x) ? floatval($offset_x) : $default_offset_x;
        $offset_y = is_numeric($offset_y) ? floatval($offset_y) : $default_offset_y;
    } else {
        $offset_x = $default_offset_x;
        $offset_y = $default_offset_y;
    }
} else {
    $offset_x = $default_offset_x;
    $offset_y = $default_offset_y;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Générateur QR (Simple Version)</title>
    <!-- (Keep your existing CSS/JS includes from index.php, e.g. Tailwind, DaisyUI, jQuery, etc.) -->
    <!-- DaisyUI CSS (basé sur Tailwind CSS) -->
    <link href="https://cdn.jsdelivr.net/npm/daisyui@5" rel="stylesheet" type="text/css" />
    <!-- jQuery depuis CDN -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Générateur QR (Simple Version)</title>
  <!-- DaisyUI CSS (basé sur Tailwind CSS) -->
  <link href="https://cdn.jsdelivr.net/npm/daisyui@5" rel="stylesheet" type="text/css" />
  <!-- jQuery depuis CDN -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap');
    
    body {
      font-family: 'Montserrat', sans-serif;
      background: linear-gradient(135deg, #f0fdf4 0%, #e0f2fe 100%);
      min-height: 100vh;
    }
    
    .hero-section {
      background: radial-gradient(circle at top right, rgba(6, 78, 59, 0.1) 0%, rgba(5, 150, 105, 0.05) 100%);
    }
    
    .card-gradient {
      background: rgba(255, 255, 255, 0.85);
      backdrop-filter: blur(10px);
      border: 1px solid rgba(5, 150, 105, 0.2);
    }
    
    .logo-shadow {
      filter: drop-shadow(0 4px 6px rgba(5, 150, 105, 0.2));
    }
    
    .status-pulse {
      animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
      0% { box-shadow: 0 0 0 0 rgba(5, 150, 105, 0.2); }
      70% { box-shadow: 0 0 0 10px rgba(5, 150, 105, 0); }
      100% { box-shadow: 0 0 0 0 rgba(5, 150, 105, 0); }
    }
    
    .input-shadow:focus {
      box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.3);
    }
    
    .section-divider {
      height: 2px;
      background: linear-gradient(90deg, transparent, rgba(5, 150, 105, 0.5), transparent);
    }
    
    @media (max-width: 768px) {
      .hero-title {
        font-size: 2.5rem !important;
      }
    }
  </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">
  <div class="max-w-6xl w-full mx-auto">
    <!-- Hero Section -->
    <div class="hero-section rounded-2xl p-6 md:p-10 mb-8 overflow-hidden">
      <div class="flex flex-col md:flex-row items-center gap-8 mb-12">
        <div class="logo-shadow">
          <div class="bg-white p-3 rounded-lg shadow-md">
            <img src="Logo_sonic.png" alt="Logo" class="w-32 h-auto">
          </div>
        </div>
        <div class="flex flex-col items-center md:items-start">
          <h1 class="hero-title text-5xl md:text-6xl font-bold text-emerald-800 mb-2">SONIC</h1>
          <h2 class="text-4xl font-bold text-emerald-700 mb-2">Générateur QR</h2>
          <div class="w-16 h-1 bg-emerald-500 rounded my-3"></div>
          <p class="text-center md:text-left text-gray-600 max-w-xl">
            Téléversez deux fichiers (Operations + Quantities) pour générer un XLSX combiné et un PDF QR.
          </p>
        </div>
      </div>
      
      <div class="flex flex-col lg:flex-row gap-8">
        <!-- Upload Section -->
        <div class="w-full lg:w-1/2">
          <div class="card-gradient rounded-xl shadow-xl p-6 md:p-8">
            <div class="flex items-center gap-2 mb-6">
              <div class="w-8 h-8 rounded-full bg-emerald-100 flex items-center justify-center">
                <i class="fa-solid fa-upload text-emerald-600"></i>
              </div>
              <h3 class="text-xl font-bold text-gray-800">Téléverser les fichiers</h3>
            </div>
            
            <!-- Two-file form (Operations + Quantities) with offsets -->
            <form id="simple-form" method="post" enctype="multipart/form-data" class="space-y-6">
              <!-- File 1: Operations -->
              <div class="border-2 border-dashed border-emerald-100 rounded-xl p-4 md:p-6 bg-emerald-50 relative">
                <i class="fa-regular fa-file-excel text-emerald-600 text-3xl mb-3"></i>
                <div class="font-medium text-gray-800">Fichier 1 – Operations (XLSX)</div>
                <p class="text-sm text-gray-500 mb-4">Format accepté: .csv, .xls, .xlsx</p>
                <input type="file" name="input1" id="input1" 
                       accept=".csv,.xls,.xlsx" required 
                       class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                <div class="text-emerald-600 mt-2">
                  <i class="fa-solid fa-circle-plus"></i>
                  <span class="ml-2 font-medium">Choisir un fichier</span>
                </div>
              </div>
              
              <!-- File 2: Quantities -->
              <div class="border-2 border-dashed border-emerald-100 rounded-xl p-4 md:p-6 bg-emerald-50 relative">
                <i class="fa-regular fa-file-excel text-emerald-600 text-3xl mb-3"></i>
                <div class="font-medium text-gray-800">Fichier 2 – Quantities (XLSX)</div>
                <p class="text-sm text-gray-500 mb-4">Format accepté: .csv, .xls, .xlsx</p>
                <input type="file" name="input2" id="input2" 
                       accept=".csv,.xls,.xlsx" required 
                       class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                <div class="text-emerald-600 mt-2">
                  <i class="fa-solid fa-circle-plus"></i>
                  <span class="ml-2 font-medium">Choisir un fichier</span>
                </div>
              </div>
              
              <!-- Offset Controls -->
              <div class="bg-gray-50 p-4 rounded-xl">
                <h4 class="font-bold text-gray-800 mb-4 flex items-center">
                  <i class="fa-solid fa-ruler-combined text-emerald-600 mr-2"></i>
                  Configuration des décalages
                </h4>
                
                <!-- Offset X -->
                <div class="mb-4">
                  <div class="flex justify-between items-center mb-1">
                    <span class="block text-sm font-medium text-gray-700">Décalage horizontal (X)</span>
                    <span class="text-xs text-gray-500">mm</span>
                  </div>
                  <input type="number" name="offset_x" id="offset_x" step="0.1" 
                         value="<?php echo $offset_x; ?>" 
                         class="input input-bordered w-full input-shadow" required>
                </div>
                
                <!-- Offset Y -->
                <div>
                  <div class="flex justify-between items-center mb-1">
                    <span class="block text-sm font-medium text-gray-700">Décalage vertical (Y)</span>
                    <span class="text-xs text-gray-500">mm</span>
                  </div>
                  <input type="number" name="offset_y" id="offset_y" step="0.1" 
                         value="<?php echo $offset_y; ?>" 
                         class="input input-bordered w-full input-shadow" required>
                </div>
              </div>
              
              <!-- Submit Button -->
              <div class="mt-6">
                <button type="submit" 
                        class="btn btn-primary w-full py-4 rounded-xl font-bold text-lg shadow-lg hover:scale-[1.02] transition-transform status-pulse">
                  <i class="fa-solid fa-play-circle mr-2"></i>
                  Démarrer le traitement
                </button>
              </div>
            </form>
          </div>
        </div>
        
        <!-- Status Section -->
        <div class="w-full lg:w-1/2">
          <div class="card-gradient rounded-xl shadow-xl p-6 md:p-8 h-full">
            <div class="flex items-center gap-2 mb-6">
              <div class="w-8 h-8 rounded-full bg-emerald-100 flex items-center justify-center">
                <i class="fa-solid fa-chart-line text-emerald-600"></i>
              </div>
              <h3 class="text-xl font-bold text-gray-800">Statut du traitement</h3>
            </div>
            
            <!-- Status Container -->
            <div id="status-container" class="min-h-[250px]">
              <?php
              // On initial page load, replicate status_simple.php logic to show whichever banner applies:
              $latestJobsFolder = __DIR__ . '/jobs';
              $displayed = false;

              if (is_dir($latestJobsFolder)) {
                  // Find the most recent job_* folder by modification time
                  $subdirs = array_filter(glob("$latestJobsFolder/job_*"), 'is_dir');
                  if (!empty($subdirs)) {
                      usort($subdirs, function($a, $b) {
                          return filemtime($b) <=> filemtime($a);
                      });
                      foreach ($subdirs as $jobDir) {
                          $statusFile = "$jobDir/status.txt";
                          if (file_exists($statusFile)) {
                              $statusContent = trim(file_get_contents($statusFile));
                              // If status is “processing”
                              if ($statusContent === 'processing') {
                                  echo '<div class="bg-blue-50 text-blue-800 rounded-xl p-6 border border-blue-200 flex items-start gap-4">
                                          <i class="fa-solid fa-gear fa-spin text-xl pt-1"></i>
                                          <div>
                                            <h4 class="font-bold text-lg">Le traitement est en cours…</h4>
                                            <p class="text-blue-600 mt-2">Vos fichiers sont en cours de traitement, veuillez patienter.</p>
                                          </div>
                                        </div>';
                                  $displayed = true;
                                  break;
                              }
                              // If status is “done”
                              elseif ($statusContent === 'done') {
                                  // Show two download links: XLSX and PDF
                                  $jobName    = basename($jobDir);
                                  $xlsxUrl    = "/jobs/{$jobName}/output.xlsx";
                                  $pdfUrl     = "/jobs/{$jobName}/output_qr.pdf";
                                  echo '<div class="bg-green-50 text-green-800 rounded-xl p-6 border border-green-200">
                                          <div class="flex items-start gap-4 mb-4">
                                            <i class="fa-solid fa-circle-check text-2xl pt-1"></i>
                                            <div>
                                              <h4 class="font-bold text-lg">Traitement terminé avec succès !</h4>
                                              <p class="text-green-600 mt-2">Vos fichiers sont prêts à être téléchargés.</p>
                                            </div>
                                          </div>
                                          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                                            <a target="_blank" href="'. htmlspecialchars($xlsxUrl) .'" 
                                               class="btn bg-green-600 hover:bg-green-700 text-white w-full py-3 rounded-lg font-medium flex items-center justify-center transition-all !text-xs" 
                                               onclick="setTimeout(function(){ window.location.reload(); },200);">
                                              <i class="fa-solid fa-file-excel mr-2"></i>
                                              Télécharger XLSX
                                            </a>
                                            <a target="_blank" href="'. htmlspecialchars($pdfUrl) .'" 
                                               class="btn bg-emerald-600 hover:bg-emerald-700 text-white w-full py-3 rounded-lg font-medium flex items-center justify-center transition-all !text-xs" 
                                               onclick="setTimeout(function(){ window.location.reload(); },200);">
                                              <i class="fa-solid fa-file-pdf mr-2"></i>
                                              Télécharger PDF QR
                                            </a>
                                          </div>
                                        </div>';
                                  $displayed = true;
                                  break;
                              }
                              // If status is “failed” or any other text
                              else {
                                  echo '<div class="bg-red-50 text-red-800 rounded-xl p-6 border border-red-200 flex items-start gap-4">
                                          <i class="fa-solid fa-triangle-exclamation text-2xl pt-1"></i>
                                          <div>
                                            <h4 class="font-bold text-lg">Erreur de traitement</h4>
                                            <p class="text-red-600 mt-2">Statut : '. htmlspecialchars($statusContent) .'</p>
                                          </div>
                                        </div>';
                                  $displayed = true;
                                  break;
                              }
                          }
                      }
                  }
              }

              if (!$displayed) {
                  echo '<div class="bg-gray-50 text-gray-700 rounded-xl p-6 border border-gray-200 flex items-center gap-4">
                          <i class="fa-solid fa-cloud-arrow-up text-2xl pt-1"></i>
                          <div>
                            <h4 class="font-bold text-lg">Aucune tâche en cours</h4>
                            <p class="text-gray-600 mt-2">Soumettez vos fichiers pour démarrer le traitement.</p>
                          </div>
                        </div>';
              }
              ?>
            </div>
            
            <div class="section-divider my-6"></div>
            
            <!-- Instructions -->
            <div class="mt-6">
              <h4 class="font-bold text-lg text-gray-800 flex items-center gap-2 mb-3">
                <i class="fa-solid fa-lightbulb text-emerald-600"></i>
                Instructions rapides
              </h4>
              <ul class="space-y-1 text-gray-600 text-sm">
                <li class="flex items-start gap-2">
                  <i class="fa-regular fa-circle-check text-emerald-500 mt-1"></i>
                  <span>Téléversez les fichiers Operations et Quantities au format Excel</span>
                </li>
                <li class="flex items-start gap-2">
                  <i class="fa-regular fa-circle-check text-emerald-500 mt-1"></i>
                  <span>Ajustez les décalages si nécessaire</span>
                </li>
                <li class="flex items-start gap-2">
                  <i class="fa-regular fa-circle-check text-emerald-500 mt-1"></i>
                  <span>Cliquez sur "Démarrer le traitement" et patientez</span>
                </li>
                <li class="flex items-start gap-2">
                  <i class="fa-regular fa-circle-check text-emerald-500 mt-1"></i>
                  <span>Téléchargez les résultats une fois le traitement terminé</span>
                </li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Footer -->
    <div class="text-center text-gray-500 text-sm mt-4 py-6 border-t border-gray-200">
      <p>Sonic Générateur QR - Solution professionnelle de traitement de documents</p>
      <div class="mt-2 flex justify-center gap-4">
        <a href="#" class="text-emerald-600 hover:text-emerald-800"><i class="fa-solid fa-envelope"></i> Support</a>
        <a href="#" class="text-emerald-600 hover:text-emerald-800"><i class="fa-solid fa-file-invoice"></i> Documention</a>
        <a href="#" class="text-emerald-600 hover:text-emerald-800"><i class="fa-solid fa-shield"></i> Confidentialité</a>
      </div>
    </div>
  </div>
  
  <script>
    $(function(){
      const $statusContainer = $('#status-container');

      $('#simple-form').on('submit', function(e) {
        e.preventDefault();
        
        // Update status with processing progress element
        $statusContainer.html(`
          <div class="bg-blue-50 text-blue-800 rounded-xl p-6 border border-blue-200 flex items-center gap-4">
            <div class="animate-spin text-blue-500">
              <i class="fas fa-spinner fa-2x"></i>
            </div>
            <div class="flex-1">
              <h4 class="font-bold text-lg">Envoi des fichiers en cours</h4>
              <div class="w-full bg-blue-100 h-2 rounded-lg mt-2 overflow-hidden">
                <div id="upload-progress" class="bg-blue-500 h-2 transition-all duration-300" style="width: 10%"></div>
              </div>
            </div>
          </div>
        `);
        
        // Simulate progress for UX
        let progress = 10;
        const progressInterval = setInterval(() => {
          if (progress < 80) {
            progress += 10;
            $('#upload-progress').css('width', progress + '%');
          }
        }, 300);

        const file1 = $('#input1')[0].files[0];
        const file2 = $('#input2')[0].files[0];
        const offX  = $('#offset_x').val();
        const offY  = $('#offset_y').val();
        
        if (!file1 || !file2) {
          clearInterval(progressInterval);
          $statusContainer.html('<div class="bg-red-50 text-red-800 rounded-xl p-6 border border-red-200 flex items-start gap-4"><i class="fa-solid fa-triangle-exclamation text-xl pt-1"></i><div><h4 class="font-bold text-lg">Erreur</h4><p class="text-red-600 mt-2">Veuillez sélectionner les deux fichiers.</p></div></div>');
          return;
        }

        const formData = new FormData();
        formData.append('input1', file1);
        formData.append('input2', file2);
        formData.append('offset_x', offX);
        formData.append('offset_y', offY);

        // 1) Launch background job
        $.ajax({
          url: 'submit_simple.php',
          type: 'POST',
          data: formData,
          processData: false,
          contentType: false,
          dataType: 'json',
          success(resp) {
            clearInterval(progressInterval);
            if (resp.error) {
              $statusContainer.html('<div class="bg-red-50 text-red-800 rounded-xl p-6 border border-red-200"><div class="flex items-start gap-4"><i class="fa-solid fa-triangle-exclamation text-xl pt-1"></i><div><h4 class="font-bold text-lg">Erreur de traitement</h4><p class="text-red-600 mt-2">' + resp.error + '</p></div></div></div>');
              return;
            }
            const jobId = resp.job_id;
            // 2) Show "La tâche démarre..."
            $statusContainer.html(`
              <div class="bg-blue-50 text-blue-800 rounded-xl p-6 border border-blue-200 flex items-center gap-4">
                <div class="animate-spin text-blue-500">
                  <i class="fas fa-gear fa-xl"></i>
                </div>
                <div>
                  <h4 class="font-bold text-lg">Traitement en cours</h4>
                  <p class="text-sm text-blue-600 mt-1">ID tâche: ${jobId}</p>
                </div>
              </div>
            `);

            // 3) Poll status_simple.php every 3s
            let start = Date.now();
            const maxTime = 5 * 60 * 1000; // 5 minutes
            const interval = setInterval(() => {
              if (Date.now() - start > maxTime) {
                clearInterval(interval);
                $statusContainer.html('<div class="bg-red-50 text-red-800 rounded-xl p-6 border border-red-200 flex items-start gap-4"><i class="fa-solid fa-triangle-exclamation text-xl pt-1"></i><div><h4 class="font-bold text-lg">Erreur de délai</h4><p class="text-red-600 mt-2">Délai d\'attente dépassé (5 minutes).</p></div></div>');
                return;
              }

              $.ajax({
                url: 'status_simple.php',
                method: 'GET',
                data: { job_id: jobId },
                dataType: 'json',
                success(stat) {
                  if (stat.status === 'processing') {
                    $statusContainer.html(`
                      <div class="bg-blue-50 text-blue-800 rounded-xl p-6 border border-blue-200 flex items-center gap-4">
                        <div class="animate-spin text-blue-500">
                          <i class="fas fa-gear fa-xl"></i>
                        </div>
                        <div>
                          <h4 class="font-bold text-lg">Traitement en cours…</h4>
                          <p class="text-blue-600 mt-1">${stat.elapsed} secondes écoulées</p>
                        </div>
                      </div>
                    `);
                  }
                  else if (stat.status === 'done') {
                    clearInterval(interval);
                    // Both URLs returned by status_simple.php
                    const xlsxLink = stat.download_url_xlsx;
                    const pdfLink  = stat.download_url_pdf;
                    $statusContainer.html(
                      '<div class="bg-green-50 text-green-800 rounded-xl p-6 border border-green-200">' +
                        '<div class="flex items-start gap-4 mb-4">' +
                          '<i class="fa-solid fa-circle-check text-2xl pt-1"></i>' +
                          '<div>' +
                            '<h4 class="font-bold text-lg">Traitement terminé avec succès !</h4>' +
                            '<p class="text-green-600 mt-2">Vos fichiers sont prêts à être téléchargés.</p>' +
                          '</div>' +
                        '</div>' +
                        '<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">' +
                          `<a target="_blank" href="${xlsxLink}" class="btn bg-green-600 hover:bg-green-700 text-white w-full py-3 rounded-lg font-medium flex items-center justify-center transition-all" onclick="setTimeout(function(){ window.location.reload(); },4000);">` +
                            '<i class="fa-solid fa-file-excel mr-2"></i>' +
                            'Télécharger XLSX' +
                          '</a>' +
                          `<a target="_blank" href="${pdfLink}" class="btn bg-emerald-600 hover:bg-emerald-700 text-white w-full py-3 rounded-lg font-medium flex items-center justify-center transition-all" onclick="setTimeout(function(){ window.location.reload(); },4000);">` +
                            '<i class="fa-solid fa-file-pdf mr-2"></i>' +
                            'Télécharger PDF QR' +
                          '</a>' +
                        '</div>' +
                      '</div>'
                    );
                  }
                  else if (stat.status === 'failed') {
                    clearInterval(interval);
                    $statusContainer.html('<div class="bg-red-50 text-red-800 rounded-xl p-6 border border-red-200 flex items-start gap-4"><i class="fa-solid fa-triangle-exclamation text-xl pt-1"></i><div><h4 class="font-bold text-lg">Échec du traitement</h4><p class="text-red-600 mt-2">Le traitement a échoué.</p></div></div>');
                  }
                  else {
                    // Any other custom status text
                    $statusContainer.html(`
                      <div class="bg-blue-50 text-blue-800 rounded-xl p-6 border border-blue-200 flex items-start gap-4">
                        <i class="fa-solid fa-info-circle text-xl pt-1"></i>
                        <div>
                          <h4 class="font-bold text-lg">Statut</h4>
                          <p class="text-blue-600 mt-2">${stat.status}</p>
                        </div>
                      </div>
                    `);
                  }
                },
                error() {
                  clearInterval(interval);
                  $statusContainer.html('<div class="bg-red-50 text-red-800 rounded-xl p-6 border border-red-200 flex items-start gap-4"><i class="fa-solid fa-triangle-exclamation text-xl pt-1"></i><div><h4 class="font-bold text-lg">Erreur</h4><p class="text-red-600 mt-2">Erreur lors de la vérification du statut.</p></div></div>');
                }
              });
            }, 3000);
          },
          error(xhr, txt, err) {
            clearInterval(progressInterval);
            $statusContainer.html('<div class="bg-red-50 text-red-800 rounded-xl p-6 border border-red-200 flex items-start gap-4"><i class="fa-solid fa-triangle-exclamation text-xl pt-1"></i><div><h4 class="font-bold text-lg">Erreur de service</h4><p class="text-red-600 mt-2">Erreur AJAX : ' + err + '</p></div></div>');
          }
        });
      });
      
      // Save offset when either offset field changes.
      $('input[name="offset_x"], input[name="offset_y"]').on('change', function(){
        var offsetX = $('#offset_x').val();
        var offsetY = $('#offset_y').val();
        $.ajax({
          url: 'save_offset.php',
          type: 'POST',
          data: { offset_x: offsetX, offset_y: offsetY },
          success: function(response){
            // Show saved notification
            const notification = $('<div class="fixed bottom-6 left-1/2 transform -translate-x-1/2 bg-emerald-600 text-white py-2 px-4 rounded-lg shadow-lg font-medium flex items-center gap-2 animate-fadeInOut"></div>');
            notification.html('<i class="fa-solid fa-check mr-2"></i> Décalages enregistrés avec succès');
            $('body').append(notification);
            
            // Remove after 2 seconds
            setTimeout(() => {
              notification.fadeOut(300, () => notification.remove());
            }, 2000);
          },
          error: function(xhr, status, error){
            const notification = $('<div class="fixed bottom-6 left-1/2 transform -translate-x-1/2 bg-red-600 text-white py-2 px-4 rounded-lg shadow-lg font-medium flex items-center gap-2 animate-fadeInOut"></div>');
            notification.html('<i class="fa-solid fa-triangle-exclamation mr-2"></i> Erreur lors de la sauvegarde');
            $('body').append(notification);
            
            // Remove after 2 seconds
            setTimeout(() => {
              notification.fadeOut(300, () => notification.remove());
            }, 2000);
          }
        });
      });
      
      // File upload style indicators
      $('input[type="file"]').on('change', function() {
        const fileName = $(this).val().split('\\').pop();
        if(fileName) {
          $(this).siblings('div.text-emerald-600').html(
            `<span class="file-indicator"><i class="fa-solid fa-file"></i> ${fileName}</span>`
          );
        } else {
          $(this).siblings('div.text-emerald-600').html(
            '<i class="fa-solid fa-circle-plus"></i> Choisir un fichier'
          );
        }
      });
    });
  </script>
  
  <script>
    // Animation handling
    let style = document.createElement('style');
    style.textContent = `
      @keyframes fadeInOut {
        0% { opacity: 0; bottom: 0; }
        10% { opacity: 1; bottom: 6; }
        90% { opacity: 1; bottom: 6; }
        100% { opacity: 0; bottom: 0; visibility: hidden; }
      }
      .animate-fadeInOut {
        animation: fadeInOut 2.5s ease-out forwards;
      }
    `;
    document.head.appendChild(style);
  </script>
</body>
</html>
