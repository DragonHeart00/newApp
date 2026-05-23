<?php 
// Check admin access
if(!is_admin()){
    echo "Du har ikke adgang til denne side";    
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/../../includes/homework_content_type.php';

$homework_id = $_REQUEST['id'];
$homework = get_homework($homework_id);
$homework_content = get_homework_content($homework_id); // Fetch existing content

$updated = 0;

$primary_homework_type = homework_detect_primary_type($homework_content);
$allow_type_selection = empty($homework_content);


if(isset($_POST['delete_all'])) {
    $db->where('homework_id', $homework_id);
    if ($db->delete('homework_content')) {
        $updated = 1;
        echo "<script>window.location.href='index.php?page=create_content_homework&id=" . $homework_id . "';</script>";
    } else {
        $updated = 2;
        echo 'Delete failed: ' . $db->getLastError();
    }
}   

if (isset($_POST['submit'])) {
    // Update each content row
    foreach ($_POST['homework_text'] as $index => $text) {
        $audio = $_FILES['homework_audio']['name'][$index];
        $content_id = $_POST['content_id'][$index];
        $content_type = $_POST['content_type'][$index] ?? 'manual';

        $data = [
            "text" => $text,
            "audio_file" => $audio ? $audio : $_POST['existing_audio'][$index],
        ];

        // update multiple to be 0 if audio is uploaded
        if($audio){
            $data['multiple'] = 0;
        }

        //if text is empty then delete the row
        if(empty($text)){
            $db->where('id', $content_id);
            if ($db->delete('homework_content')) {
                $updated = 1;
            } else {
                $updated = 2;
                echo 'Delete failed: ' . $db->getLastError();
            }
            continue;
        }

        // if it is a new row, insert it
        if (empty($content_id)) {
            $data['homework_id'] = $homework_id;
            $data['multiple'] = 0;
            $data['type'] = 0; // Default value
            $data['audio_file'] = $audio;
            $data['text'] = $text;

            $content_id = $db->insert('homework_content', $data);
        }

        // Update the content in the database
        $db->where('id', $content_id);
        if ($db->update('homework_content', $data)) {
            if ($audio) {
                $targetDirectory = "uploads/lektie/" . $_SESSION['organisation'] . "/" . $_SESSION['course'] . "/" . $content_id . "/";
                $tempFile = $_FILES['homework_audio']['tmp_name'][$index];
                $targetFile = $targetDirectory . basename($audio);

                if (!is_dir($targetDirectory)) {
                    mkdir($targetDirectory, 0755, true);
                }

                move_uploaded_file($tempFile, $targetFile);
            }
            $updated = 1;
        } else {
            $updated = 2;
            echo 'Update failed: ' . $db->getLastError();
        }
    }

    echo "<script>window.location.href='index.php?page=teacher_view_homework_handin&id=" . $homework_id . "';</script>";
    exit;
}

// Get surah data for Quran verse editing
$surahData = json_decode(file_get_contents('includes/surah_info.json'), true);
?>

<style>
/* Include theme colors */
@import url('../assets/css/theme-colors.css');

input[type="text"] {
    font-size: 36px; /* Increase the font size */
}

.content-type-indicator {
    position: absolute;
    top: 5px;
    right: 5px;
    background: var(--teacher-primary);
    color: white;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 10px;
    font-weight: bold;
    z-index: 10;
}

.quran-content {
    background: #f8f9fa;
    border-left: 4px solid #28a745;
}

.page-content {
    background: #e7f3ff;
    border-left: 4px solid #007bff;
}

.excel-content {
    background: #fff3cd;
    border-left: 4px solid #ffc107;
}

.manual-content {
    background: #d1ecf1;
    border-left: 4px solid #17a2b8;
}

.homework-type-notice {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 1.25rem;
    border-radius: 15px;
    margin: 1rem 0;
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
    border: 2px solid rgba(255, 255, 255, 0.2);
    position: relative;
    overflow: hidden;
}

.homework-type-notice::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: radial-gradient(circle at top right, rgba(255, 255, 255, 0.1) 0%, transparent 60%);
    pointer-events: none;
}

.homework-type-notice h4 {
    margin: 0 0 0.5rem 0;
    font-size: 1.1rem;
    font-weight: 700;
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
}

.homework-type-notice p {
    margin: 0;
    font-size: 0.9rem;
    line-height: 1.5;
    opacity: 0.95;
    position: relative;
    z-index: 1;
}

.homework-type-notice p strong {
    display: block;
    margin-top: 0.5rem;
    font-weight: 700;
    font-size: 0.9rem;
    background: rgba(255, 255, 255, 0.15);
    padding: 0.4rem 0.75rem;
    border-radius: 8px;
    border-left: 3px solid rgba(255, 255, 255, 0.6);
}

.homework-type-notice i {
    margin-right: 0.5rem;
    font-size: 1.1rem;
}

@media (max-width: 768px) {
    .homework-type-notice {
        padding: 1rem;
        margin: 1rem 0;
    }
    
    .homework-type-notice h4 {
        font-size: 1rem;
    }
    
    .homework-type-notice p {
        font-size: 0.85rem;
    }
    
    .action-buttons-container .btn {
        width: 100%;
        margin-bottom: 0.75rem;
    }
    
    .action-buttons-container .d-flex {
        flex-direction: column;
    }
    
    .action-buttons-container .gap-3 {
        gap: 0.75rem !important;
    }
    
    .content-editor {
        padding: 0.75rem;
        margin-bottom: 0.75rem;
    }
}

.content-editor {
    position: relative;
    margin-bottom: 1rem;
    border-radius: 12px;
    padding: 1rem;
    border: 1px solid #dee2e6;
}

.quran-editor {
    display: none;
}

.page-editor {
    display: none;
}

.excel-editor {
    display: none;
}

.manual-editor {
    display: block;
}

.content-type-tabs {
    margin-bottom: 15px;
}

.content-type-tabs .btn {
    margin-right: 5px;
    margin-bottom: 5px;
}

.ayah-dropdown {
    display: none;
}

</style> 

<div class="top_title">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <h1 class="text-center" style="font-weight: bold;color: rgb(58,60,61);font-size: 24px;line-height: 66px;">
                    Rediger Aflevering: <?php echo $homework['homework_name']; ?> 
                    <br>
                    <small class="sub-title-header">
                        <span style="font-weight: normal !important;">
                            <?php echo $homework['short_desc']; ?>&nbsp;
                        </span>
                    </small>
                    <br><br>
                </h1>
            </div>
        </div>
    </div>
</div>

<div class="">
    <div class="container">
        <div class="row text-truncate" style="margin-bottom: 10%;border-style: solid;border-color: var(--bs-gray-500);border-top-style: solid;margin-top: 4%;">
            <div class="col-md-12" style="border-right-width: 0px;"></div>
            <div class="col">
                <div class="row register-form">
                    <div class="col-md-12" style="border-style: none;">
                        <div style="text-align: right;">
                            <a href="index.php?page=view_homework&id=<?php echo $homework_id; ?>" class="btn btn-info">Se lektien</a>
                        </div>
                        
                        <?php if (!$allow_type_selection): ?>
                        <!-- Homework Type Notice (only shown if content exists) -->
                        <div class="homework-type-notice">
                            <h4><i class="fas fa-info-circle"></i>Lektie Type: <?php echo homework_type_display_name($primary_homework_type); ?></h4>
                            <p>
                                <i class="fas fa-lock"></i>
                                Du kan kun redigere indhold af samme type. 
                                <?php if ($primary_homework_type === 'quran'): ?>
                                    Rediger fra surah:ayah til surah:ayah.
                                <?php elseif ($primary_homework_type === 'page'): ?>
                                    Rediger fra side til side.
                                <?php elseif ($primary_homework_type === 'excel'): ?>
                                    Rediger arabiske ord/tekster.
                                <?php else: ?>
                                    Rediger manuel tekst.
                                <?php endif; ?>
                                <strong>For at skifte til en anden type, skal du slette lektien og oprette en ny.</strong>
                            </p>
                        </div>
                        <?php else: ?>
                        <!-- Empty homework message -->
                        <div class="homework-type-notice" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                            <h4><i class="fas fa-plus-circle"></i>Tom Lektie</h4>
                            <p>
                                <i class="fas fa-info-circle"></i>
                                Denne lektie har endnu intet indhold. Tilføj den første linje nedenfor, og typen vil blive låst baseret på dit første input.
                            </p>
                        </div>
                        <?php endif; ?>
                        
                        <p style="font-weight: bold;font-size: 1.1rem;margin-top: 1rem;margin-bottom: 0.5rem;text-align: center;">Rediger felterne for lektien</p>
                        <p class="text-center" style="font-size: 0.9rem; margin-bottom: 0.5rem;">Tømmes tekst feltet, slettes linjen</p>
                        <?php if ($primary_homework_type === 'quran'): ?>
                            <p class="text-center" style="font-size: 0.9rem; margin-bottom: 1rem;">Ved koranvers ignoreres uploadet lydfil (anvendes automatisk fra systemet).</p>
                        <?php endif; ?>
                        
                        <form class="custom-form" id="homework_content_form" method="POST" action="" enctype="multipart/form-data">
                            <input type="hidden" name="id" id="homework_id" value="<?php echo $homework_id; ?>" /> 
                            
                            <div id="dynamicInputs">
                                <?php foreach($homework_content as $index => $content) { 
                                    $content_type = homework_detect_content_type($content['text']);
                                    $quran_verse = homework_extract_quran_verse($content['text']);
                                ?>
                                    <div class="content-editor <?php echo $primary_homework_type; ?>-content" data-index="<?php echo $index; ?>" data-locked-type="<?php echo $primary_homework_type; ?>">
                                        <div class="content-type-indicator">
                                            <?php echo homework_type_display_name($primary_homework_type); ?>
                                        </div>
                                        
                                        <input type="hidden" name="content_id[]" value="<?php echo $content['id']; ?>" />
                                        <input type="hidden" name="existing_audio[]" value="<?php echo $content['audio_file']; ?>" />
                                        <input type="hidden" name="content_type[]" value="<?php echo $primary_homework_type; ?>" class="content-type-input" />
                                        
                                        <?php if ($primary_homework_type === 'manual'): ?>
                                        <!-- Manual Text Editor -->
                                        <div class="manual-editor content-editor-section" style="display: block;">
                                            <div class="input-group mb-3">
                                                <span class="input-group-text"><?php echo $index + 1; ?></span>
                                                <input type="text" class="form-control" name="homework_text[]" value="<?php echo $content['text']; ?>" placeholder="Indtast tekst" />
                                                <input type="file" class="form-control" name="homework_audio[]" accept="audio/*" />
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($primary_homework_type === 'quran'): ?>
                                        <!-- Quran Verse Editor -->
                                        <div class="quran-editor content-editor-section" style="display: block;">
                                            <div class="row g-2">
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold mb-1" style="font-size: 0.9rem;">Surah</label>
                                                    <select class="form-control surah-select" onchange="updateAyahOptions(<?php echo $index; ?>)" data-initial-surah="<?php echo $quran_verse ? $quran_verse['surah'] : ''; ?>" style="padding: 0.5rem 0.75rem;">
                                                        <option value="">Vælg surah...</option>
                                                        <?php foreach ($surahData['surahs'] as $surah) { ?>
                                                            <option value="<?php echo $surah['number']; ?>" data-verses="<?php echo $surah['verses']; ?>" <?php echo ($quran_verse && $quran_verse['surah'] == $surah['number']) ? 'selected' : ''; ?>>
                                                                <?php echo $surah['number']; ?>. <?php echo $surah['name']; ?>
                                                            </option>
                                                        <?php } ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold mb-1" style="font-size: 0.9rem;">Ayah</label>
                                                    <select class="form-control ayah-select" data-initial-ayah="<?php echo $quran_verse ? $quran_verse['ayah'] : ''; ?>" style="padding: 0.5rem 0.75rem;">
                                                        <option value="">Vælg ayah...</option>
                                                        <?php 
                                                        if ($quran_verse) {
                                                            // Pre-populate ayah options for existing verses
                                                            foreach ($surahData['surahs'] as $surah) {
                                                                if ($surah['number'] == $quran_verse['surah']) {
                                                                    for ($i = 1; $i <= $surah['verses']; $i++) {
                                                                        $selected = ($i == $quran_verse['ayah']) ? 'selected' : '';
                                                                        echo "<option value='$i' $selected>Ayah $i</option>";
                                                                    }
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                        ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <input type="hidden" name="homework_text[]" value="<?php echo $content['text']; ?>" class="quran-text-input" />
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($primary_homework_type === 'page'): ?>
                                        <!-- Page Number Editor -->
                                        <div class="page-editor content-editor-section" style="display: block;">
                                            <div class="input-group mb-3">
                                                <span class="input-group-text"><?php echo $index + 1; ?></span>
                                                <span class="input-group-text">Side</span>
                                                <input type="number" class="form-control" name="homework_text[]" value="<?php echo preg_replace('/[^0-9]/', '', $content['text']); ?>" placeholder="Indtast sidenummer" min="1" max="604" />
                                                <input type="file" class="form-control" name="homework_audio[]" accept="audio/*" />
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($primary_homework_type === 'excel'): ?>
                                        <!-- Excel/Word Editor -->
                                        <div class="excel-editor content-editor-section" style="display: block;">
                                            <div class="input-group mb-3">
                                                <span class="input-group-text"><?php echo $index + 1; ?></span>
                                                <input type="text" class="form-control" name="homework_text[]" value="<?php echo $content['text']; ?>" placeholder="Indtast arabisk tekst" dir="rtl" />
                                                <input type="file" class="form-control" name="homework_audio[]" accept="audio/*" />
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <div class="audio-player-container">
                                            <?php if($content['audio_file']) { 
                                                if($content['multiple'] == 0){ ?>
                                                <audio controls src="<?php echo "uploads/lektie/" . $_SESSION['organisation'] . "/" . $_SESSION['course'] . "/" . $content['id'] . "/" . $content['audio_file']; ?>"></audio>
                                            <?php } else { 
                                                $audiofilewithextensionchecked = explode(".", $content['audio_file']);
                                                $audiofilewithextension = $audiofilewithextensionchecked[0];
                                                $directory_multiple = "uploads/" . $_SESSION['organisation'] . "/";
                                                $audiofilewithextension = findAudioFileWithoutExtension($directory_multiple, $audiofilewithextension);
                                            ?>
                                                <audio controls src="<?php echo $directory_multiple . $audiofilewithextension; ?>"></audio> <b>*</b>
                                            <?php } ?>
                                            <?php } ?>
                                        </div>
                                    </div>
                                <?php } ?>
                            </div>

                            <!-- Action Buttons -->
                            <div class="action-buttons-container mt-3">
                                <!-- Add New Line Button -->
                                <div class="text-center mb-3">
                                    <button class="btn btn-success btn-lg" onclick="showAddForm(event)" style="padding: 0.75rem 2rem; font-size: 1rem; border-radius: 12px; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);">
                                        <i class="fas fa-plus-circle me-2"></i>Tilføj ny linje
                                    </button>
                                </div>

                                <!-- Save and Back Buttons -->
                                <div class="d-flex justify-content-center gap-3 mb-3 flex-wrap">
                                    <button class="btn btn-outline-secondary btn-lg" type="button" onclick="window.history.back();" style="padding: 0.65rem 1.5rem; border-radius: 10px; min-width: 160px; font-size: 0.95rem;">
                                        <i class="fas fa-arrow-left me-2"></i>Gå tilbage
                                    </button>
                                    <button class="btn btn-primary btn-lg" name="submit" type="submit" style="padding: 0.65rem 1.5rem; border-radius: 10px; min-width: 160px; font-size: 0.95rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);">
                                        <i class="fas fa-save me-2"></i>Gem ændringer
                                    </button>
                                </div>
                            </div>
                        </form>

                        <!-- Delete All Button (separated) -->
                        <div class="text-center mt-3 pt-3" style="border-top: 2px solid #dee2e6;">
                            <button class="btn btn-outline-danger btn-lg" onclick="deleteAllRows(event)" style="padding: 0.65rem 1.5rem; border-radius: 10px; min-width: 180px; font-size: 0.95rem;">
                                <i class="fas fa-trash-alt me-2"></i>Slet alt
                            </button>
                        </div>

                        <script>
                        function deleteAllRows(event) {
                            event.preventDefault();
                            if (confirm('Er du sikker på, at du vil slette alle linjer?')) {
                                document.getElementById('dynamicInputs').innerHTML = '';
                                counter = 0;

                                var form = document.createElement('form');
                                form.method = 'POST';
                                form.action = window.location.href;

                                var input = document.createElement('input');
                                input.type = 'hidden';
                                input.name = 'delete_all';
                                input.value = '1';

                                form.appendChild(input);
                                document.body.appendChild(form);
                                form.submit();
                            }
                        }
                        </script>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let counter = <?php echo count($homework_content); ?>;
const lockedHomeworkType = '<?php echo $primary_homework_type; ?>';
const lockedHomeworkTypeName = '<?php echo homework_type_display_name($primary_homework_type); ?>';
const allowTypeSelection = <?php echo $allow_type_selection ? 'true' : 'false'; ?>;

// Function to update ayah options based on selected surah
function updateAyahOptions(index) {
    const editor = document.querySelector(`[data-index="${index}"]`);
    if (!editor) return;
    
    const surahSelect = editor.querySelector('.surah-select');
    const ayahSelect = editor.querySelector('.ayah-select');
    const quranTextInput = editor.querySelector('.quran-text-input');
    
    if (!surahSelect || !ayahSelect || !quranTextInput) return;
    
    const selectedSurah = surahSelect.value;
    const selectedOption = surahSelect.options[surahSelect.selectedIndex];
    const versesCount = selectedOption.getAttribute('data-verses');
    const initialAyah = ayahSelect.getAttribute('data-initial-ayah');
    
    // Clear existing ayah options
    ayahSelect.innerHTML = '<option value="">Vælg ayah...</option>';
    
    if (selectedSurah && versesCount) {
        const numVerses = parseInt(versesCount);
        for (let i = 1; i <= numVerses; i++) {
            const option = document.createElement('option');
            option.value = i;
            option.textContent = 'Ayah ' + i;
            
            // Pre-select the initial ayah if it matches
            if (initialAyah && i == initialAyah) {
                option.selected = true;
                quranTextInput.value = `{${selectedSurah}:${i}}`;
            }
            
            ayahSelect.appendChild(option);
        }
        
        // Add change listener to update quran text
        ayahSelect.addEventListener('change', function() {
            if (this.value) {
                quranTextInput.value = `{${selectedSurah}:${this.value}}`;
            }
        });
    }
}

// No longer needed - ayah options are now pre-populated in PHP

function showAddForm(event) {
    event.preventDefault();
    counter++;

    var container = document.getElementById('dynamicInputs');

    var newInputDiv = document.createElement('div');
    newInputDiv.className = 'content-editor ' + lockedHomeworkType + '-content';
    newInputDiv.setAttribute('data-index', counter);
    newInputDiv.setAttribute('data-locked-type', lockedHomeworkType);

    let editorHTML = '';
    let typeSelectorHTML = '';


    
    // If homework is empty, allow type selection
    if (allowTypeSelection && counter === 0) {
        typeSelectorHTML = `
            <div class="content-type-tabs">
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="switchContentTypeNew(${counter}, 'manual')">Manuel Tekst</button>
                <button type="button" class="btn btn-sm btn-outline-success" onclick="switchContentTypeNew(${counter}, 'quran')">Quran Vers</button>
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="switchContentTypeNew(${counter}, 'page')">Side</button>
                <button type="button" class="btn btn-sm btn-outline-warning" onclick="switchContentTypeNew(${counter}, 'excel')">Excel/Ord</button>
            </div>
        `;
    }
    
    // Generate editor based on locked type
    if (lockedHomeworkType === 'manual') {
        editorHTML = `
            <div class="manual-editor content-editor-section" style="display: block;">
                <div class="input-group mb-3">
                    <span class="input-group-text">${counter + 1}</span>
                    <input type="text" class="form-control" name="homework_text[]" placeholder="Indtast tekst" />
                    <input type="file" class="form-control" name="homework_audio[]" accept="audio/*" />
                </div>
            </div>
        `;
    } else if (lockedHomeworkType === 'quran') {
        editorHTML = `
            <div class="quran-editor content-editor-section" style="display: block;">
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label">Surah</label>
                        <select class="form-control surah-select" onchange="updateAyahOptions(${counter})">
                            <option value="">Vælg surah...</option>
                            <?php foreach ($surahData['surahs'] as $surah) { ?>
                                <option value="<?php echo $surah['number']; ?>" data-verses="<?php echo $surah['verses']; ?>">
                                    <?php echo $surah['number']; ?>. <?php echo $surah['name']; ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Ayah</label>
                        <select class="form-control ayah-select">
                            <option value="">Vælg ayah...</option>
                        </select>
                    </div>
                </div>
                <input type="hidden" name="homework_text[]" value="" class="quran-text-input" />
            </div>
        `;
    } else if (lockedHomeworkType === 'page') {
        editorHTML = `
            <div class="page-editor content-editor-section" style="display: block;">
                <div class="input-group mb-3">
                    <span class="input-group-text">${counter + 1}</span>
                    <span class="input-group-text">Side</span>
                    <input type="number" class="form-control" name="homework_text[]" placeholder="Indtast sidenummer" min="1" max="604" />
                    <input type="file" class="form-control" name="homework_audio[]" accept="audio/*" />
                </div>
            </div>
        `;
    } else if (lockedHomeworkType === 'excel') {
        editorHTML = `
            <div class="excel-editor content-editor-section" style="display: block;">
                <div class="input-group mb-3">
                    <span class="input-group-text">${counter + 1}</span>
                    <input type="text" class="form-control" name="homework_text[]" placeholder="Indtast arabisk tekst" dir="rtl" />
                    <input type="file" class="form-control" name="homework_audio[]" accept="audio/*" />
                </div>
            </div>
        `;
    }

    newInputDiv.innerHTML = `
        <div class="content-type-indicator">${lockedHomeworkTypeName}</div>
        
        ${typeSelectorHTML}
        
        <input type="hidden" name="content_id[]" value="" />
        <input type="hidden" name="existing_audio[]" value="" />
        <input type="hidden" name="content_type[]" value="${lockedHomeworkType}" class="content-type-input" />
        
        ${editorHTML}
        
        <div class="audio-player-container"></div>
    `;

    container.appendChild(newInputDiv);
}

// Function to switch content type for new items (only when homework is empty)
function switchContentTypeNew(index, type) {
    if (!allowTypeSelection) return;
    
    const editor = document.querySelector(`[data-index="${index}"]`);
    const typeInput = editor.querySelector('.content-type-input');
    const indicator = editor.querySelector('.content-type-indicator');
    
    // Update type
    typeInput.value = type;
    
    // Update class
    editor.className = 'content-editor ' + type + '-content';
    editor.setAttribute('data-locked-type', type);
    
    // Remove all existing editors
    const existingEditors = editor.querySelectorAll('.content-editor-section');
    existingEditors.forEach(e => e.remove());
    
    // Create new editor based on type
    let newEditorHTML = '';
    let newTypeName = '';
    
    if (type === 'manual') {
        newTypeName = 'Manuel tekst';
        newEditorHTML = `
            <div class="manual-editor content-editor-section" style="display: block;">
                <div class="input-group mb-3">
                    <span class="input-group-text">${index + 1}</span>
                    <input type="text" class="form-control" name="homework_text[]" placeholder="Indtast tekst" />
                    <input type="file" class="form-control" name="homework_audio[]" accept="audio/*" />
                </div>
            </div>
        `;
    } else if (type === 'quran') {
        newTypeName = 'Ayah-baseret (Koranvers)';
        newEditorHTML = `
            <div class="quran-editor content-editor-section" style="display: block;">
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label">Surah</label>
                        <select class="form-control surah-select" onchange="updateAyahOptions(${index})">
                            <option value="">Vælg surah...</option>
                            <?php foreach ($surahData['surahs'] as $surah) { ?>
                                <option value="<?php echo $surah['number']; ?>" data-verses="<?php echo $surah['verses']; ?>">
                                    <?php echo $surah['number']; ?>. <?php echo $surah['name']; ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Ayah</label>
                        <select class="form-control ayah-select">
                            <option value="">Vælg ayah...</option>
                        </select>
                    </div>
                </div>
                <input type="hidden" name="homework_text[]" value="" class="quran-text-input" />
            </div>
        `;
    } else if (type === 'page') {
        newTypeName = 'Side-baseret';
        newEditorHTML = `
            <div class="page-editor content-editor-section" style="display: block;">
                <div class="input-group mb-3">
                    <span class="input-group-text">${index + 1}</span>
                    <span class="input-group-text">Side</span>
                    <input type="number" class="form-control" name="homework_text[]" placeholder="Indtast sidenummer" min="1" max="604" />
                    <input type="file" class="form-control" name="homework_audio[]" accept="audio/*" />
                </div>
            </div>
        `;
    } else if (type === 'excel') {
        newTypeName = 'Excel/Ord-baseret';
        newEditorHTML = `
            <div class="excel-editor content-editor-section" style="display: block;">
                <div class="input-group mb-3">
                    <span class="input-group-text">${index + 1}</span>
                    <input type="text" class="form-control" name="homework_text[]" placeholder="Indtast arabisk tekst" dir="rtl" />
                    <input type="file" class="form-control" name="homework_audio[]" accept="audio/*" />
                </div>
            </div>
        `;
    }
    
    indicator.textContent = newTypeName;
    
    // Insert new editor before audio player container
    const audioContainer = editor.querySelector('.audio-player-container');
    audioContainer.insertAdjacentHTML('beforebegin', newEditorHTML);
}
</script>
