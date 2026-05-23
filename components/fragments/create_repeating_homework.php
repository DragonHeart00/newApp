<?php
// Check admin access and process form BEFORE any HTML output
if(!is_admin()){
    echo "Du har ikke adgang til denne side";    
    header('Location: index.php');
    exit;
}

// Check if the form is submitted
$updated = 0;
if (isset($_POST['submit'])) {
    $data = array(
        "homework_name"      => $_POST['homework_name'],
        "short_desc"    => $_POST['description'],
        "rtl" => isset($_POST['homework_rtl']) ? 1 : 0,
        "tajweed" => isset($_POST['homework_tajweed']) ? 1 : 0,
        "course_id" => $_SESSION['course'],
        "organisation_id" => $_SESSION['organisation'],
        "recitation_id" => $_POST['recitation_id'],
        "flex_width" => $_POST['flex_width']
        );

    // Add start_date for repeating assignments
    if (isset($_POST['start_date'])) {
        $start_date = $_POST['start_date'] . ' 00:00';
        $start_dateFormatted = convert_danish_datetime_to_mysql($start_date);
        $data['start_date'] = $start_dateFormatted;
    }
    
    // Store form data in session for the planning page
    $_SESSION['repeating_homework_data'] = $data;
    $_SESSION['repeating_homework_selections'] = array(
        'distributionType' => $_POST['distributionType'] ?? '',
        'startSurah' => $_POST['startSurah'] ?? '',
        'startAyah' => $_POST['startAyah'] ?? '',
        'endSurah' => $_POST['endSurah'] ?? '',
        'endAyah' => $_POST['endAyah'] ?? '',
        'ayahsPerInterval' => $_POST['ayahsPerInterval'] ?? '',
        'startPage' => $_POST['startPage'] ?? '',
        'endPage' => $_POST['endPage'] ?? '',
        'pagesPerDay' => $_POST['pagesPerDay'] ?? '',
    );
    
    // Use JavaScript redirect since we're inside index.php
    echo "<script>window.location.href='index.php?page=schedule_repeating_homework';</script>";
    exit;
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

/* Radio button styling */
.form-check-input:checked {
    background-color: var(--teacher-primary);
    border-color: var(--teacher-primary);
}

.form-check-label {
    font-weight: 500;
    color: #333;
}

/* Button animations */
.btn:hover {
    transform: translateY(-2px);
    transition: all 0.3s ease;
}

.btn-success:hover {
    box-shadow: 0 6px 20px rgba(0, 123, 255, 0.4);
}

/* Background animation */
.create-repeating-container {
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

/* Distribution type buttons */
.btn-group .btn {
    border-radius: 10px;
    margin: 0 5px;
}

.btn-group .btn-check:checked + .btn {
    background-color: #28a745;
    border-color: #28a745;
    color: white;
}

/* Advanced settings toggle */
#toggle-advanced-settings {
    color: #28a745;
    text-decoration: none;
    font-weight: 500;
}

#toggle-advanced-settings:hover {
    color: #20c997;
    text-decoration: underline;
}

/* Alert styling */
.alert {
    border: none;
    border-radius: 15px;
}
</style>

<div class="create-repeating-container teacher-theme">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-8">
                <div class="card shadow-lg border-0" style="border-radius: 20px; backdrop-filter: blur(10px); background: rgba(255, 255, 255, 0.95);">
                    <div class="card-body p-5">

                        <div class="text-center mb-4">
                            <i class="fas fa-sync-alt fa-3x text-success mb-3"></i>
                            <h2 style="color: #333; font-weight: 600;">Opret Gentagende Lektier</h2>
                        </div>
                        
                        <!-- Back button -->
                        <div class="text-center mb-4">
                            <a href="index.php?page=create_homework" class="btn btn-outline-secondary" style="border-radius: 25px; padding: 10px 25px;">
                                <i class="fas fa-arrow-left me-2"></i>Tilbage til valg
                            </a>
                        </div>

                        <form class="custom-form" style="border-style: none;padding-top: 11px;" method="POST" action="index.php?page=create_repeating_homework" enctype="multipart/form-data">

                            <!-- Common fields -->
                            <div class="row form-group">
                                <div class="col-sm-4 label-column"><label class="col-form-label" for="name-input-field">Titel</label></div>
                                <div class="col-sm-6 input-column"><input class="form-control" type="text" name="homework_name" required></div>
                            </div>
                            <div class="row form-group">
                                <div class="col-sm-4 label-column"><label class="col-form-label" for="description">Beskrivelse</label></div>
                                <div class="col-sm-8 input-column">
                                    <textarea class="form-control" name="description" id="description" rows="4" placeholder="Indtast beskrivelse af lektie serien..."></textarea>
                                </div>
                            </div>

                            <!-- Start date for repeating assignment -->
                            <div class="row form-group" style="margin-top: 25px;">
                                <div class="col-sm-4 label-column"><label class="col-form-label" for="start_date">Start dato</label></div>
                                <div class="col-sm-6 input-column">
                                    <input class="form-control" type="date" name="start_date" id="start_date" required>
                                </div>
                            </div>

                            <!-- Distribution Type Selection -->
                            <div class="row form-group mb-4">
                                <div class="col-sm-4 label-column"><label class="col-form-label">Vælg type</label></div>
                                <div class="col-sm-8 input-column">
                                    <div class="btn-group w-100" role="group" aria-label="Distribution type">
                                        <input type="radio" class="btn-check" name="distributionType" id="ayahBased" value="ayah" checked>
                                        <label class="btn btn-outline-success" for="ayahBased">
                                            <i class="fas fa-book me-2"></i>Ayah-baseret
                                        </label>
                                        
                                        <input type="radio" class="btn-check" name="distributionType" id="pageBased" value="page">
                                        <label class="btn btn-outline-success" for="pageBased">
                                            <i class="fas fa-file-alt me-2"></i>Side-baseret
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Ayah-based Selection -->
                            <div id="ayahBasedSettings" class="row form-group">
                                <div class="col-sm-4 label-column"><label class="col-form-label">Vælg område</label></div>
                                <div class="col-sm-8 input-column">
                                    <div class="mb-3">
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
                                    <div class="mb-3">
                                            <label for="startAyah" class="form-label">Start Ayah</label>
                                        <select class="form-control" id="startAyah" name="startAyah" disabled>
                                            <option value="">Vælg ayah...</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                            <label for="endSurah" class="form-label">Slut Surah</label>
                                        <select class="form-control" id="endSurah" name="endSurah" disabled>
                                            <option value="">Vælg først start ayah...</option>
                                            <?php
                                            foreach ($surahData['surahs'] as $surah) {
                                                echo "<option value=\"{$surah['number']}\" data-verses=\"{$surah['verses']}\">{$surah['number']}. {$surah['name']}</option>";
                                            }
                                            ?>
                                            </select>
                                        </div>
                                    <div class="mb-3">
                                            <label for="endAyah" class="form-label">Slut Ayah</label>
                                        <select class="form-control" id="endAyah" name="endAyah" disabled>
                                            <option value="">Vælg først slut surah...</option>
                                        </select>
                                        </div>
                                    <div class="mb-3">
                                        <label for="ayahsPerInterval" class="form-label">Ayahs per lektie</label>
                                        <input type="number" class="form-control" id="ayahsPerInterval" name="ayahsPerInterval" min="1" placeholder="Antal ayahs per lektie" value="10">
                                    </div>
                                    <div class="alert alert-info">
                                        <small>Vælg det område af Koranen som opgaven skal dække.</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Page-based Selection -->
                            <div id="pageBasedSettings" class="row form-group" style="display: none;">
                                <div class="col-sm-4 label-column"><label class="col-form-label">Vælg side</label></div>
                                <div class="col-sm-8 input-column">
                                    <div class="mb-3">
                                        <label for="startPage" class="form-label">Start side</label>
                                        <select class="form-control" id="startPage" name="startPage">
                                            <option value="">Vælg start side...</option>
                                            <?php for($i = 1; $i <= 607; $i++): ?>
                                                <option value="<?php echo $i; ?>">Side <?php echo $i; ?></option>
                                            <?php endfor; ?>
                                        </select>
                                        </div>
                                    <div class="mb-3">
                                        <label for="endPage" class="form-label">Slut side</label>
                                        <select class="form-control" id="endPage" name="endPage">
                                            <option value="">Vælg slut side...</option>
                                            <?php for($i = 1; $i <= 607; $i++): ?>
                                                <option value="<?php echo $i; ?>">Side <?php echo $i; ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                            <label for="pagesPerDay" class="form-label">Sider per lektie</label>
                                        <input type="number" class="form-control" id="pagesPerDay" name="pagesPerDay" min="1" placeholder="Antal sider per lektie" value="1">
                                        </div>
                                    <div class="alert alert-info">
                                        <small>Vælg det side område som opgaven skal dække. Start side kan ikke være større end slut side.</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Advanced settings -->
                            <div class="row form-group">
                                <div class="col-sm-12 text-center">
                                    <button type="button" class="btn btn-link" id="toggle-advanced-settings">Vis avanceret indstillinger</button>
                                </div>
                            </div>

                            <div id="advanced-settings" style="display: none;">
                            <div class="row form-group">
                                    <div class="col-sm-4 label-column"><label class="col-form-label" for="homework_rtl">Vis fra højre (rtl) </label></div>
                                <div class="col-sm-6 input-column">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="homework_rtl" id="homework_rtl" checked>
                                        </div>
                                </div>
                            </div>

                                <div class="row form_group"> 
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
                            </div>

                            <div class="text-center" style="margin-top: 2rem;">
                                <button class="btn btn-success btn-lg" type="submit" name="submit" id="submit" style="border-radius: 25px; padding: 12px 40px; font-weight: 600; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);">
                                    <i class="fas fa-arrow-right me-2"></i><span id="submit-button-text">Fortsæt til planlægning</span>
                                    </button>
                            </div>

                        </form>

                        <?php if ($updated == 1): ?>
                            <div class="alert alert-success" role="alert">Lektie data gemt! Fortsætter til planlægning...</div>
                        <?php elseif ($updated == 2): ?>
                            <div class="alert alert-danger" role="alert">Der opstod en fejl ved gemning af lektie data.</div>
                        <?php endif; ?>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('=== DOM LOADED - Starting initialization ===');
    
    try {
    // Set default start date
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    document.getElementById('start_date').value = tomorrow.toISOString().split('T')[0];
        
        // Handle distribution type changes
        const distributionTypeInputs = document.querySelectorAll('input[name="distributionType"]');
        distributionTypeInputs.forEach(input => {
            input.addEventListener('change', function() {
                toggleDistributionSettings(this.value);
            });
        });
        
        // Initialize with ayah-based by default
        toggleDistributionSettings('ayah');
        
        // Handle Surah selection changes
        console.log('Setting up Surah handlers...');
        setupSurahHandlers();
        console.log('Surah handlers setup complete');
        
        // Advanced settings toggle
        document.getElementById('toggle-advanced-settings').addEventListener('click', function() {
            const advancedSettings = document.getElementById('advanced-settings');
            if (advancedSettings.style.display === 'none') {
                advancedSettings.style.display = 'block';
                this.textContent = 'Skjul avanceret indstillinger';
            } else {
                advancedSettings.style.display = 'none';
                this.textContent = 'Vis avanceret indstillinger';
            }
        });
        
        // Form submission validation
        const form = document.querySelector('form');
        form.addEventListener('submit', function(e) {
            const distributionType = document.querySelector('input[name="distributionType"]:checked').value;
            
            if (distributionType === 'ayah') {
                if (!validateAyahForm()) {
                    e.preventDefault();
                    return false;
                }
            } else if (distributionType === 'page') {
                if (!validatePageForm()) {
                    e.preventDefault();
                    return false;
                }
            }
        });
        
    } catch (error) {
        console.error('Error during initialization:', error);
        console.log('Falling back to basic functionality...');
        
        // Basic fallback - just setup surah handlers without advanced features
        try {
            setupSurahHandlers();
        } catch (fallbackError) {
            console.error('Even fallback failed:', fallbackError);
        }
    }
});
    
    // Toggle between ayah and page based settings
function toggleDistributionSettings(type) {
    const ayahSettings = document.getElementById('ayahBasedSettings');
    const pageSettings = document.getElementById('pageBasedSettings');
    
    console.log('Toggling to type:', type);
    console.log('Ayah settings element:', ayahSettings);
    console.log('Page settings element:', pageSettings);
    
    if (type === 'ayah') {
        if (ayahSettings) {
            ayahSettings.style.display = 'block';
            console.log('Showing ayah settings');
        }
        if (pageSettings) {
            pageSettings.style.display = 'none';
            console.log('Hiding page settings');
        }
    } else {
        if (ayahSettings) {
            ayahSettings.style.display = 'none';
            console.log('Hiding ayah settings');
        }
        if (pageSettings) {
            pageSettings.style.display = 'block';
            console.log('Showing page settings');
        }
    }
}

// Setup Surah dropdown handlers
function setupSurahHandlers() {
    const startSurahSelect = document.getElementById('startSurah');
    const endSurahSelect = document.getElementById('endSurah');
    const startAyahSelect = document.getElementById('startAyah');
    const endAyahSelect = document.getElementById('endAyah');
    
    console.log('Elements found:');
    console.log('startSurahSelect:', startSurahSelect);
    console.log('endSurahSelect:', endSurahSelect);
    console.log('startAyahSelect:', startAyahSelect);
    console.log('endAyahSelect:', endAyahSelect);
    
    // Test if we can access options and data
    if (startSurahSelect) {
        console.log('Start surah options count:', startSurahSelect.options.length);
        if (startSurahSelect.options.length > 1) {
            console.log('First option:', startSurahSelect.options[1]); // Skip empty option
            console.log('First option data-verses:', startSurahSelect.options[1].getAttribute('data-verses'));
            console.log('First option innerHTML:', startSurahSelect.options[1].innerHTML);
        }
    }
    
    if (startSurahSelect && startAyahSelect) {
        console.log('Adding event listener to startSurah');
        startSurahSelect.addEventListener('change', function() {
            console.log('=== START SURAH CHANGED ===');
            console.log('startSurah changed to:', this.value);
            console.log('About to call updateAyahOptions...');
            updateAyahOptions(this, startAyahSelect);
            console.log('About to call validateAndUpdateEndSurah...');
            validateAndUpdateEndSurah();
            
            // Reset end surah/ayah when start surah changes
            endSurahSelect.value = '';
            endSurahSelect.disabled = true;
            endSurahSelect.querySelector('option').textContent = 'Vælg først start ayah...';
            endAyahSelect.innerHTML = '<option value="">Vælg først slut surah...</option>';
            endAyahSelect.disabled = true;
        });
    } else {
        console.error('startSurahSelect or startAyahSelect not found!');
    }
    
    // Add listener to startAyah to update end options when start ayah changes
    if (startAyahSelect) {
        startAyahSelect.addEventListener('change', function() {
            console.log('startAyah changed to:', this.value);
            
            // Enable end surah dropdown when start ayah is selected
            if (this.value && startSurahSelect.value) {
                endSurahSelect.disabled = false;
                endSurahSelect.querySelector('option').textContent = 'Vælg slut surah...';
            } else {
                endSurahSelect.disabled = true;
                endSurahSelect.querySelector('option').textContent = 'Vælg først start ayah...';
                endSurahSelect.value = '';
                endAyahSelect.disabled = true;
                endAyahSelect.innerHTML = '<option value="">Vælg først slut surah...</option>';
            }
            
            validateAndUpdateEndAyah();
        });
    }
    
    if (endSurahSelect && endAyahSelect) {
        console.log('Adding event listener to endSurah');
        endSurahSelect.addEventListener('change', function() {
            console.log('endSurah changed to:', this.value);
            
            if (this.value) {
                updateAyahOptions(this, endAyahSelect);
                // After updating ayah options, apply start ayah validation
                setTimeout(() => validateAndUpdateEndAyah(), 50);
            } else {
                endAyahSelect.disabled = true;
                endAyahSelect.innerHTML = '<option value="">Vælg først slut surah...</option>';
            }
        });
    } else {
        console.error('endSurahSelect or endAyahSelect not found!');
    }
    
    if (endAyahSelect) {
        endAyahSelect.addEventListener('change', function() {
            console.log('endAyah changed to:', this.value);
            validateEndSelection();
        });
    }
}

// Update ayah options based on selected surah
function updateAyahOptions(surahSelect, ayahSelect) {
    console.log('=== updateAyahOptions called ===');
    console.log('Selected index:', surahSelect.selectedIndex);
    console.log('Selected value:', surahSelect.value);
    
    if (surahSelect.selectedIndex <= 0) {
        console.log('No surah selected, disabling ayah');
        ayahSelect.disabled = true;
        return;
    }
    
    const selectedOption = surahSelect.options[surahSelect.selectedIndex];
    console.log('Selected option:', selectedOption);
    console.log('Option attributes:', selectedOption.attributes);
    
    const versesCount = selectedOption.getAttribute('data-verses');
    console.log('Verses count from getAttribute:', versesCount);
    
    // Clear existing options
    ayahSelect.innerHTML = '<option value="">Vælg ayah...</option>';
    
    if (versesCount && parseInt(versesCount) > 0) {
        const numVerses = parseInt(versesCount);
        console.log('Creating', numVerses, 'ayah options');
        
        ayahSelect.disabled = false;
        
        for (let i = 1; i <= numVerses; i++) {
            const option = document.createElement('option');
            option.value = i;
            option.textContent = 'Ayah ' + i;
            ayahSelect.appendChild(option);
        }
        
        console.log('SUCCESS: Created', numVerses, 'ayah options');
    } else {
        console.log('ERROR: No verses count found or invalid');
        ayahSelect.disabled = true;
    }
}

// Validate and update end surah options based on start surah
function validateAndUpdateEndSurah() {
    const startSurahSelect = document.getElementById('startSurah');
    const endSurahSelect = document.getElementById('endSurah');
    
    const startSurahValue = parseInt(startSurahSelect.value);
    
    console.log('validateAndUpdateEndSurah called with start surah:', startSurahValue);
    
    if (startSurahValue) {
        // Disable all end surah options that are before the start surah
        for (let option of endSurahSelect.options) {
            if (option.value && parseInt(option.value) < startSurahValue) {
                option.disabled = true;
                option.style.color = '#ccc';
                option.style.backgroundColor = '#f5f5f5';
            } else {
                option.disabled = false;
                option.style.color = '';
                option.style.backgroundColor = '';
            }
        }
        
        // If current end surah is before start surah, reset it
        const currentEndSurah = parseInt(endSurahSelect.value);
        if (currentEndSurah && currentEndSurah < startSurahValue) {
            console.log('Resetting end surah because it is before start surah');
            endSurahSelect.value = '';
            const endAyahSelect = document.getElementById('endAyah');
            endAyahSelect.innerHTML = '<option value="">Vælg ayah...</option>';
            endAyahSelect.disabled = true;
        }
        
        // If same surah is selected in both start and end, validate ayahs
        const endSurahValue = parseInt(endSurahSelect.value);
        if (endSurahValue === startSurahValue) {
            setTimeout(() => validateAndUpdateEndAyah(), 100);
        }
    } else {
        // If no start surah selected, enable all end surah options
        for (let option of endSurahSelect.options) {
            option.disabled = false;
            option.style.color = '';
            option.style.backgroundColor = '';
        }
    }
}

// Validate and update end ayah options based on start ayah (when same surah)
function validateAndUpdateEndAyah() {
    const startSurahSelect = document.getElementById('startSurah');
    const endSurahSelect = document.getElementById('endSurah');
    const startAyahSelect = document.getElementById('startAyah');
    const endAyahSelect = document.getElementById('endAyah');
    
    const startSurah = parseInt(startSurahSelect.value);
    const endSurah = parseInt(endSurahSelect.value);
    const startAyah = parseInt(startAyahSelect.value);
    
    console.log('validateAndUpdateEndAyah called');
    console.log('Start Surah:', startSurah, 'End Surah:', endSurah, 'Start Ayah:', startAyah);
    
    // Only validate if we're in the same surah AND we have a start ayah
    if (startSurah && endSurah && startSurah === endSurah && startAyah) {
        console.log('Same surah validation - disabling ayahs <= ', startAyah);
        
        // Disable all end ayah options that are before or equal to start ayah
        for (let option of endAyahSelect.options) {
            if (option.value && parseInt(option.value) <= startAyah) {
                option.disabled = true;
                option.style.color = '#ccc';
                option.style.backgroundColor = '#f5f5f5';
                console.log('Disabled ayah:', option.value);
            } else {
                option.disabled = false;
                option.style.color = '';
                option.style.backgroundColor = '';
            }
        }
        
        // If current end ayah is before or equal to start ayah, reset it
        const currentEndAyah = parseInt(endAyahSelect.value);
        if (currentEndAyah && currentEndAyah <= startAyah) {
            console.log('Resetting end ayah from', currentEndAyah, 'because it is <= start ayah');
            endAyahSelect.value = '';
        }
    } else {
        console.log('Different surahs or no start ayah - enabling all end ayah options');
        // If different surahs, enable all options
        for (let option of endAyahSelect.options) {
            option.disabled = false;
            option.style.color = '';
            option.style.backgroundColor = '';
        }
    }
}

// Validate end selection
function validateEndSelection() {
    const startSurahSelect = document.getElementById('startSurah');
    const endSurahSelect = document.getElementById('endSurah');
    const startAyahSelect = document.getElementById('startAyah');
    const endAyahSelect = document.getElementById('endAyah');
    
    const startSurah = parseInt(startSurahSelect.value);
    const endSurah = parseInt(endSurahSelect.value);
    const startAyah = parseInt(startAyahSelect.value);
    const endAyah = parseInt(endAyahSelect.value);
    
    if (startSurah && endSurah && startAyah && endAyah) {
        // Check if end is before start
        if (endSurah < startSurah || (endSurah === startSurah && endAyah <= startAyah)) {
            alert('Slut position kan ikke være før eller lig med start position. Vælg venligst en senere position.');
            endSurahSelect.value = '';
            endAyahSelect.value = '';
            return false;
        }
    }
    
    return true;
}

// Validate ayah form before submission
function validateAyahForm() {
    const startSurah = parseInt(document.getElementById('startSurah').value);
    const startAyah = parseInt(document.getElementById('startAyah').value);
    const endSurah = parseInt(document.getElementById('endSurah').value);
    const endAyah = parseInt(document.getElementById('endAyah').value);
    const ayahsPerInterval = parseInt(document.getElementById('ayahsPerInterval').value);
    
    if (!startSurah || !startAyah || !endSurah || !endAyah || !ayahsPerInterval) {
        alert('Venligst udfyld alle ayah felter');
        return false;
    }
    
    if (endSurah < startSurah || (endSurah === startSurah && endAyah <= startAyah)) {
        alert('Slut position skal være efter start position');
        return false;
    }
    
    if (ayahsPerInterval <= 0) {
        alert('Ayahs per lektie skal være mindst 1');
        return false;
    }
    
    return true;
}

// Validate page form before submission
function validatePageForm() {
    const startPage = parseInt(document.getElementById('startPage').value);
    const endPage = parseInt(document.getElementById('endPage').value);
    const pagesPerDay = parseInt(document.getElementById('pagesPerDay').value);
    
    if (!startPage || !endPage || !pagesPerDay) {
        alert('Venligst udfyld alle side felter');
        return false;
    }
    
    if (endPage <= startPage) {
        alert('Slut side skal være efter start side');
        return false;
    }
    
    if (pagesPerDay <= 0) {
        alert('Sider per lektie skal være mindst 1');
        return false;
    }
    
    return true;
}
</script>
