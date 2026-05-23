<?php
// Debug: Check if fragment is being loaded
echo "<!-- Debug: create_single_homework fragment loaded -->";

// Check admin access and process form BEFORE any HTML output
if(!is_admin()){
    echo "Du har ikke adgang til denne side";    
    header('Location: index.php');
    exit;
}

$updated = 0;
$homework_id = null;

// Check if the form is submitted
if (isset($_POST['submit_homework'])) {
    echo "<!-- Debug: Form submitted -->";
    echo "<script>console.log('🚀 Form submitted!');</script>";
    echo "<!-- Debug: POST data: " . print_r($_POST, true) . " -->";
    echo "<script>console.log('📝 POST data:', " . json_encode($_POST) . ");</script>";
    
    // First create the homework
    $data = array(
        "homework_name"      => $_POST['homework_name'],
        "short_desc"    => $_POST['description'],
        "rtl" => isset($_POST['homework_rtl']) ? 1 : 0,
        "tajweed" => isset($_POST['homework_tajweed']) ? 1 : 0,
        "course_id" => $_SESSION['course'],
        "organisation_id" => $_SESSION['organisation'],
        "recitation_id" => $_POST['recitation_id'],
        "flex_width" => isset($_POST['flex_width']) ? $_POST['flex_width'] : 0,
        );

    $dates = resolve_homework_single_assignment_dates(
        $_POST['start_date'] ?? null,
        $_POST['deadline'] ?? null
    );
    if (isset($dates['error'])) {
        error_log('create_single_homework fragment: ' . $dates['error']);
        $updated = 2;
    } else {
        $data['start_date'] = $dates['start_date'];
        $data['deadline'] = $dates['deadline'];
        $data['display_id'] = 1;
        $data['status'] = 1;

        echo "<!-- Debug: Data to insert: " . print_r($data, true) . " -->";

        $homework_id = $db->insert('homework', $data);

        echo "<!-- Debug: Insert result: " . ($homework_id ? $homework_id : 'false') . " -->";
        echo "<script>console.log('💾 Database insert result:', " . ($homework_id ? $homework_id : 'false') . ");</script>";

        if ($homework_id) {
            $_SESSION['current_homework_id'] = $homework_id;

            if (isset($_POST['homework_text']) && is_array($_POST['homework_text'])) {
                echo "<script>console.log('📚 Processing content:', " . json_encode($_POST['homework_text']) . ");</script>";
                foreach ($_POST['homework_text'] as $index => $text) {
                    if (!empty($text)) {
                        $audio = isset($_FILES['homework_audio']['name'][$index]) ? $_FILES['homework_audio']['name'][$index] : '';

                        $content_data = array(
                            "homework_id" => $homework_id,
                            "content_order" => $index,
                            "text" => $text,
                            "audio_file" => $audio,
                            "multiple" => 0,
                            "type" => 0
                        );

                        $content_id = $db->insert('homework_content', $content_data);

                        if ($content_id && isset($_FILES['homework_audio']['tmp_name'][$index]) && !empty($_FILES['homework_audio']['tmp_name'][$index])) {
                            $targetDirectory = "uploads/lektie/" . $_SESSION['organisation'] . "/" . $_SESSION['course'] . "/" . $content_id . "/";
                            $tempFile = $_FILES['homework_audio']['tmp_name'][$index];
                            $targetFile = $targetDirectory . basename($audio);

                            if (!is_dir($targetDirectory)) {
                                mkdir($targetDirectory, 0755, true);
                            }

                            move_uploaded_file($tempFile, $targetFile);
                        }
                    }
                }
            } else {
                echo "<script>console.log('⚠️ No content provided');</script>";
            }

            echo "<!-- Debug: Homework created successfully with ID: " . $homework_id . " -->";
            echo "<script>console.log('✅ Homework created successfully with ID:', " . $homework_id . ");</script>";
            echo "<script>console.log('📊 POST data:', " . json_encode($_POST) . ");</script>";
            echo "<script>console.log('📁 FILES data:', " . json_encode($_FILES) . ");</script>";
        } else {
            echo "<!-- Debug: Insert failed: " . $db->getLastError() . " -->";
            error_log("Failed to create single assignment: " . $db->getLastError());
            $updated = 2;
        }
    }
}

// Get recitations for dropdown
require('includes/recitations.php');
?>

<style>
/* Include theme colors */
@import url('../assets/css/theme-colors.css');

/* Form styling */
.form-control, .form-select, textarea {
    border-radius: 10px;
    border: 2px solid #e9ecef;
    padding: 12px 15px;
    transition: all 0.3s ease;
}

.form-control:focus, .form-select:focus {
    border-color: var(--teacher-primary);
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.form-label {
    font-weight: 600;
    color: #333;
    margin-bottom: 8px;
}

.label-column label {
    font-weight: 600;
    color: #333;
}

/* Button animations */
.btn:hover {
    transform: translateY(-2px);
    transition: all 0.3s ease;
}

.btn-primary:hover {
    box-shadow: 0 6px 20px rgba(0, 123, 255, 0.4);
}

/* Background animation */
.create-single-container {
    min-height: 80vh;
    background: var(--teacher-bg-main);
    padding: 2rem 0;
}

/* Card animation */
.card {
    animation: slideIn 0.6s ease-out;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Input group styling */
.input-group {
    border-radius: 10px;
    overflow: hidden;
}

.input-group-text {
    background: #f8f9fa;
    border: 2px solid #e9ecef;
    border-left: none;
}

/* Content section styling */
.custom-padding {
    padding: 10px;
}

.custom-separator {
    border-top: 1px solid #ccc;
    margin: 10px 0;
}

.audio-player-container {
    margin-top: 10px;
}

.custom-padding {
    padding-bottom: 20px;
}

.custom-separator {
    height: 1px;
    background-color: #ccc;
    margin-bottom: 20px;
}
</style>

<div class="create-single-container teacher-theme">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-8">
                <div class="card shadow-lg border-0" style="border-radius: 20px; backdrop-filter: blur(10px); background: rgba(255, 255, 255, 0.95);">
                    <div class="card-body p-5">

                        <div class="text-center mb-4">
                            <i class="fas fa-file-alt fa-3x text-primary mb-3"></i>
                            <h2 style="color: #333; font-weight: 600;">Opret Enkelt Lektie</h2>
                        </div>
                        
                        <!-- Back button -->
                        <div class="text-center mb-4">
                            <a href="index.php?page=create_homework" class="btn btn-outline-secondary" style="border-radius: 25px; padding: 10px 25px;">
                                <i class="fas fa-arrow-left me-2"></i>Tilbage til valg
                            </a>
                        </div>

                               <form id="mainHomeworkForm" class="custom-form" style="border-style: none;padding-top: 11px;" method="POST" action="" enctype="multipart/form-data">
                                   <input type="hidden" name="homework_id" id="homework_id" value="<?php echo $homework_id ?? ''; ?>">

                                   <!-- Common fields -->
                            <div class="row form-group">
                                <div class="col-sm-4 label-column"><label class="col-form-label" for="name-input-field">Titel</label></div>
                                <div class="col-sm-6 input-column"><input class="form-control" type="text" name="homework_name" id="name-input-field" required></div>
                            </div>
                            <div class="row form-group">
                                <div class="col-sm-4 label-column"><label class="col-form-label" for="description">Beskrivelse</label></div>
                                <div class="col-sm-8 input-column">
                                    <textarea class="form-control" name="description" id="description-input-field" rows="4" placeholder="Indtast beskrivelse af lektien..."></textarea>
                                </div>
                            </div>

                            <!-- Date fields for single assignment -->
                            <div class="row form-group" style="margin-top: 25px;">
                                <div class="col-sm-4 label-column"><label class="col-form-label" for="start_date">Start dato</label></div>
                                <div class="col-sm-6 input-column">
                                    <input type="date" class="form-control" name="start_date" id="start_date" required/>
                                </div>
                            </div>

                            <div class="row form-group" style="margin-top: 25px;">
                                <div class="col-sm-4 label-column"><label class="col-form-label" for="deadline">Deadline</label></div>
                                <div class="col-sm-6 input-column">
                                    <input type="date" class="form-control" name="deadline" id="deadline" required/>
                                </div>
                            </div>

                                   <!-- Content Section -->
                                   <div class="border-top pt-4 mt-4">
                                       <div class="d-flex justify-content-between align-items-center mb-3">
                                           <h4 class="mb-0">Tilføj Indhold til Lektien</h4>
                                           <button class="btn btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#contentSection" aria-expanded="false" aria-controls="contentSection">
                                               <i class="fas fa-plus me-2"></i>Tilføj indhold
                                           </button>
                                       </div>
                                       <p class="text-muted mb-4">Valgfrit: Tilføj tekst og lydfiler til din lektie. Du kan også oprette lektien uden indhold og tilføje det senere.</p>
                                       
                                       <div class="collapse" id="contentSection">
                                           <div class="card card-body mb-4">
                                               <!-- Action buttons moved to top -->
                                               <div class="d-flex justify-content-center align-items-center mb-4">
                                                   <button class="btn btn-success btn-lg mx-2" type="button" data-bs-toggle="modal" data-bs-target="#addLineModal" style="border-radius: 30px; font-size: 16px; padding: 8px 16px;">
                                                       <i class="fas fa-plus-circle"></i> Tilføj ny linje
                                                   </button>
                                                   <button class="btn btn-info btn-lg mx-2" onclick="showAddForm2(event)" style="border-radius: 30px; font-size: 16px; padding: 8px 16px;">
                                                       <i class="fas fa-book-open"></i> Ord fra bibliotek
                                                   </button>
                                                   <button class="btn btn-warning btn-lg mx-2" onclick="console.log('Koran vers button clicked'); if(typeof showQuranForm === 'function') { showQuranForm(event); } else { console.log('showQuranForm function not found!'); }" style="border-radius: 30px; font-size: 16px; padding: 8px 16px;">
                                                       <i class="fas fa-book"></i> Koran vers
                                                   </button>
                                               </div>
                                               
                                               <div id="dynamicInputs"></div>
                                               
                                               <!-- Quran Form -->
                                               <div id="showQuranForm" class="d-none">
                                                    <div class="mb-4">
                                                        <h5 class="mb-3">📖 Tilføj Koran Vers</h5>
                                                        
                                                        <div class="row mb-3">
                                                            <div class="col-md-6">
                                                                <label for="startSurah" class="form-label">Start Surah</label>
                                                                <select class="form-control" id="startSurah" name="startSurah">
                                                                    <option value="">Vælg surah...</option>
                                                                    <?php
                                                                    $surahData = json_decode(file_get_contents('includes/surah_info.json'), true);
                                                                    foreach ($surahData['surahs'] as $surah) {
                                                                        echo "<option value=\"{$surah['number']}\" data-verses=\"{$surah['verses']}\">{$surah['number']}. {$surah['name']}</option>";
                                                                    }
                                                                    ?>
                                                                </select>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <label for="startAyah" class="form-label">Start Ayah</label>
                                                                <select class="form-control" id="startAyah" name="startAyah" disabled>
                                                                    <option value="">Vælg ayah...</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="row mb-3">
                                                            <div class="col-md-6">
                                                                <label for="endSurah" class="form-label">Slut Surah</label>
                                                                <select class="form-control" id="endSurah" name="endSurah" disabled>
                                                                    <option value="">Vælg først start surah...</option>
                                                                    <?php
                                                                    foreach ($surahData['surahs'] as $surah) {
                                                                        echo "<option value=\"{$surah['number']}\" data-verses=\"{$surah['verses']}\">{$surah['number']}. {$surah['name']}</option>";
                                                                    }
                                                                    ?>
                                                                </select>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <label for="endAyah" class="form-label">Slut Ayah</label>
                                                                <select class="form-control" id="endAyah" name="endAyah" disabled>
                                                                    <option value="">Vælg først slut surah...</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="alert alert-info mb-3">
                                                            <i class="fas fa-info-circle me-2"></i>
                                                            <strong>Tip:</strong> Vælg det område af Koranen som skal tilføjes til lektien. Systemet vil automatisk generere versene med formatet {surah:ayah}.
                                                        </div>
                                                        
                                                         <div class="text-center">
                                                             <button type="button" class="btn btn-success btn-lg" id="generateQuranVersesButton" style="border-radius: 25px; padding: 12px 40px; font-weight: 600; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);">
                                                                 <i class="fas fa-check me-2"></i>Bekræft og Opret Lektie
                                                             </button>
                                                         </div>
                                                    </div>
                                               </div>
                                               
                                               <!-- Ord fra bibliotek (erstatter Excel-upload) -->
                                               <div id="showAddForm2" class="d-none">
                                    <div class="mb-4">
                                        <h5 class="mb-3"><i class="fas fa-book-open me-2"></i>Ord fra bibliotek</h5>
                                        <p class="text-muted small mb-3">Administrer kategorier, importer Excel og lydfiler under <a href="index.php?page=word_library" target="_blank" rel="noopener">Ord-bibliotek</a>. Her vælger du hvilke ord lektionen skal indeholde.</p>
                                        <div class="row g-2 align-items-end mb-2">
                                            <div class="col-md-8">
                                                <label class="form-label" for="wlCategorySelect">Kategori</label>
                                                <select class="form-select" id="wlCategorySelect"></select>
                                            </div>
                                            <div class="col-md-4">
                                                <button type="button" class="btn btn-primary w-100" id="wlLoadWordsBtn">Indlæs ord</button>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mb-1" id="wlSelectAllRow" style="display:none!important;">
                                            <button type="button" class="btn btn-sm btn-outline-secondary" id="wlToggleAllBtn">
                                                <i class="fas fa-check-square me-1"></i>Vælg alle
                                            </button>
                                            <span id="wlSelectedCount" class="text-muted small"></span>
                                        </div>
                                        <style>
                                        .wl-word-chip.selected { background:#2563eb!important; border-color:#2563eb!important; color:#fff!important; }
                                        .wl-word-chip.selected span { color:#fff!important; }
                                        .wl-word-chip[data-has-audio="1"]:hover:not(.selected) { border-color:#93c5fd!important; background:#eff6ff!important; }
                                        </style>
                                        <div id="wlWordsContainer" class="border rounded p-2 mb-2" style="max-height: 280px; overflow: auto; display:flex; flex-wrap:wrap; gap:4px; background:#f8f9fa;"></div>
                                        <div id="wlSelectionSummary" class="mt-1"></div>
                                           </div>
                                               

                            <!-- Basic settings for single assignments -->
                            <div id="settingRtl" class="row form-group">
                                <div class="col-sm-4 label-column"><label class="col-form-label" for="homework_rtl">Vis fra højre (rtl) </label></div>
                                <div class="col-sm-6 input-column">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="homework_rtl" id="homework_rtl" checked>
                                    </div>
                                </div>                            
                            </div>

                            <div id="settingFlexWidth" class="row form_group"> 
                                <div class="col-sm-4 label-column"><label class="col-form-label" for="flex_width">Boks visning</label></div>
                                <div class="col-sm-8 input-column">
                                    <select class="form-select" name="flex_width" id="flex_width">
                                        <option value="0" selected>Fastsæt ikke. Udfyldes automatisk</option>
                                        <option value="1">1 Boks pr. linje. Fastsæt bredde til 100%</option>
                                        <option value="2">2 Bokse pr. linje. Fastsæt bredde til 50%</option>
                                        <option value="3">3 Bokse pr. linje. Fastsæt bredde til 33%</option>
                                        <option value="4">4 Bokse pr. linje. Fastsæt bredde til 25%</option>
                                        <option value="5">5 Bokse pr linje. Fastsæt bredde til 20%</option>
                                    </select>
                                    <small class="form-text text-muted">
                                        For ord fra bibliotek: vælg 1–5 kolonner, eller «Fastsæt ikke» for standard (4 kolonner).
                                    </small>
                                </div>
                            </div>

                            <div class="row form-group">
                                <div class="col-sm-4 label-column"><label class="col-form-label" for="homework_tajweed">Vis tajweed farver </label></div>
                                <div class="col-sm-8 input-column">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="homework_tajweed" id="homework_tajweed">
                                    </div>
                                </div>                            
                            </div>
                    
                            <!-- dropdown with reciters -->
                            <div class="row form_group"> 
                                <div class="col-sm-4 label-column"><label class="col-form-label" for="recitation_id">Vælg qari</label></div>
                                <div class="col-sm-8 input-column">
                                    <select class="form-select" name="recitation_id" id="recitation_id">
                                    <?php foreach ($recitations as $recitation): ?>
                                        <option value="<?php echo $recitation['id']; ?>">
                                            <?php echo $recitation['reciter_name']; if($recitation['style']){ echo ' - ' . $recitation['style']; } ?>
                                        </option>
                                    <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>


                        </form>

                        <!-- Submit Button - Always visible -->
                        <div class="text-center mt-4 p-4" style="background: #f8f9fa; border-radius: 15px; border: 2px dashed #dee2e6;">
                            <h5 class="mb-3">📝 Opret lektie</h5>
                            <p class="text-muted mb-4" id="submitDescription">Udfyld grundlæggende oplysninger og tilføj indhold til lektien.</p>
                             <button class="btn btn-success btn-lg" type="button" id="submitHomeworkBtn" style="border-radius: 25px; padding: 12px 40px; font-weight: 600; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);">
                                <i class="fas fa-check me-2"></i>Opret lektie
                            </button>
                        </div>

                        <?php if ($updated == 1): ?>
                            <div class="alert alert-success" role="alert">Lektien blev oprettet med succes!</div>
                        <?php elseif ($updated == 2): ?>
                            <div class="alert alert-danger" role="alert">Der opstod en fejl ved oprettelse af lektien.</div>
                        <?php endif; ?>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Line Modal -->
<div class="modal fade" id="addLineModal" tabindex="-1" aria-labelledby="addLineModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addLineModalLabel">
                    <i class="fas fa-plus-circle me-2"></i>Tilføj ny linje
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="addLineForm">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="modalTextInput" class="form-label">Arabisk tekst</label>
                            <input type="text" class="form-control" id="modalTextInput" name="modalTextInput" placeholder="Indtast arabisk tekst" required>
                        </div>
                        <div class="col-md-6">
                            <label for="modalFileInput" class="form-label">MP3 lydfil</label>
                            <input type="file" class="form-control" id="modalFileInput" name="modalFileInput" accept="audio/*" required>
                        </div>
                    </div>
                    
                    <!-- Audio Preview -->
                    <div id="modalAudioPreview" class="mb-3" style="display: none;">
                        <label class="form-label">Forhåndsvisning:</label>
                               <audio controls class="w-100" style="display: none;">
                                   <source src="" type="audio/mpeg">
                                   Din browser understøtter ikke audio elementet.
                               </audio>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Tip:</strong> Du kan tilføje flere linjer ved at klikke "Gem og tilføj næste" eller "Gem og luk" for at afslutte.
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuller</button>
                <button type="button" class="btn btn-success" onclick="saveAndAddNext()">
                    <i class="fas fa-plus me-2"></i>Gem og tilføj næste
                </button>
                <button type="button" class="btn btn-primary" onclick="saveAndClose()">
                    <i class="fas fa-check me-2"></i>Gem og luk
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Confirmation Modal -->
<div class="modal fade" id="confirmationModal" tabindex="-1" aria-labelledby="confirmationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="confirmationModalLabel">
                    <i class="fas fa-check-circle me-2"></i>Bekræft Lektie Oprettelse
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-primary mb-3"><i class="fas fa-info-circle me-2"></i>Lektie Detaljer</h6>
                        <div class="mb-2">
                            <strong>Titel:</strong> <span id="modalTitle">-</span>
                        </div>
                        <div class="mb-2">
                            <strong>Beskrivelse:</strong> <span id="modalDescription">-</span>
                        </div>
                        <div class="mb-2">
                            <strong>Start Dato:</strong> <span id="modalStartDate">-</span>
                        </div>
                        <div class="mb-2">
                            <strong>Deadline:</strong> <span id="modalDeadline">-</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-success mb-3"><i class="fas fa-book me-2"></i>Koran Indhold</h6>
                        <div id="modalQuranContent">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <span id="modalQuranText">-</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="alert alert-warning mt-3">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Bekræft:</strong> Er du sikker på at du vil oprette denne lektie med de valgte indstillinger?
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Annuller
                </button>
                <button type="button" class="btn btn-success" id="confirmSubmitButton">
                    <i class="fas fa-check me-2"></i>Ja, Opret Lektie
                </button>
            </div>
        </div>
    </div>
</div>

<script>
<?php
$_kr_script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$_kr_ajax_base = ($_kr_script_dir === '/' || $_kr_script_dir === '') ? '/ajax/' : rtrim($_kr_script_dir, '/') . '/ajax/';
?>
window.KORAN_AJAX_BASE = <?php echo json_encode($_kr_ajax_base); ?>;
/** Absolut URL til ajax/ (virker når siden er index.php?... og relative stier ellers rammer forkert) */
window.koranAjaxUrl = function(file) {
    var b = window.KORAN_AJAX_BASE;
    if (!b) {
        try { return new URL('ajax/' + file, window.location.href).href; } catch (e) { return 'ajax/' + file; }
    }
    if (b.charAt(0) === '/') {
        return window.location.origin + b + file;
    }
    try { return new URL(b + file, window.location.href).href; } catch (e2) { return b + file; }
};

/** Lokal kalenderdato YYYY-MM-DD (undgår UTC-forskydning fra toISOString() i Safari/date inputs) */
window.localDateYYYYMMDD = function() {
    const d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
};
/** Sikrer gyldige date-inputs før FormData (Safari: "The string did not match the expected pattern" ved ugyldig værdi) */
window.ensureHomeworkDateInputs = function() {
    const today = window.localDateYYYYMMDD();
    const sd = document.getElementById('start_date');
    const dl = document.getElementById('deadline');
    function fix(el) {
        if (!el) return;
        let v = (el.value || '').trim();
        if (!/^\d{4}-\d{2}-\d{2}$/.test(v)) {
            el.value = today;
            return;
        }
        const min = el.getAttribute('min');
        if (min && v < min) {
            el.value = min;
        }
    }
    fix(sd);
    fix(dl);
};

function parseJsonResponseText(text, contextLabel) {
    const t = (text || '').trim();
    if (!t) {
        throw new Error('Tom svar fra serveren. Tjek om du er logget ind.');
    }
    try {
        return JSON.parse(t);
    } catch (e) {
        console.error((contextLabel || 'JSON') + ' parse fejl. Rå svar:', t.substring(0, 500));
        throw new Error('Serveren returnerede ikke gyldig JSON. Prøv at genindlæse siden eller log ind igen.');
    }
}

// Define global functions immediately
window.showAddForm2 = function(event) {
    console.log('showAddForm2 called');
    event.preventDefault();
    
    const excelSection = document.getElementById('showAddForm2');
    console.log('Excel section found:', excelSection);
    
    // If Excel section is already open, close it
    if (!excelSection.classList.contains('d-none')) {
        excelSection.classList.add('d-none');
        console.log('Excel section closed');
        return;
    }
    
    // Clear all existing content before switching to Excel
    if (!clearAllContent()) {
        console.log('User cancelled content clearing');
        return; // User cancelled
    }
    
    // Hide other sections
    document.getElementById('showQuranForm').classList.add('d-none');
    
    // Show ord-bibliotek section
    excelSection.classList.remove('d-none');
    
    console.log('Switched to word library mode - all content cleared');
}

window.showQuranForm = function(event) {
    console.log('showQuranForm called');
    event.preventDefault();
    
    const quranSection = document.getElementById('showQuranForm');
    console.log('Quran section found:', quranSection);
    
    // If Quran section is already open, close it
    if (!quranSection.classList.contains('d-none')) {
        quranSection.classList.add('d-none');
        console.log('Quran section closed');
        return;
    }
    
    // Clear all existing content before switching to Quran
    if (!clearAllContent()) {
        console.log('User cancelled content clearing');
        return; // User cancelled
    }
    
    // Hide other sections
    document.getElementById('showAddForm2').classList.add('d-none');
    
    // Show Quran section
    quranSection.classList.remove('d-none');
    
    // Debug: Check if section is now visible
    console.log('Quran section classes after remove:', quranSection.className);
    console.log('Quran section style display:', window.getComputedStyle(quranSection).display);
    
    // Make section visible with clean styling
    quranSection.style.backgroundColor = '#ffffff';
    quranSection.style.border = '1px solid #dee2e6';
    quranSection.style.padding = '20px';
    quranSection.style.margin = '10px 0';
    quranSection.style.borderRadius = '10px';
    
    // Initialize Quran functionality when section is shown
    if (typeof setupQuranFunctionality === 'function') {
        setupQuranFunctionality();
    }
    
    console.log('Switched to Quran verses mode - all content cleared');
}

// Function to clear all content when switching methods - make globally accessible
window.clearAllContent = function(showWarning = true) {
    const dynamicInputs = document.getElementById('dynamicInputs');
    const hasExistingContent = dynamicInputs && dynamicInputs.children.length > 0;
    
    // Show warning if there's existing content
    if (hasExistingContent && showWarning) {
        const confirmed = confirm('Du har allerede tilføjet indhold. Skifter du metode vil alt eksisterende indhold blive slettet. Er du sikker?');
        if (!confirmed) {
            return false;
        }
    }
    
        // Clear dynamic inputs
        if (dynamicInputs) {
            dynamicInputs.innerHTML = '';
        }
        
        // Hide submit section when content is cleared
        hideSubmitSection();
    
    const wlSum = document.getElementById('wlSelectionSummary');
    if (wlSum) wlSum.innerHTML = '';
    const wlBox = document.getElementById('wlWordsContainer');
    if (wlBox) wlBox.innerHTML = '';
    window.currentExcelData = null;
    window._wlCategoryWords = null;
    
    // Clear Quran form
    const startSurah = document.getElementById('startSurah');
    const startAyah = document.getElementById('startAyah');
    const endSurah = document.getElementById('endSurah');
    const endAyah = document.getElementById('endAyah');
    
    if (startSurah) startSurah.value = '';
    if (startAyah) startAyah.value = '';
    if (endSurah) endSurah.value = '';
    if (endAyah) endAyah.value = '';
    
    console.log('All content cleared - ready for new method');
    return true;
}

let counter = 0;

// Modal functions
function saveAndAddNext() {
    const textInput = document.getElementById('modalTextInput');
    const fileInput = document.getElementById('modalFileInput');
    
    if (textInput.value.trim() === '' || !fileInput.files[0]) {
        alert('Udfyld venligst både tekst og vælg en lydfil');
        return;
    }
    
    addLineToForm(textInput.value, fileInput.files[0]);
    
    // Clear form for next entry
    textInput.value = '';
    fileInput.value = '';
    document.getElementById('modalAudioPreview').style.display = 'none';
    textInput.focus();
}

function saveAndClose() {
    const textInput = document.getElementById('modalTextInput');
    const fileInput = document.getElementById('modalFileInput');
    
    if (textInput.value.trim() === '' || !fileInput.files[0]) {
        alert('Udfyld venligst både tekst og vælg en lydfil');
        return;
    }
    
    addLineToForm(textInput.value, fileInput.files[0]);
    
    // Close modal
    const modal = bootstrap.Modal.getInstance(document.getElementById('addLineModal'));
    modal.hide();
    
    // Clear form
    textInput.value = '';
    fileInput.value = '';
    document.getElementById('modalAudioPreview').style.display = 'none';
}

function addLineToForm(text, file) {
    counter++;
    
    var container = document.getElementById('dynamicInputs');
    var lineNumber = container.children.length + 1;

    // Create a new div for this set of inputs
    var newInputDiv = document.createElement('div');
    newInputDiv.className = 'input-group mb-3 custom-padding';
    newInputDiv.setAttribute('draggable', true);
    newInputDiv.addEventListener('dragstart', handleDragStart, false);
    newInputDiv.addEventListener('drop', handleDrop, false);
    newInputDiv.addEventListener('dragover', handleDragOver, false);

    // Create a span for the line number
    var lineSpan = document.createElement('span');
    lineSpan.className = 'input-group-text';
    lineSpan.textContent = counter;

    // Create a separatorDiv 
    var separatorDiv = document.createElement('div');
    separatorDiv.className = 'custom-separator';

    // Create the text input
    var textInput = document.createElement('input');
    textInput.type = 'text';
    textInput.className = 'form-control';
    textInput.placeholder = 'Indtast tekst';
    textInput.name = 'homework_text[]';
    textInput.value = text;

    // Create the file input
    var fileInput = document.createElement('input');
    fileInput.type = 'file';
    fileInput.className = 'form-control';
    fileInput.accept = 'audio/*';
    fileInput.name = 'homework_audio[]';

    // Create a unique container for the audio player
    var audioPlayerContainer = document.createElement('div');
    audioPlayerContainer.className = 'audio-player-container';

    // Add event listener to the file input
    fileInput.addEventListener('change', function(event) {
        var file = event.target.files[0];
        if (file) {
            audioPlayerContainer.innerHTML = '';
            
            var audioPlayer = document.createElement('audio');
            audioPlayer.controls = true;
            
            var audioURL = URL.createObjectURL(file);
            audioPlayer.src = audioURL;
            
            audioPlayerContainer.appendChild(audioPlayer);
        }
    });

    // Append inputs to the newInputDiv
    newInputDiv.appendChild(lineSpan);
    newInputDiv.appendChild(separatorDiv);
    newInputDiv.appendChild(textInput);
    newInputDiv.appendChild(fileInput);
    newInputDiv.appendChild(audioPlayerContainer);

    // Append the newInputDiv to the dynamicInputs container
    container.appendChild(newInputDiv);
    
    // Show submit section when content is added
    showSubmitSection();
}

var draggedItem = null;

function handleDragStart(e) {
    draggedItem = this;
    e.dataTransfer.effectAllowed = 'move';
}

function handleDragOver(e) {
    e.preventDefault();
    e.dataTransfer.dropEffect = 'move';
}

function handleDrop(e) {
    e.stopPropagation();
    e.preventDefault();

    if (draggedItem !== this) {
        var container = document.getElementById('dynamicInputs');
        container.insertBefore(draggedItem, this);
    }
    updateLineNumbers();
}

function updateLineNumbers() {
    var lines = document.getElementById('dynamicInputs').children;
    for (var i = 0; i < lines.length; i++) {
        lines[i].querySelector('.input-group-text').textContent = i + 1;
    }
}

// Functions are now defined at the top of the script

           document.addEventListener('DOMContentLoaded', function() {
               console.log('Single homework page loaded');
               console.log('showQuranForm function available:', typeof showQuranForm);
               console.log('showAddForm2 function available:', typeof showAddForm2);
               
               // Check if there's already content and show submit section
               setTimeout(() => {
                   showSubmitSection();
               }, 100);
               
               // Set minimum date for date inputs to today (lokal dato — ikke UTC)
               const today = window.localDateYYYYMMDD();
               document.getElementById('start_date').setAttribute('min', today);
               document.getElementById('deadline').setAttribute('min', today);
               
               document.getElementById('start_date').value = today;
               document.getElementById('deadline').value = today;
               
               // Update homework_id after form submission
               const form = document.querySelector('form');
               form.addEventListener('submit', function(e) {
                   // Store form data for potential Excel functionality
                   const formData = new FormData(form);
                   const homeworkName = formData.get('homework_name');
                   const description = formData.get('description');
                   
                   // Store in sessionStorage for Excel functionality
                   sessionStorage.setItem('pending_homework_name', homeworkName);
                   sessionStorage.setItem('pending_homework_description', description);
               });

    // Modal audio preview
    document.getElementById('modalFileInput').addEventListener('change', function(event) {
        const file = event.target.files[0];
        const preview = document.getElementById('modalAudioPreview');
        const audio = preview.querySelector('audio');
        
        if (file) {
            const audioURL = URL.createObjectURL(file);
            audio.src = audioURL;
            preview.style.display = 'block';
        } else {
            preview.style.display = 'none';
        }
    });

    // Close all sections when modal opens
    document.getElementById('addLineModal').addEventListener('show.bs.modal', function() {
        document.getElementById('showAddForm2').classList.add('d-none');
        document.getElementById('showQuranForm').classList.add('d-none');
        
        // Clear any existing content when switching to manual mode (no warning for modal)
        clearAllContent(false);
    });

    // Quran functionality - make globally accessible
    window.setupQuranFunctionality = function() {
    const generateQuranVersesButton = document.getElementById('generateQuranVersesButton');
    const dynamicInputs = document.getElementById('dynamicInputs');

        if (!generateQuranVersesButton) {
            console.log('Quran button not found');
            return;
        }

        // Remove existing event listeners to prevent duplicates
        const newButton = generateQuranVersesButton.cloneNode(true);
        generateQuranVersesButton.parentNode.replaceChild(newButton, generateQuranVersesButton);

        newButton.addEventListener('click', function() {
        const startSurah = document.getElementById('startSurah').value;
        const startAyah = document.getElementById('startAyah').value;
        const endSurah = document.getElementById('endSurah').value;
        const endAyah = document.getElementById('endAyah').value;

        if (!startSurah || !startAyah || !endSurah || !endAyah) {
            alert('Udfyld venligst alle felter.');
            return;
        }

        // Validate that end is not before start
        const startSurahNum = parseInt(startSurah);
        const startAyahNum = parseInt(startAyah);
        const endSurahNum = parseInt(endSurah);
        const endAyahNum = parseInt(endAyah);

        if (endSurahNum < startSurahNum || 
            (endSurahNum === startSurahNum && endAyahNum < startAyahNum)) {
            console.log('Slut surah/ayah kan ikke være før start surah/ayah!');
            return;
        }

        // Generate a single entry for the verse range instead of individual verses
        console.log(`Generating verse range from ${startSurahNum}:${startAyahNum} to ${endSurahNum}:${endAyahNum}`);
        
        // Get surah names
        const surahData = <?php echo json_encode($surahData['surahs']); ?>;
        const startSurahName = surahData.find(s => s.number === startSurahNum)?.name || `Surah ${startSurahNum}`;
        const endSurahName = surahData.find(s => s.number === endSurahNum)?.name || `Surah ${endSurahNum}`;
        
        // Create display text
        let displayText;
        if (startSurahNum === endSurahNum) {
            // Same surah: "Fatiha 1-3"
            displayText = `${startSurahName} ${startAyahNum}-${endAyahNum}`;
        } else {
            // Different surahs: "Fatiha 1 - Baqarah 3"
            displayText = `${startSurahName} ${startAyahNum} - ${endSurahName} ${endAyahNum}`;
        }
        
        // Calculate total verse count
        let totalVerses = 0;
        let currentSurah = startSurahNum;
        let currentAyah = startAyahNum;

        while (currentSurah < endSurahNum || (currentSurah === endSurahNum && currentAyah <= endAyahNum)) {
            totalVerses++;
            currentAyah++;
            
            if (currentSurah < endSurahNum && currentAyah > getSurahVerseCount(currentSurah)) {
                currentSurah++;
                currentAyah = 1;
            }
            
            if (currentSurah > endSurahNum || (currentSurah === endSurahNum && currentAyah > endAyahNum)) {
                break;
            }
        }
        
        // Don't add to dynamic inputs - just show modal

        // Show confirmation modal instead of adding directly
        showConfirmationModal(displayText, totalVerses);
        
        console.log(`Viser bekræftelsesmodal for: ${displayText} (${totalVerses} vers)`);
    });
    };

    // Helper function to get verse count for a surah
    function getSurahVerseCount(surahNumber) {
        const surahData = <?php echo json_encode($surahData['surahs']); ?>;
        const surah = surahData.find(s => s.number === surahNumber);
        return surah ? surah.verses : 0;
    }

    // Setup Surah/Ayah dropdown functionality - make globally accessible
    window.setupSurahHandlers = function() {
        const startSurah = document.getElementById('startSurah');
        const startAyah = document.getElementById('startAyah');
        const endSurah = document.getElementById('endSurah');
        const endAyah = document.getElementById('endAyah');

        // Start Surah change handler
        startSurah.addEventListener('change', function() {
            const selectedSurah = this.value;
            const verses = parseInt(this.selectedOptions[0]?.dataset.verses || 0);
            
            // Clear and populate start ayah dropdown
            startAyah.innerHTML = '<option value="">Vælg ayah...</option>';
            if (selectedSurah && verses > 0) {
                for (let i = 1; i <= verses; i++) {
                    const option = document.createElement('option');
                    option.value = i;
                    option.textContent = `Ayah ${i}`;
                    startAyah.appendChild(option);
                }
                startAyah.disabled = false;
            } else {
                startAyah.disabled = true;
            }
            
            // Reset end surah/ayah when start surah changes
            endSurah.value = '';
            endSurah.disabled = true;
            endSurah.querySelector('option').textContent = 'Vælg først start surah...';
            endAyah.innerHTML = '<option value="">Vælg først slut surah...</option>';
            endAyah.disabled = true;
        });

        // Start Ayah change handler
        startAyah.addEventListener('change', function() {
            const startSurahValue = startSurah.value;
            const startAyahValue = this.value;
            const endSurahValue = endSurah.value;
            
            // Enable end surah dropdown when start ayah is selected
            if (startSurahValue && startAyahValue) {
                endSurah.disabled = false;
                endSurah.querySelector('option').textContent = 'Vælg slut surah...';
            } else {
                endSurah.disabled = true;
                endSurah.querySelector('option').textContent = 'Vælg først start surah...';
                endSurah.value = '';
                endAyah.disabled = true;
                endAyah.innerHTML = '<option value="">Vælg først slut surah...</option>';
            }
            
            // If end surah is same as start surah, update end ayah options
            if (endSurahValue === startSurahValue && startAyahValue) {
                const verses = parseInt(startSurah.selectedOptions[0]?.dataset.verses || 0);
                endAyah.innerHTML = '<option value="">Vælg ayah...</option>';
                
                for (let i = parseInt(startAyahValue); i <= verses; i++) {
                    const option = document.createElement('option');
                    option.value = i;
                    option.textContent = `Ayah ${i}`;
                    endAyah.appendChild(option);
                }
                
                // If current end ayah is invalid, clear it
                if (endAyah.value && parseInt(endAyah.value) < parseInt(startAyahValue)) {
                    endAyah.value = '';
                }
            }
        });

        // End Surah change handler
        endSurah.addEventListener('change', function() {
            const selectedSurah = this.value;
            const verses = parseInt(this.selectedOptions[0]?.dataset.verses || 0);
            const startSurahValue = startSurah.value;
            const startAyahValue = startAyah.value;
            
            // Clear and populate end ayah dropdown
            endAyah.innerHTML = '<option value="">Vælg ayah...</option>';
            if (selectedSurah && verses > 0) {
                let minAyah = 1;
                
                // If end surah is same as start surah, minimum ayah should be start ayah
                if (selectedSurah === startSurahValue && startAyahValue) {
                    minAyah = parseInt(startAyahValue);
                }
                
                for (let i = minAyah; i <= verses; i++) {
                    const option = document.createElement('option');
                    option.value = i;
                    option.textContent = `Ayah ${i}`;
                    endAyah.appendChild(option);
                }
                endAyah.disabled = false;
            } else {
                endAyah.disabled = true;
                endAyah.innerHTML = '<option value="">Vælg først slut surah...</option>';
            }
        });

        // End Ayah change handler
        endAyah.addEventListener('change', function() {
            const startSurahValue = startSurah.value;
            const startAyahValue = startAyah.value;
            const endSurahValue = endSurah.value;
            const endAyahValue = this.value;
            
            // Validate that end is not before start
            if (startSurahValue && startAyahValue && endSurahValue && endAyahValue) {
                const startSurahNum = parseInt(startSurahValue);
                const startAyahNum = parseInt(startAyahValue);
                const endSurahNum = parseInt(endSurahValue);
                const endAyahNum = parseInt(endAyahValue);
                
                // Check if end is before start
                if (endSurahNum < startSurahNum || 
                    (endSurahNum === startSurahNum && endAyahNum < startAyahNum)) {
                    console.log('Slut surah/ayah kan ikke være før start surah/ayah!');
                    this.value = '';
                    return;
                }
            }
        });
    };

    // Initialize Surah handlers
    setupSurahHandlers();

    // Initialize Quran functionality
    setupQuranFunctionality();

    // clearAllContent function is now defined at the top of the script

    // Ord fra bibliotek (erstatter Excel-upload til lektionen) — samme flow som sidste virkende commit
    window.currentExcelData = null;

    (function initWordLibraryPicker() {
        const sel = document.getElementById('wlCategorySelect');
        const loadBtn = document.getElementById('wlLoadWordsBtn');
        const wordsBox = document.getElementById('wlWordsContainer');
        const summary = document.getElementById('wlSelectionSummary');
        if (!sel || !loadBtn || !wordsBox) return;

        function escapeHtml(s) {
            const d = document.createElement('div');
            d.textContent = s;
            return d.innerHTML;
        }

        fetch(window.koranAjaxUrl('word_library_category_list.php'))
            .then(r => r.json())
            .then(data => {
                if (data.status !== 'success') {
                    sel.innerHTML = '<option value="">(fejl)</option>';
                    return;
                }
                sel.innerHTML = '<option value="">Vælg kategori...</option>' +
                    data.categories.map(c => '<option value="' + c.id + '">' + escapeHtml(c.name) + ' (' + c.word_count + ' ord)</option>').join('');
            })
            .catch(() => { sel.innerHTML = '<option value="">(netværksfejl)</option>'; });

        const selectAllRow = document.getElementById('wlSelectAllRow');
        const toggleAllBtn = document.getElementById('wlToggleAllBtn');
        const selectedCount = document.getElementById('wlSelectedCount');

        function updateToggleBtn() {
            if (!toggleAllBtn || !selectedCount) return;
            const all = wordsBox.querySelectorAll('.wl-word-chip[data-has-audio="1"]');
            const sel2 = wordsBox.querySelectorAll('.wl-word-chip[data-has-audio="1"].selected');
            const allSelected = all.length > 0 && sel2.length === all.length;
            toggleAllBtn.innerHTML = allSelected ? 'Fravælg alle' : 'Vælg alle';
            selectedCount.textContent = sel2.length + ' / ' + all.length + ' valgt';
        }

        if (toggleAllBtn) {
            toggleAllBtn.addEventListener('click', function() {
                const all = wordsBox.querySelectorAll('.wl-word-chip[data-has-audio="1"]');
                const sel2 = wordsBox.querySelectorAll('.wl-word-chip[data-has-audio="1"].selected');
                const shouldSelect = sel2.length < all.length;
                all.forEach(chip => chip.classList.toggle('selected', shouldSelect));
                updateToggleBtn();
            });
        }

        wordsBox.addEventListener('click', function(e) {
            const chip = e.target.closest('.wl-word-chip[data-has-audio="1"]');
            if (chip) { chip.classList.toggle('selected'); updateToggleBtn(); }
        });

        loadBtn.addEventListener('click', function() {
            const cid = sel.value;
            if (!cid) { alert('Vælg en kategori'); return; }
            fetch(window.koranAjaxUrl('word_library_category_words.php?category_id=' + encodeURIComponent(cid)))
                .then(r => r.json())
                .then(data => {
                    if (data.status !== 'success') {
                        wordsBox.innerHTML = '<p class="text-danger">' + (data.message || 'Fejl') + '</p>';
                        if (selectAllRow) selectAllRow.style.setProperty('display', 'none', 'important');
                        return;
                    }
                    window._wlCategoryWords = data.words;
                    if (!data.words.length) {
                        wordsBox.innerHTML = '<p class="text-muted">Ingen ord i kategorien.</p>';
                        if (selectAllRow) selectAllRow.style.setProperty('display', 'none', 'important');
                        if (summary) summary.innerHTML = '';
                        return;
                    }
                    wordsBox.innerHTML = data.words.map((w, i) => {
                        const hasAudio = w.has_audio ? '1' : '0';
                        const selClass = w.has_audio ? ' selected' : '';
                        const noAudioLabel = !w.has_audio ? '<span style="font-size:10px;color:#f59e0b;display:block;margin-top:2px;">mangler lyd</span>' : '';
                        return '<div class="wl-word-chip' + selClass + '" data-idx="' + i + '" data-has-audio="' + hasAudio + '" style="display:inline-flex;flex-direction:column;align-items:center;justify-content:center;padding:10px 14px;margin:4px;border-radius:10px;cursor:' + (w.has_audio ? 'pointer' : 'default') + ';user-select:none;border:2px solid #dee2e6;background:#f8f9fa;transition:all 0.15s ease;' + (!w.has_audio ? 'opacity:0.45;' : '') + '">'
                            + '<span dir="rtl" style="font-size:1.4rem;font-family:\'Amiri Quran\',serif;">' + escapeHtml(w.arabic_text) + '</span>'
                            + noAudioLabel
                            + '</div>';
                    }).join('');
                    if (selectAllRow) selectAllRow.style.removeProperty('display');
                    updateToggleBtn();
                    if (summary) summary.innerHTML = '';
                })
                .catch(() => {
                    wordsBox.innerHTML = '<p class="text-danger">Netværksfejl</p>';
                    if (selectAllRow) selectAllRow.style.setProperty('display', 'none', 'important');
                });
        });

        window.getSelectedLibraryWords = function() {
            const words = window._wlCategoryWords;
            if (!words) return null;
            const chips = wordsBox.querySelectorAll('.wl-word-chip.selected[data-has-audio="1"]');
            if (!chips.length) return null;
            const picked = [];
            chips.forEach(chip => {
                const w = words[parseInt(chip.dataset.idx, 10)];
                if (w && w.has_audio) picked.push({
                    library_word_id: w.id,
                    arabic_text: w.arabic_text,
                    mp3_filename: w.expected_filename,
                    mp3_library_id: w.mp3_library_id || null,
                    status: 'new'
                });
            });
            return picked.length ? picked : null;
        };
    })();

    window.submitHomeworkForm = function() {
        const form = document.getElementById('mainHomeworkForm');
        if (!form) {
            alert('Kunne ikke finde formularen.');
            return;
        }
        window.ensureHomeworkDateInputs();
        const formData = new FormData(form);
        formData.append('submit_homework', '1');

        const submitBtn = document.getElementById('submitHomeworkBtn');
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Opretter lektie...';

        fetch(window.koranAjaxUrl('create_single_homework.php'), {
            method: 'POST',
            body: formData
        })
        .then(function(response) {
            return response.text().then(function(text) {
                return parseJsonResponseText(text, 'Opret lektie');
            });
        })
        .then(jsonData => {
            if (jsonData.status === 'success') {
                const homeworkId = jsonData.homework_id;
                const libraryWords = window.getSelectedLibraryWords ? window.getSelectedLibraryWords() : null;

                if (libraryWords && libraryWords.length > 0) {
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Gemmer ord...';
                    fetch(window.koranAjaxUrl('save_excel_words.php'), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ words: libraryWords, homework_id: homeworkId })
                    })
                    .then(function(r) {
                        return r.text().then(function(text) {
                            return parseJsonResponseText(text, 'Gem ord');
                        });
                    })
                    .then(saveData => {
                        if (saveData.status === 'success') {
                            alert('Lektie oprettet!\n\n' + saveData.saved_count + ' ord gemt.');
                        } else {
                            alert('Lektie oprettet, men fejl ved gemning af ord:\n\n' + (saveData.message || 'Ukendt fejl') + (saveData.errors && saveData.errors.length ? '\n' + saveData.errors.join('\n') : ''));
                        }
                        window.location.href = 'index.php?page=homework';
                    })
                    .catch(error => {
                        alert('Lektie oprettet, men fejl ved gemning af ord:\n\n' + error.message);
                        window.location.href = 'index.php?page=homework';
                    });
                } else {
                    alert(jsonData.message || 'Lektie oprettet!');
                    window.location.href = 'index.php?page=homework';
                }
            } else {
                alert('Der skete en fejl: ' + (jsonData.message || 'Ukendt fejl'));
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        })
        .catch(error => {
            alert('Der skete en fejl: ' + error.message);
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        });
    };

    document.getElementById('submitHomeworkBtn').addEventListener('click', function() {
        const wordSection = document.getElementById('showAddForm2');
        if (wordSection && !wordSection.classList.contains('d-none')) {
            const picked = window.getSelectedLibraryWords ? window.getSelectedLibraryWords() : null;
            if (!picked || !picked.length) {
                alert('Indlæs en kategori og vælg mindst ét ord fra ord-biblioteket.');
                return;
            }
        }
        submitHomeworkForm();
    });

    // Function to update submit section when content is added
    window.showSubmitSection = function() {
        console.log('showSubmitSection called');
        const submitDescription = document.getElementById('submitDescription');
        const dynamicInputs = document.getElementById('dynamicInputs');
        
        console.log('Dynamic inputs children count:', dynamicInputs ? dynamicInputs.children.length : 'N/A');
        
        if (dynamicInputs && dynamicInputs.children.length > 0) {
            submitDescription.textContent = 'Du har tilføjet indhold til lektien. Klik nedenfor for at oprette lektien.';
            console.log('Submit description updated for content');
        } else {
            submitDescription.textContent = 'Udfyld grundlæggende oplysninger og tilføj indhold til lektien.';
            console.log('Submit description updated for no content');
        }
    };

    // Function to update submit section when content is cleared
    window.hideSubmitSection = function() {
        const submitDescription = document.getElementById('submitDescription');
        submitDescription.textContent = 'Udfyld grundlæggende oplysninger og tilføj indhold til lektien.';
    };

    // Function to show confirmation modal
    window.showConfirmationModal = function(quranText, verseCount) {
        // Get form data
        const title = document.getElementById('name-input-field').value.trim();
        const description = document.getElementById('description-input-field').value.trim();
        const startDate = document.getElementById('start_date').value;
        const deadline = document.getElementById('deadline').value;
        
        // Validate required fields
        if (!title) {
            alert('Titel er påkrævet!');
            return;
        }
        if (!startDate) {
            alert('Start dato er påkrævet!');
            return;
        }
        if (!deadline) {
            alert('Deadline er påkrævet!');
            return;
        }
        
        // Update modal content
        document.getElementById('modalTitle').textContent = title;
        document.getElementById('modalDescription').textContent = description || 'Ingen beskrivelse';
        document.getElementById('modalStartDate').textContent = startDate;
        document.getElementById('modalDeadline').textContent = deadline;
        document.getElementById('modalQuranText').textContent = `${quranText} (${verseCount} vers)`;
        
        // Show modal
        const modal = new bootstrap.Modal(document.getElementById('confirmationModal'));
        modal.show();
    };

    // Add event listener for confirmation button
    document.getElementById('confirmSubmitButton').addEventListener('click', function() {
        console.log('🔍 Quran confirmation button clicked');
        
        // Add hidden fields for Quran content before submitting
        addQuranContentToForm();
        
        // Submit via AJAX instead of form submit
        submitHomeworkForm();
    });

    // Function to add Quran content as hidden fields
    window.addQuranContentToForm = function() {
        // Get the Quran text from modal
        const quranText = document.getElementById('modalQuranText').textContent;
        
        // Extract the actual verse range from the text (remove the verse count)
        const verseRange = quranText.replace(/ \(\d+ vers\)$/, '');
        
        // Get the start and end surah/ayah values
        const startSurah = document.getElementById('startSurah').value;
        const startAyah = document.getElementById('startAyah').value;
        const endSurah = document.getElementById('endSurah').value;
        const endAyah = document.getElementById('endAyah').value;
        
        if (!startSurah || !startAyah || !endSurah || !endAyah) {
            console.error('Missing surah/ayah values');
            return;
        }
        
        // Generate individual verses
        const startSurahNum = parseInt(startSurah);
        const startAyahNum = parseInt(startAyah);
        const endSurahNum = parseInt(endSurah);
        const endAyahNum = parseInt(endAyah);
        
        let currentSurah = startSurahNum;
        let currentAyah = startAyahNum;
        let verseIndex = 0;
        
        // Generate each individual verse
        while (currentSurah < endSurahNum || (currentSurah === endSurahNum && currentAyah <= endAyahNum)) {
            // Create hidden input for each verse
            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'homework_text[]';
            hiddenInput.value = `{${currentSurah}:${currentAyah}}`;
            
            // Add to form
            document.getElementById('mainHomeworkForm').appendChild(hiddenInput);
            
            // Move to next verse
            currentAyah++;
            verseIndex++;
            
            // Check if we need to move to next surah
            if (currentSurah < endSurahNum && currentAyah > getSurahVerseCount(currentSurah)) {
                currentSurah++;
                currentAyah = 1;
            }
            
            // Check if we've reached the end
            if (currentSurah > endSurahNum || (currentSurah === endSurahNum && currentAyah > endAyahNum)) {
                break;
            }
        }
        
        console.log(`Added ${verseIndex} individual verses to form`);
    };
});
</script>
