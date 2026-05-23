<?php
// Debug: Check if fragment is being loaded
echo "<!-- Debug: create_content_homework fragment loaded -->";

// Check admin access
if(!is_admin()){
    echo "Du har ikke adgang til denne side";    
    header('Location: index.php');
    exit;
}

// Get homework ID from URL
$homework_id = $_REQUEST['id'];
$homework = get_homework($homework_id);

if (!$homework) {
    echo '<div class="container"><div class="alert alert-danger">Lektie ikke fundet</div></div>';
    exit;
}

$updated = 0;

if (isset($_POST['submit'])) {
    // Loop through each text input
    foreach ($_POST['homework_text'] as $index => $text) {
        $audio = $_FILES['homework_audio']['name'][$index];
        
        $data = array(
            "homework_id"      => $homework_id,
            "content_order" => $index,
            "text"    => $text,
            "audio_file"   => $audio,
            "multiple" => 0,
            "type" => 0,
        );
    
        $id = $db->insert('homework_content', $data);
        if ($id){
            $updated = 1;
        }
    }
    
    if ($updated == 1) {
        // Redirect to homework list
        header('Location: index.php?page=homework');
        exit;
    }
}
?>

<style>
/* Include theme colors */
@import url('../assets/css/theme-colors.css');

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

.create-content-container {
    min-height: 80vh;
    background: var(--teacher-bg-main);
    padding: 2rem 0;
}
</style>

<div class="create-content-container teacher-theme">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-8">
                <div class="card shadow-lg border-0" style="border-radius: 20px; backdrop-filter: blur(10px); background: rgba(255, 255, 255, 0.95);">
                    <div class="card-body p-5">

                        <div class="text-center mb-4">
                            <i class="fas fa-edit fa-3x text-primary mb-3"></i>
                            <h2 style="color: #333; font-weight: 600;">Tilføj indhold til lektie</h2>
                            <p style="color: #666;">Lektie: <?php echo $homework['homework_name']; ?></p>
                        </div>
                        
                        <!-- Back button -->
                        <div class="text-center mb-4">
                            <a href="index.php?page=homework" class="btn btn-outline-secondary" style="border-radius: 25px; padding: 10px 25px;">
                                <i class="fas fa-arrow-left me-2"></i>Tilbage til afleveringer
                            </a>
                        </div>

                        <form method="POST" action="index.php?page=create_content_homework&id=<?php echo $homework_id; ?>" enctype="multipart/form-data">
                            
                            <div id="content-container">
                                <div class="content-item mb-4 p-3" style="border: 1px solid #e9ecef; border-radius: 10px;">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <label class="form-label">Tekst</label>
                                            <textarea class="form-control" name="homework_text[]" rows="3" placeholder="Indtast tekst her..."></textarea>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Lydfil</label>
                                            <input type="file" class="form-control" name="homework_audio[]" accept="audio/*">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="text-center mb-4">
                                <button type="button" class="btn btn-outline-primary" onclick="addContentItem()">
                                    <i class="fas fa-plus me-2"></i>Tilføj mere indhold
                                </button>
                            </div>

                            <div class="text-center">
                                <button class="btn btn-success btn-lg" type="submit" name="submit" style="border-radius: 25px; padding: 12px 40px; font-weight: 600;">
                                    <i class="fas fa-save me-2"></i>Gem indhold
                                </button>
                            </div>

                        </form>

                        <?php if ($updated == 1): ?>
                            <div class="alert alert-success mt-4" role="alert">Indhold blev gemt med succes!</div>
                        <?php endif; ?>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let contentIndex = 1;

function addContentItem() {
    const container = document.getElementById('content-container');
    const newItem = document.createElement('div');
    newItem.className = 'content-item mb-4 p-3';
    newItem.style.border = '1px solid #e9ecef';
    newItem.style.borderRadius = '10px';
    
    newItem.innerHTML = `
        <div class="row">
            <div class="col-md-6">
                <label class="form-label">Tekst</label>
                <textarea class="form-control" name="homework_text[]" rows="3" placeholder="Indtast tekst her..."></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label">Lydfil</label>
                <input type="file" class="form-control" name="homework_audio[]" accept="audio/*">
            </div>
        </div>
        <div class="text-end mt-2">
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeContentItem(this)">
                <i class="fas fa-trash"></i> Fjern
            </button>
        </div>
    `;
    
    container.appendChild(newItem);
    contentIndex++;
}

function removeContentItem(button) {
    button.closest('.content-item').remove();
}
</script>
