<?php
require_once('../config.php');
require_once(__DIR__ . '/../includes/audio_format.php');
require_once(__DIR__ . '/../includes/ffmpeg_audio.php');

header('Content-Type: application/json');

// Check admin access
if(!is_admin()){
    echo json_encode(['status' => 'error', 'message' => 'Du har ikke adgang til denne side']);
    exit;
}

try {
    $upload_count = $_POST['upload_count'] ?? 0;
    $uploaded_count = 0;
    $errors = [];
    
    for ($i = 0; $i < $upload_count; $i++) {
        $mp3_key = "mp3_{$i}";
        $arabic_key = "arabic_{$i}";
        $filename_key = "filename_{$i}";
        
        if (!isset($_FILES[$mp3_key]) || !isset($_POST[$arabic_key]) || !isset($_POST[$filename_key])) {
            continue;
        }
        
        $file = $_FILES[$mp3_key];
        $arabic_text = $_POST[$arabic_key];
        $target_filename = $_POST[$filename_key];
        
        // Validate file
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Fejl ved upload af {$arabic_text}: " . $file['error'];
            continue;
        }
        
        // Check file type
        $file_type = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($file_type, ['mp3', 'wav', 'm4a'])) {
            $errors[] = "Forkert filtype for {$arabic_text}. Kun MP3, WAV og M4A er tilladt.";
            continue;
        }
        
        // Read file content directly from uploaded file
        $file_content = file_get_contents($file['tmp_name']);
        // Sniff mime type from raw bytes; extension-based heuristic only as fallback.
        $sniffed = koran_audio_sniff($file_content);
        if (!empty($sniffed['mime'])) {
            $mime_type = $sniffed['mime'];
        } else {
            $mime_type = 'audio/mpeg';
            if ($file_type === 'm4a') $mime_type = 'audio/mp4';
            elseif ($file_type === 'wav') $mime_type = 'audio/wav';
        }

        koran_mp3_library_normalize_for_storage($file_content, $target_filename, $mime_type);
        $file_size = strlen($file_content);

        // Check if file already exists in mp3_library (after .mp3 normalization + legacy names).
        $db->where('organisation_id', $_SESSION['organisation']);
        $db->where('filename', $target_filename);
        $existing_mp3 = $db->getOne('mp3_library', 'id');

        if (!$existing_mp3) {
            $bn = pathinfo($target_filename, PATHINFO_FILENAME);
            foreach (['m4a', 'mp3', 'wav', 'mp4'] as $extAlt) {
                $alt = $bn . '.' . $extAlt;
                if (strcasecmp($alt, $target_filename) === 0) {
                    continue;
                }
                $db->where('organisation_id', $_SESSION['organisation']);
                $db->where('filename', $alt);
                $existing_mp3 = $db->getOne('mp3_library', 'id');
                if ($existing_mp3) {
                    break;
                }
            }
        }
        
        if (!$existing_mp3) {
            // Insert into mp3_library
            $library_data = [
                'organisation_id' => $_SESSION['organisation'],
                'filename' => $target_filename,
                'file_data' => $file_content,
                'file_size' => $file_size,
                'mime_type' => $mime_type,
                'uploaded_by' => $_SESSION['userid']
            ];
            
            $library_id = $db->insert('mp3_library', $library_data);
            
            if ($library_id) {
                $uploaded_count++;
                error_log("Successfully uploaded MP3 to library: {$arabic_text} -> {$target_filename} (ID: {$library_id}) for organisation {$_SESSION['organisation']}");
            } else {
                $errors[] = "Kunne ikke gemme {$arabic_text} i databasen: " . $db->getLastError();
                error_log("Failed to insert into mp3_library: " . $db->getLastError());
            }
        } else {
            // Update existing file
            $db->where('id', $existing_mp3['id']);
            $update_result = $db->update('mp3_library', [
                'filename' => $target_filename,
                'file_data' => $file_content,
                'file_size' => $file_size,
                'mime_type' => $mime_type,
                'uploaded_at' => $db->now(),
                'uploaded_by' => $_SESSION['userid']
            ]);
            
            if ($update_result) {
                $uploaded_count++;
                error_log("Updated existing MP3 in library: {$target_filename} for organisation {$_SESSION['organisation']}");
            } else {
                $errors[] = "Kunne ikke opdatere {$arabic_text} i databasen";
            }
        }
    }
    
    if ($uploaded_count > 0) {
        echo json_encode([
            'status' => 'success',
            'uploaded_count' => $uploaded_count,
            'total_attempted' => $upload_count,
            'message' => "Success! {$uploaded_count} MP3 filer uploaded til din organisations mappe",
            'errors' => $errors
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Ingen filer blev uploaded',
            'errors' => $errors
        ]);
    }
    
} catch (Exception $e) {
    error_log("Error in upload_missing_mp3.php: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Der skete en fejl: ' . $e->getMessage()]);
}
?>
