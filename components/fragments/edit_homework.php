<?php
// Check admin access
if(!is_admin()){
    echo "Du har ikke adgang til denne side";    
    header('Location: index.php');
    exit;
}

// Check if the form is submitted
$updated = 0;
$homeworkid = $_GET['id'] ?? 0;
// make homeworkid an integer
$homeworkid = intval($homeworkid);

if (isset($_POST['submit'])) {
    // HTML5 date input provides YYYY-MM-DD format, convert to MySQL datetime
    $deadline = $_POST['deadline'] . ' 23:59:59';
    $start_date = $_POST['start_date'] . ' 00:00:00';

    $deadlineFormatted = $deadline;
    $start_dateFormatted = $start_date;

    $data = array(
        "homework_name"      => $_POST['homework_name'],
        "short_desc"    => $_POST['description'],
        "rtl" => isset($_POST['homework_rtl']) ? 1 : 0, // Check if the checkbox is checked
        "tajweed" => isset($_POST['homework_tajweed']) ? 1 : 0, // Check if the checkbox is checked        
        "course_id" => $_SESSION['course'],
        "organisation_id" => $_SESSION['organisation'],
        "deadline" => $deadlineFormatted,
        "start_date" => $start_dateFormatted,
        "recitation_id" => $_POST['recitation_id'],
        "flex_width" => $_POST['flex_width'],
    );

    $db->where ('organisation_id', $_SESSION['organisation']);
    $db->where ('id', $homeworkid);

    if ($db->update('homework', $data)) {
        $updated = 1;
        echo "<script>window.location.href='index.php?page=edit_content_homework&id=" . $homeworkid . "';</script>";
    } else {
        $updated = 2;
        echo 'update failed: ' . $db->getLastError();
    }
}

$homework_info = get_homework($homeworkid);
$homework_info['deadline'] = explode(' ', $homework_info['deadline'])[0];
$homework_info['start_date'] = explode(' ', $homework_info['start_date'])[0];
?>

<!-- Tempus Dominus Styles -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@eonasdan/tempus-dominus@6.9.4/dist/css/tempus-dominus.min.css" crossorigin="anonymous">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">

<style>
/* Include theme colors */
@import url('../assets/css/theme-colors.css');

/* Modern Container Styling - Teacher Theme */
.modern-container {
    background: var(--teacher-bg-main);
    min-height: 100vh;
    padding: 2rem 0;
}

/* Modern Header */
.modern-header {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

/* Form Card */
.form-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

/* Form Styling */
.custom-form {
    background: white;
    border-radius: 15px;
    padding: 2rem;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
}

.form-group {
    margin-bottom: 1.5rem;
}

.label-column {
    font-weight: 600;
    color: #2c3e50;
    display: flex;
    align-items: center;
}

.input-column {
    position: relative;
}

.form-control, .form-select {
    border-radius: 10px;
    border: 2px solid #e9ecef;
    padding: 0.75rem 1rem;
    transition: all 0.3s ease;
}

.form-control:focus, .form-select:focus {
    border-color: var(--teacher-primary);
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

/* Advanced Settings */
#advanced-settings {
    background: #f8f9fa;
    border-radius: 15px;
    padding: 1.5rem;
    margin-top: 1rem;
    border: 1px solid #e9ecef;
}

/* Toggle Button */
#toggle-advanced-settings {
    color: var(--teacher-primary);
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
}

#toggle-advanced-settings:hover {
    color: var(--teacher-primary-dark);
    text-decoration: none;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 2rem;
    gap: 1rem;
}

.btn-modern {
    border-radius: 25px;
    padding: 0.75rem 2rem;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    transition: all 0.3s ease;
    border: none;
}

.btn-primary-modern {
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: white;
    box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
}

.btn-primary-modern:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0, 123, 255, 0.4);
    color: white;
    text-decoration: none;
}

.btn-secondary-modern {
    background: linear-gradient(135deg, #6c757d, #495057);
    color: white;
    box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
}

.btn-secondary-modern:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(108, 117, 125, 0.4);
    color: white;
    text-decoration: none;
}

.btn-danger-modern {
    background: linear-gradient(135deg, #dc3545, #c82333);
    color: white;
    box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
}

.btn-danger-modern:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(220, 53, 69, 0.4);
    color: white;
    text-decoration: none;
}

/* Quill Editor Styling */
#editor-container {
    border: 2px solid #e9ecef;
    border-radius: 10px;
    min-height: 200px;
}

.ql-toolbar {
    border-top-left-radius: 10px;
    border-top-right-radius: 10px;
    border: 2px solid #e9ecef;
    border-bottom: none;
}

.ql-container {
    border-bottom-left-radius: 10px;
    border-bottom-right-radius: 10px;
    border: 2px solid #e9ecef;
    border-top: none;
}

/* Responsive Design */
@media (max-width: 768px) {
    .modern-container {
        padding: 1rem 0;
    }
    
    .modern-header,
    .form-card {
        padding: 1.5rem;
        margin-bottom: 1rem;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .btn-modern {
        width: 100%;
        justify-content: center;
    }
}

/* Animation */
.fade-in {
    animation: fadeIn 0.6s ease-in;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>

<div class="modern-container teacher-theme">
    <div class="container">
        <!-- Modern Header -->
        <div class="modern-header fade-in">
            <div class="text-center">
                <h1 style="font-weight: 700; color: #2c3e50; font-size: 2.5rem; margin-bottom: 1rem;">
                    <i class="fas fa-edit me-3" style="color: #007bff;"></i>
                    Rediger Lektie
                </h1>
                <p style="color: #6c757d; font-size: 1.1rem; margin: 0;">
                    <i class="fas fa-info-circle me-2"></i>
                    Indhold redigeres på næste side
                </p>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if($updated == 1){ ?>
        <div class="alert alert-success fade-in" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            Lektien er blevet opdateret
        </div>
        <?php } ?>
        <?php if($updated == 2){ ?>
        <div class="alert alert-danger fade-in" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            Der skete en fejl under opdatering af lektie
        </div>
        <?php } ?>

        <!-- Form Card -->
        <div class="form-card fade-in">
            <div class="custom-form">
                <h3 class="text-center mb-4" style="color: #2c3e50; font-weight: 600;">
                    <i class="fas fa-edit me-2"></i>
                    Udfyld felterne for at redigere lektie
                </h3>

                <form method="POST" action="index.php?page=edit_homework&id=<?php echo $homeworkid; ?>" enctype="multipart/form-data">
                    <!-- Title Field -->
                    <div class="row form-group">
                        <div class="col-sm-4 label-column">
                            <label class="col-form-label" for="name-input-field">
                                <i class="fas fa-heading me-2"></i>Titel
                            </label>
                        </div>
                        <div class="col-sm-8 input-column">
                            <input class="form-control" type="text" name="homework_name" 
                                   value="<?php echo htmlspecialchars($homework_info['homework_name']); ?>" required>
                        </div>
                    </div>

                    <!-- Description Field -->
                    <div class="row form-group">
                        <div class="col-sm-4 label-column">
                            <label class="col-form-label" for="description-field">
                                <i class="fas fa-align-left me-2"></i>Beskrivelse
                            </label>
                        </div>
                        <div class="col-sm-8 input-column">
                            <div id="editor-container" style="height: 200px;"></div>
                        </div>
                    </div>

                    <!-- Deadline Field -->
                    <div class="row form-group">
                        <div class="col-sm-4 label-column">
                            <label class="col-form-label" for="deadline">
                                <i class="fas fa-clock me-2"></i>Deadline
                            </label>
                        </div>
                        <div class="col-sm-8 input-column">
                            <div class="input-group date" id="deadline_div" data-td-target-input="nearest" data-td-target-toggle="nearest">
                                <input type="text" class="form-control" data-td-target="#deadline" name="deadline" 
                                       id="deadline" original-deadline="<?php echo $homework_info['deadline']; ?>" 
                                       value="<?php echo $homework_info['deadline']; ?>" required readonly/>
                                <span class="input-group-text" data-td-target="#deadline" data-td-toggle="datetimepicker">
                                    <i class="fas fa-calendar"></i>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Start Date Field -->
                    <div class="row form-group">
                        <div class="col-sm-4 label-column">
                            <label class="col-form-label" for="start_date">
                                <i class="fas fa-calendar-alt me-2"></i>Start dato
                            </label>
                        </div>
                        <div class="col-sm-8 input-column">
                            <div class="input-group date" id="start_date_div" data-td-target-input="nearest" data-td-target-toggle="nearest">
                                <input type="text" class="form-control" data-td-target="#start_date" name="start_date" 
                                       id="start_date" original-start_date="<?php echo $homework_info['start_date']; ?>" 
                                       value="<?php echo $homework_info['start_date']; ?>" required readonly/>
                                <span class="input-group-text" data-td-target="#start_date" data-td-toggle="datetimepicker">
                                    <i class="fas fa-calendar"></i>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Advanced Settings Toggle -->
                    <div class="row form-group">
                        <div class="col-sm-12 text-center">
                            <button type="button" class="btn btn-link" id="toggle-advanced-settings">
                                <i class="fas fa-cog me-2"></i>Vis avanceret indstillinger
                            </button>
                        </div>
                    </div>

                    <!-- Advanced Settings Container -->
                    <div id="advanced-settings" style="display: none;">
                        <!-- Display Settings -->
                        <div class="row form-group">
                            <div class="col-sm-12 text-center">
                                <hr>
                                <label class="col-form-label" style="font-weight: bold;">
                                    <i class="fas fa-eye me-2"></i>Visnings relateret
                                </label>
                            </div>
                        </div>

                        <!-- RTL Checkbox -->
                        <div class="row form-group">
                            <div class="col-sm-4 label-column">
                                <label class="col-form-label" for="homework_rtl">
                                    <i class="fas fa-text-width me-2"></i>Vis fra højre (RTL)
                                </label>
                            </div>
                            <div class="col-sm-8 input-column">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="homework_rtl" id="homework_rtl" 
                                           <?php if($homework_info['rtl'] == 1){echo "checked"; } ?>>
                                </div>
                            </div>
                        </div>

                        <!-- Box Display Settings -->
                        <div class="row form-group">
                            <div class="col-sm-4 label-column">
                                <label class="col-form-label" for="flex_width">
                                    <i class="fas fa-th me-2"></i>Boks visning
                                </label>
                            </div>
                            <div class="col-sm-8 input-column">
                                <select class="form-select" name="flex_width" id="flex_width">
                                    <option value="0" <?php if($homework_info['flex_width'] == 0){echo "selected"; } ?>>
                                        Fastsæt ikke. Udfyldes automatisk
                                    </option>
                                    <option value="1" <?php if($homework_info['flex_width'] == 1){echo "selected"; } ?>>
                                        1 Boks pr. linje. Fastsæt bredde til 100%
                                    </option>
                                    <option value="2" <?php if($homework_info['flex_width'] == 2){echo "selected"; } ?>>
                                        2 Bokse pr. linje. Fastsæt bredde til 50%
                                    </option>
                                    <option value="3" <?php if($homework_info['flex_width'] == 3){echo "selected"; } ?>>
                                        3 Bokse pr. linje. Fastsæt bredde til 33%
                                    </option>
                                    <option value="4" <?php if($homework_info['flex_width'] == 4){echo "selected"; } ?>>
                                        4 Bokse pr. linje. Fastsæt bredde til 25%
                                    </option>
                                    <option value="5" <?php if($homework_info['flex_width'] == 5){echo "selected"; } ?>>
                                        5 Bokse pr linje. Fastsæt bredde til 20%
                                    </option>
                                </select>
                                <small class="form-text text-muted">
                                    For ord fra bibliotek: 1–5 kolonner, eller «Fastsæt ikke» for standard (4 kolonner).
                                </small>
                            </div>
                        </div>

                        <!-- File Upload Link -->
                        <div class="row form-group">
                            <div class="col-sm-12 text-center">
                                <button type="button" class="btn btn-link" id="upload-button" 
                                        onclick="window.open('create_uploads.php', '_blank')">
                                    <i class="fas fa-upload me-2"></i>Upload mange filer
                                </button>
                            </div>
                        </div>

                        <!-- Quran Related Settings -->
                        <div class="row form-group">
                            <div class="col-sm-12 text-center">
                                <hr>
                                <label class="col-form-label" style="font-weight: bold;">
                                    <i class="fas fa-book-quran me-2"></i>Koran relateret
                                </label>
                            </div>
                        </div>

                        <!-- Recitation Selection -->
                        <?php require('includes/recitations.php'); ?>
                        <div class="row form-group">
                            <div class="col-sm-4 label-column">
                                <label class="col-form-label" for="recitation_id">
                                    <i class="fas fa-microphone me-2"></i>Vælg qari
                                </label>
                            </div>
                            <div class="col-sm-8 input-column">
                                <select class="form-select" name="recitation_id" id="recitation_id">
                                    <?php foreach ($recitations as $recitation): ?>
                                        <option value="<?php echo $recitation['id']; ?>" 
                                                <?php if($recitation['id'] == $homework_info['recitation_id']){echo "selected"; } ?>>
                                            <?php echo $recitation['reciter_name']; 
                                                  if($recitation['style']){ echo ' - ' . $recitation['style']; } ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Tajweed Checkbox -->
                        <div class="row form-group">
                            <div class="col-sm-4 label-column">
                                <label class="col-form-label" for="homework_tajweed">
                                    <i class="fas fa-palette me-2"></i>Vis tajweed farver
                                </label>
                            </div>
                            <div class="col-sm-8 input-column">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="homework_tajweed" id="homework_tajweed"  
                                           <?php if($homework_info['tajweed'] == 1){echo "checked"; } ?>>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="action-buttons">
                        <button class="btn-modern btn-secondary-modern" type="button" onclick="window.history.back();">
                            <i class="fas fa-arrow-left me-2"></i>Gå tilbage
                        </button>
                        <button class="btn-modern btn-primary-modern" name="submit" type="submit">
                            <i class="fas fa-save me-2"></i>Gem
                        </button>
                    </div>

                    <!-- Delete Button -->
                    <div class="text-center mt-3">
                        <a href="delete_lektie.php?id=<?php echo $homeworkid; ?>" 
                           class="btn-modern btn-danger-modern" 
                           onclick="return confirm('Er du sikker på at du vil slette denne lektie?');">
                            <i class="fas fa-trash me-2"></i>Slet lektie
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Quill Editor -->
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>

<!-- Tempus Dominus Scripts -->
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/@eonasdan/tempus-dominus@6.9.4/dist/js/tempus-dominus.min.js" crossorigin="anonymous"></script>

<script>
// Initialize Quill Editor
var htmlContent = <?php echo json_encode($homework_info['short_desc'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>;

var quill = new Quill('#editor-container', {
    theme: 'snow'
});

// Set the content of the Quill editor
quill.clipboard.dangerouslyPasteHTML(htmlContent);

// Form submission handler to include the editor's content
document.querySelector('form').onsubmit = function() {
    var descriptionContent = document.createElement('input');
    descriptionContent.type = 'hidden';
    descriptionContent.name = 'description';
    descriptionContent.value = quill.root.innerHTML;
    this.appendChild(descriptionContent);
};

// Advanced Settings Toggle
document.getElementById('toggle-advanced-settings').addEventListener('click', function() {
    var advancedSettings = document.getElementById('advanced-settings');
    if (advancedSettings.style.display === 'none') {
        advancedSettings.style.display = 'block';
        this.innerHTML = '<i class="fas fa-cog me-2"></i>Skjul avanceret indstillinger';
    } else {
        advancedSettings.style.display = 'none';
        this.innerHTML = '<i class="fas fa-cog me-2"></i>Vis avanceret indstillinger';
    }
});

// Initialize Tempus Dominus
document.addEventListener("DOMContentLoaded", function() {
    // Deadline picker
    new tempusDominus.TempusDominus(document.getElementById('deadline'), {
        localization: {
            locale: 'da',
            format: 'dd/MM/yyyy'
        },
        display: {
            components: {
                clock: false,
                calendar: true,
                decades: true,
                year: true,
                month: true,
                date: true,
                hours: false,
                minutes: false,
                seconds: false
            }
        }
    });

    // Start date picker
    new tempusDominus.TempusDominus(document.getElementById('start_date'), {
        localization: {
            locale: 'da',
            format: 'dd/MM/yyyy'
        },
        display: {
            components: {
                clock: false,
                calendar: true,
                decades: true,
                year: true,
                month: true,
                date: true,
                hours: false,
                minutes: false,
                seconds: false
            }
        }
    });

    // iOS fix for date inputs
    const deadlineInput = document.getElementById('deadline');
    if (isNaN(new Date(deadlineInput.value).getTime())) {
        const originalDeadline = deadlineInput.getAttribute('original-deadline');
        const [year, month, day] = originalDeadline.match(/\d+/g);
        const formattedOriginalDeadline = `${String(day).padStart(2, '0')}/${String(month).padStart(2, '0')}/${year}`;
        deadlineInput.value = formattedOriginalDeadline;
    }

    const startDateInput = document.getElementById('start_date');
    if (isNaN(new Date(startDateInput.value).getTime())) {
        const originalStartDate = startDateInput.getAttribute('original-start_date');
        const [year, month, day] = originalStartDate.match(/\d+/g);
        const formattedOriginalStartDate = `${String(day).padStart(2, '0')}/${String(month).padStart(2, '0')}/${year}`;
        startDateInput.value = formattedOriginalStartDate;
    }

    // Auto-set start date when deadline changes
    deadlineInput.addEventListener('change', function() {
        const deadlineValue = deadlineInput.value;
        if (deadlineValue) {
            const [day, month, year] = deadlineValue.split('/');
            const deadlineDate = new Date(year, month - 1, day);
            const startDate = new Date(deadlineDate);
            startDate.setDate(startDate.getDate() - 7);
            const formattedStartDate = `${String(startDate.getDate()).padStart(2, '0')}/${String(startDate.getMonth() + 1).padStart(2, '0')}/${startDate.getFullYear()}`;
            startDateInput.value = formattedStartDate;
        }
    });

    // Validate start date is not after deadline
    startDateInput.addEventListener('change', function() {
        const deadlineValue = deadlineInput.value;
        const startDateValue = this.value;
        if (deadlineValue && startDateValue) {
            const [day, month, year] = deadlineValue.split('/');
            const deadlineDate = new Date(year, month - 1, day);
            const [day2, month2, year2] = startDateValue.split('/');
            const startDateDate = new Date(year2, month2 - 1, day2);

            if (startDateDate > deadlineDate) {
                alert('Start dato kan ikke være større end deadline');
                this.value = '';
            }
        }
    });

    // Format dates to Danish format
    function formatDateToDanish(dateString) {
        const options = { day: '2-digit', month: '2-digit', year: 'numeric' };
        const date = new Date(dateString);
        return date.toLocaleDateString('da-DK', options);
    }

    if (startDateInput.value) {
        startDateInput.value = formatDateToDanish(startDateInput.value);
    }

    if (deadlineInput.value) {
        deadlineInput.value = formatDateToDanish(deadlineInput.value);
    }
});
</script>
