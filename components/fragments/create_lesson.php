<?php
// Debug: Check if fragment is being loaded
echo "<!-- Debug: create_lesson fragment loaded -->";

// Check admin access and process form BEFORE any HTML output
if(!is_admin()){
    echo "Du har ikke adgang til denne side";    
    header('Location: index.php');
    exit;
}

// Check if the form is submitted
$updated = 0;
if (isset($_POST['submit'])) {
    echo "<!-- Debug: Form submitted -->";
    echo "<script>console.log('🚀 Create lesson form submitted!');</script>";
    echo "<!-- Debug: POST data: " . print_r($_POST, true) . " -->";
    echo "<script>console.log('📝 POST data:', " . json_encode($_POST) . ");</script>";

    $data = array(
        "lesson_name"      => $_POST['lesson_name'],
        "display_id" => $_POST['display_id'],
        "short_desc"    => $_POST['description'],
        "course_id" => isset($_SESSION['course']) ? $_SESSION['course'] : null,
        "organisation_id" => $_SESSION['organisation']
    );


    $id = $db->insert('lessons', $data);
    if ($id){
        $updated = 1;
        echo "<!-- Debug: Lesson created successfully with ID: " . $id . " -->";
        echo "<script>console.log('✅ Lesson created successfully with ID:', " . $id . ");</script>";
        
        // Handle file upload
        if (isset($_FILES['fileUpload'])) {
            $targetDirectory = "uploads/". $_SESSION['organisation']."/". $_SESSION['course'] . "/". $id ."/"; // Set the upload directory

            $targetFile = $targetDirectory . basename($_FILES['fileUpload']['name']);
            $uploadOk = 1;
            $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

            // Check if the directory exists, if not create it
            if (!is_dir($targetDirectory)) {
                mkdir($targetDirectory, 0755, true); // true for recursive creation
            }

            if (move_uploaded_file($_FILES['fileUpload']['tmp_name'], $targetFile)) {
                echo "<!-- Debug: File uploaded successfully -->";
                echo "<script>console.log('📁 File uploaded successfully');</script>";
                
                $data['lesson_pdf'] = $_FILES['fileUpload']['name'];

                $db->where('id', $id);
                $db->update('lessons', $data);

                //redirect to the newly created lesson 
                echo "<script>window.location.href='index.php?page=lesson&id=" . $id . "';</script>";
            } else {
                echo "<!-- Debug: File upload failed -->";
                echo "<script>console.log('❌ File upload failed');</script>";
            }
        } else {
            // No file upload, just redirect
            echo "<script>window.location.href='index.php?page=lesson&id=" . $id . "';</script>";
        }
    } else {
        $updated = 2;
        echo "<!-- Debug: Insert failed: " . $db->getLastError() . " -->";
        error_log("Failed to create lesson: " . $db->getLastError());
    }
}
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
.create-lesson-container {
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

/* Quill editor styling */
#editor-container {
    border: 2px solid #e9ecef;
    border-radius: 10px;
    min-height: 200px;
}

.ql-editor {
    min-height: 150px;
}

/* Top title styling */
.top_title {
    background: var(--teacher-bg-main);
    color: white;
    padding: 2rem 0;
    margin-bottom: 2rem;
}

.top_title h1 {
    color: white !important;
    font-weight: bold;
    font-size: 28px;
    margin: 0;
}

.sub-title-header {
    font-weight: normal !important;
    font-size: 18px;
    opacity: 0.9;
}
</style>

<div class="create-lesson-container teacher-theme">
    <div class="top_title">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <h1 class="text-center">
                        Opret lektion
                        <br>
                        <small class="sub-title-header">
                            <span style="font-weight: normal !important;">
                                Udfyld felterne for at oprette en ny lektion
                            </span>
                        </small>
                        <br><br>
                    </h1>
                </div>
            </div>
        </div>
    </div>

    <?php if($updated == 1): ?>
    <div class="container">
        <div class="alert alert-success" role="alert">
            <i class="fas fa-check-circle me-2"></i>Lektionen er blevet oprettet med succes!
        </div>
    </div>
    <?php endif; ?>
    
    <?php if($updated == 2): ?>
    <div class="container">
        <div class="alert alert-danger" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>Der skete en fejl under oprettelse af lektionen
        </div>
    </div>
    <?php endif; ?>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-8">
                <div class="card shadow-lg border-0" style="border-radius: 20px; backdrop-filter: blur(10px); background: rgba(255, 255, 255, 0.95);">
                    <div class="card-body p-5">
                        
                        <!-- Back button -->
                        <div class="text-center mb-4">
                            <button class="btn btn-outline-secondary" onclick="window.history.back()" style="border-radius: 25px; padding: 10px 25px;">
                                <i class="fas fa-arrow-left me-2"></i>Tilbage
                            </button>
                        </div>

                        <div class="text-center mb-4">
                            <i class="fas fa-book fa-3x text-primary mb-3"></i>
                            <h2 style="color: #333; font-weight: 600;">Opret Ny Lektion</h2>
                            <p class="text-muted">Udfyld felterne for at oprette en ny lektion</p>
                        </div>

                        <form class="custom-form" style="border-style: none; padding-top: 11px;" method="POST" action="" enctype="multipart/form-data">
                            <div class="row form-group">
                                <div class="col-sm-4 label-column">
                                    <label class="col-form-label" for="display_id">Nummer</label>
                                </div>
                                <div class="col-sm-6 input-column">
                                    <input class="form-control" type="text" name="display_id" id="display_id" placeholder="F.eks. 1, 2, 3..." required>
                                </div>
                            </div>
                            
                            <div class="row form-group">
                                <div class="col-sm-4 label-column">
                                    <label class="col-form-label" for="lesson_name">Titel</label>
                                </div>
                                <div class="col-sm-6 input-column">
                                    <input class="form-control" type="text" name="lesson_name" id="lesson_name" placeholder="Indtast lektionens titel" required>
                                </div>
                            </div>
                            
                            <div class="row form-group">
                                <div class="col-sm-4 label-column">
                                    <label class="col-form-label" for="description">Beskrivelse</label>
                                </div>
                                <div class="col-sm-8 input-column">
                                    <div id="editor-container" style="height: 200px;"></div>
                                    <small class="form-text text-muted">Brug editoren til at formattere din beskrivelse</small>
                                </div>
                            </div>
                            
                            <div class="row form-group">
                                <div class="col-sm-4 label-column">
                                    <label class="col-form-label" for="fileUpload">Upload PDF</label>
                                </div>
                                <div class="col-sm-6 input-column">
                                    <input class="form-control" type="file" name="fileUpload" id="fileUpload" accept="application/pdf">
                                    <small class="form-text text-muted">Vælg en PDF fil til lektionen (valgfri)</small>
                                </div>
                            </div>

                            <div class="text-center mt-4">
                                <input type="hidden" name="submit" value="needed as we disable the button..." />
                                <button class="btn btn-success btn-lg" name="submitbtn" type="submit" style="border-radius: 25px; padding: 12px 40px; font-weight: 600; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);">
                                    <i class="fas fa-plus me-2"></i>Opret lektion
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quill Editor CSS and JS -->
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('Create lesson page loaded');
    
    // Initialize Quill editor
    var quill = new Quill('#editor-container', {
        theme: 'snow',
        modules: {
            toolbar: [
                [{ 'header': [1, 2, 3, false] }],
                ['bold', 'italic', 'underline', 'strike'],
                [{ 'color': [] }, { 'background': [] }],
                [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                [{ 'indent': '-1'}, { 'indent': '+1' }],
                [{ 'align': [] }],
                ['link', 'image'],
                ['clean']
            ]
        }
    });

    // Form submission handler to include the editor's content
    document.querySelector('form').onsubmit = function() {
        var descriptionContent = document.createElement('input');
        descriptionContent.type = 'hidden';
        descriptionContent.name = 'description';
        descriptionContent.value = quill.root.innerHTML;
        this.appendChild(descriptionContent);
        
        console.log('Form submitted with description:', descriptionContent.value);
    };

    // Select the form and the submit button
    const form = document.querySelector('form');
    const submitButton = form.querySelector('button[type="submit"]');

    // Add an event listener to the form for the submit event
    form.addEventListener('submit', function(event) {
        // Disable the submit button to prevent double submission
        submitButton.disabled = true;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Opretter lektion...';
        
        console.log('Form submission started');
    });

    // File upload preview
    const fileInput = document.getElementById('fileUpload');
    fileInput.addEventListener('change', function(event) {
        const file = event.target.files[0];
        if (file) {
            console.log('File selected:', file.name, 'Size:', file.size, 'Type:', file.type);
            
            // Validate file type
            if (file.type !== 'application/pdf') {
                alert('Vælg venligst kun PDF filer');
                this.value = '';
                return;
            }
            
            // Validate file size (max 10MB)
            if (file.size > 10 * 1024 * 1024) {
                alert('Filen er for stor. Maksimal størrelse er 10MB');
                this.value = '';
                return;
            }
        }
    });
});
</script>
