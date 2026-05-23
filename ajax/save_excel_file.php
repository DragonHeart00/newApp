<?php
require_once('../config.php');

header('Content-Type: application/json');

// Check admin access
if(!is_admin()){
    echo json_encode(['status' => 'error', 'message' => 'Du har ikke adgang til denne side']);
    exit;
}

try {
    $action = $_POST['action'] ?? 'upload';
    $description = $_POST['description'] ?? '';
    $originalFilename = $_POST['original_filename'] ?? '';
    
    // Handle file upload
    if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] === UPLOAD_ERR_OK) {
        $uploaded_filename = $_FILES['excel_file']['name'];
        $file_extension = pathinfo($uploaded_filename, PATHINFO_EXTENSION);
        $base_filename = pathinfo($uploaded_filename, PATHINFO_FILENAME);
        
        // Check if filename already exists for this organisation
        $db->where('filename', $uploaded_filename);
        $db->where('organisation_id', $_SESSION['organisation']);
        $existing = $db->getOne('excel_files');
        
        if ($existing) {
            // Check if user wants to overwrite
            if (!isset($_POST['overwrite']) || $_POST['overwrite'] !== 'yes') {
                echo json_encode([
                    'status' => 'duplicate',
                    'message' => 'En fil med navnet "' . $uploaded_filename . '" eksisterer allerede.',
                    'filename' => $uploaded_filename,
                    'existing_id' => $existing['id']
                ]);
                exit;
            }
            // User confirmed overwrite - we'll delete old file below
        }
        
        // If we got here and existing file found, user wants to overwrite
        if ($existing) {
            // Delete from database
            $db->where('id', $existing['id']);
            $db->delete('excel_files');
        }
        
        $final_filename = $uploaded_filename;
        
        // Read file content and save to database
        $file_content = file_get_contents($_FILES['excel_file']['tmp_name']);
        $file_type = $_FILES['excel_file']['type'];
        
        if ($file_content !== false) {
            // Save to database with organisation_id
            $data = [
                'organisation_id' => $_SESSION['organisation'],  // Organisation isolation
                'filename' => $final_filename,
                'description' => $description,
                'file_data' => $file_content,
                'file_type' => $file_type,
                'uploaded_by' => $_SESSION['user_id'],
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            // Insert new file entry
            $file_id = $db->insert('excel_files', $data);
            
            if ($file_id) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Fil gemt med succes',
                    'file_id' => $file_id
                ]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Fejl ved gemning i database']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Fejl ved læsning af fil']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Ingen fil uploadet']);
    }
    
} catch (Exception $e) {
    error_log("Error in save_excel_file.php: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Der skete en fejl: ' . $e->getMessage()]);
}
?>
