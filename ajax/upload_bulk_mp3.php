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
    $uploaded_count = 0;
    $matched_count = 0;
    $errors = [];
    $matched_files = [];
    $saved_to_library = [];
    
    // Get the list of missing files from POST
    $missing_files = json_decode($_POST['missing_files'] ?? '[]', true);
    
    if (empty($missing_files)) {
        echo json_encode(['status' => 'error', 'message' => 'Ingen manglende filer specificeret']);
        exit;
    }
    
    $organisation_id = $_SESSION['organisation'];
    $teacher_id = $_SESSION['userid'];
    
    // Check if it's a ZIP file upload
    if (isset($_FILES['bulk_zip']) && $_FILES['bulk_zip']['error'] === UPLOAD_ERR_OK) {
        $zip_file = $_FILES['bulk_zip'];
        
        // Validate it's a ZIP file
        $file_type = strtolower(pathinfo($zip_file['name'], PATHINFO_EXTENSION));
        if ($file_type !== 'zip') {
            echo json_encode(['status' => 'error', 'message' => 'Kun ZIP filer er tilladt']);
            exit;
        }
        
        // Extract ZIP file
        $zip = new ZipArchive;
        if ($zip->open($zip_file['tmp_name']) === TRUE) {
            // Create a mapping of expected filenames
            $expected_files = [];
            foreach ($missing_files as $file) {
                $filename = $file['mp3_filename'];
                // Support both .mp3 and .m4a extensions
                $base_name = pathinfo($filename, PATHINFO_FILENAME);
                $expected_files[$base_name] = $file;
            }
            
            // Extract and match files
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $filename = $zip->getNameIndex($i);
                
                // Skip directories and hidden files
                if (substr($filename, -1) === '/' || basename($filename)[0] === '.') {
                    continue;
                }
                
                // Get just the filename without path
                $base_filename = basename($filename);
                $file_base_name = pathinfo($base_filename, PATHINFO_FILENAME);
                $file_extension = strtolower(pathinfo($base_filename, PATHINFO_EXTENSION));
                
                // Check if this file matches any expected file
                if (isset($expected_files[$file_base_name]) && in_array($file_extension, ['mp3', 'wav', 'm4a'])) {
                    $expected_file = $expected_files[$file_base_name];
                    $target_filename = $expected_file['mp3_filename'];
                    
                    // If uploaded file has different extension, update target filename
                    if ($file_extension !== 'mp3') {
                        $target_filename = $file_base_name . '.' . $file_extension;
                    }
                    
                    // Extract file from ZIP
                    $file_content = $zip->getFromIndex($i);
                    if ($file_content !== false) {
                        // Save to mp3_library database
                        $file_size = strlen($file_content);
                        // Sniff mime type from raw bytes (extension lies often).
                        $sniffed = koran_audio_sniff($file_content);
                        if (!empty($sniffed['mime'])) {
                            $mime_type = $sniffed['mime'];
                        } else {
                            $mime_type = 'audio/mpeg';
                            if ($file_extension === 'm4a') $mime_type = 'audio/mp4';
                            elseif ($file_extension === 'wav') $mime_type = 'audio/wav';
                        }

                        koran_mp3_library_normalize_for_storage($file_content, $target_filename, $mime_type);
                        $file_size = strlen($file_content);

                        // Check if file already exists in library (after .mp3 normalization + legacy names).
                        $existing = $db->where('organisation_id', $organisation_id)
                                      ->where('filename', $target_filename)
                                      ->getOne('mp3_library');
                        if (!$existing) {
                            $bn = pathinfo($target_filename, PATHINFO_FILENAME);
                            foreach (['m4a', 'mp3', 'wav', 'mp4'] as $extAlt) {
                                $alt = $bn . '.' . $extAlt;
                                if (strcasecmp($alt, $target_filename) === 0) {
                                    continue;
                                }
                                $existing = $db->where('organisation_id', $organisation_id)
                                              ->where('filename', $alt)
                                              ->getOne('mp3_library');
                                if ($existing) {
                                    break;
                                }
                            }
                        }
                        
                        if ($existing) {
                            // Update existing file
                            $db->where('id', $existing['id']);
                            $update_result = $db->update('mp3_library', [
                                'filename' => $target_filename,
                                'file_data' => $file_content,
                                'file_size' => $file_size,
                                'mime_type' => $mime_type,
                                'uploaded_at' => $db->now(),
                                'uploaded_by' => $teacher_id
                            ]);
                            
                            if ($update_result) {
                                $mp3_library_id = $existing['id'];
                                $matched_count++;
                                $matched_files[] = [
                                    'arabic_text' => $expected_file['arabic_text'],
                                    'filename' => $target_filename
                                ];
                                $saved_to_library[] = [
                                    'id' => $mp3_library_id,
                                    'filename' => $target_filename,
                                    'action' => 'updated'
                                ];
                                error_log("Updated MP3 in library: {$target_filename} (ID: {$mp3_library_id})");
                            }
                        } else {
                            // Insert new file
                            $mp3_library_id = $db->insert('mp3_library', [
                                'organisation_id' => $organisation_id,
                                'filename' => $target_filename,
                                'file_data' => $file_content,
                                'file_size' => $file_size,
                                'mime_type' => $mime_type,
                                'uploaded_by' => $teacher_id
                            ]);
                            
                            if ($mp3_library_id) {
                                $matched_count++;
                                $matched_files[] = [
                                    'arabic_text' => $expected_file['arabic_text'],
                                    'filename' => $target_filename
                                ];
                                $saved_to_library[] = [
                                    'id' => $mp3_library_id,
                                    'filename' => $target_filename,
                                    'action' => 'inserted'
                                ];
                                error_log("Saved MP3 to library: {$target_filename} (ID: {$mp3_library_id})");
                            } else {
                                $errors[] = "Kunne ikke gemme i database: {$target_filename}";
                            }
                        }
                    } else {
                        $errors[] = "Kunne ikke udpakke fil: {$base_filename}";
                    }
                }
            }
            
            $zip->close();
            
            // Clean up temp ZIP file
            unlink($zip_file['tmp_name']);
            
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Kunne ikke åbne ZIP fil']);
            exit;
        }
        
    } 
    // Check if it's multiple file upload
    elseif (isset($_FILES['bulk_files'])) {
        $files = $_FILES['bulk_files'];
        
        // Create a mapping of expected filenames
        $expected_files = [];
        foreach ($missing_files as $file) {
            $filename = $file['mp3_filename'];
            $base_name = pathinfo($filename, PATHINFO_FILENAME);
            $expected_files[$base_name] = $file;
        }
        
        // Handle multiple files
        $file_count = is_array($files['name']) ? count($files['name']) : 1;
        
        for ($i = 0; $i < $file_count; $i++) {
            $file_name = is_array($files['name']) ? $files['name'][$i] : $files['name'];
            $file_tmp = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
            $file_error = is_array($files['error']) ? $files['error'][$i] : $files['error'];
            
            if ($file_error !== UPLOAD_ERR_OK) {
                $errors[] = "Fejl ved upload af {$file_name}";
                continue;
            }
            
            // Get file info
            $file_base_name = pathinfo($file_name, PATHINFO_FILENAME);
            $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            // Check if valid audio file
            if (!in_array($file_extension, ['mp3', 'wav', 'm4a'])) {
                $errors[] = "Forkert filtype: {$file_name}. Kun MP3, WAV og M4A er tilladt.";
                continue;
            }
            
            // Check if this file matches any expected file
            if (isset($expected_files[$file_base_name])) {
                $expected_file = $expected_files[$file_base_name];
                $target_filename = $expected_file['mp3_filename'];
                
                // If uploaded file has different extension, update target filename
                if ($file_extension !== 'mp3') {
                    $target_filename = $file_base_name . '.' . $file_extension;
                }
                
                // Read file content
                $file_content = file_get_contents($file_tmp);
                if ($file_content !== false) {
                    $file_size = strlen($file_content);
                    // Sniff mime type from raw bytes (extension lies often).
                    $sniffed = koran_audio_sniff($file_content);
                    if (!empty($sniffed['mime'])) {
                        $mime_type = $sniffed['mime'];
                    } else {
                        $mime_type = 'audio/mpeg';
                        if ($file_extension === 'm4a') $mime_type = 'audio/mp4';
                        elseif ($file_extension === 'wav') $mime_type = 'audio/wav';
                    }

                    koran_mp3_library_normalize_for_storage($file_content, $target_filename, $mime_type);
                    $file_size = strlen($file_content);

                    // Check if file already exists in library (after .mp3 normalization + legacy names).
                    $existing = $db->where('organisation_id', $organisation_id)
                                  ->where('filename', $target_filename)
                                  ->getOne('mp3_library');
                    if (!$existing) {
                        $bn = pathinfo($target_filename, PATHINFO_FILENAME);
                        foreach (['m4a', 'mp3', 'wav', 'mp4'] as $extAlt) {
                            $alt = $bn . '.' . $extAlt;
                            if (strcasecmp($alt, $target_filename) === 0) {
                                continue;
                            }
                            $existing = $db->where('organisation_id', $organisation_id)
                                          ->where('filename', $alt)
                                          ->getOne('mp3_library');
                            if ($existing) {
                                break;
                            }
                        }
                    }
                    
                    if ($existing) {
                        // Update existing file
                        $db->where('id', $existing['id']);
                        $update_result = $db->update('mp3_library', [
                            'filename' => $target_filename,
                            'file_data' => $file_content,
                            'file_size' => $file_size,
                            'mime_type' => $mime_type,
                            'uploaded_at' => $db->now(),
                            'uploaded_by' => $teacher_id
                        ]);
                        
                        if ($update_result) {
                            $mp3_library_id = $existing['id'];
                            $matched_count++;
                            $matched_files[] = [
                                'arabic_text' => $expected_file['arabic_text'],
                                'filename' => $target_filename
                            ];
                            $saved_to_library[] = [
                                'id' => $mp3_library_id,
                                'filename' => $target_filename,
                                'action' => 'updated'
                            ];
                            error_log("Updated MP3 in library: {$target_filename} (ID: {$mp3_library_id})");
                        }
                    } else {
                        // Insert new file
                        $mp3_library_id = $db->insert('mp3_library', [
                            'organisation_id' => $organisation_id,
                            'filename' => $target_filename,
                            'file_data' => $file_content,
                            'file_size' => $file_size,
                            'mime_type' => $mime_type,
                            'uploaded_by' => $teacher_id
                        ]);
                        
                        if ($mp3_library_id) {
                            $matched_count++;
                            $matched_files[] = [
                                'arabic_text' => $expected_file['arabic_text'],
                                'filename' => $target_filename
                            ];
                            $saved_to_library[] = [
                                'id' => $mp3_library_id,
                                'filename' => $target_filename,
                                'action' => 'inserted'
                            ];
                            error_log("Saved MP3 to library: {$target_filename} (ID: {$mp3_library_id})");
                        } else {
                            $errors[] = "Kunne ikke gemme i database: {$target_filename}";
                        }
                    }
                } else {
                    $errors[] = "Kunne ikke læse fil: {$file_name}";
                }
            } else {
                $errors[] = "Fil matcher ikke nogen manglende fil: {$file_name}";
            }
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Ingen filer uploaded']);
        exit;
    }
    
    if ($matched_count > 0) {
        echo json_encode([
            'status' => 'success',
            'matched_count' => $matched_count,
            'total_missing' => count($missing_files),
            'message' => "Success! {$matched_count} af " . count($missing_files) . " MP3 filer blev gemt i mp3_library",
            'matched_files' => $matched_files,
            'saved_to_library' => $saved_to_library,
            'errors' => $errors
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Ingen filer blev matchet med de manglende filer',
            'errors' => $errors
        ]);
    }
    
} catch (Exception $e) {
    error_log("Error in upload_bulk_mp3.php: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Der skete en fejl: ' . $e->getMessage()]);
}
?>

