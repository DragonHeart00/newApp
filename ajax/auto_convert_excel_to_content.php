<?php
/**
 * Auto-convert Excel file to homework_content if homework is empty
 * This is a fallback for homeworks that have Excel files but no content
 */
require_once('../config.php');

header('Content-Type: application/json');

try {
    $homework_id = $_POST['homework_id'] ?? $_GET['homework_id'] ?? null;
    
    if (!$homework_id) {
        echo json_encode(['status' => 'error', 'message' => 'Manglende homework ID']);
        exit;
    }
    
    // Check if homework exists
    $homework = $db->where('id', $homework_id)->getOne('homework');
    if (!$homework) {
        echo json_encode(['status' => 'error', 'message' => 'Lektie findes ikke']);
        exit;
    }
    
    // Check if homework_content already has data
    $existing_content = $db->where('homework_id', $homework_id)->get('homework_content');
    if (count($existing_content) > 0) {
        echo json_encode([
            'status' => 'info',
            'message' => 'Lektien har allerede indhold',
            'content_count' => count($existing_content)
        ]);
        exit;
    }
    
    // Check if there's an Excel file for this homework
    $excel_file = $db->where('homework_id', $homework_id)->orderBy('id', 'DESC')->getOne('excel_files');
    if (!$excel_file) {
        echo json_encode(['status' => 'error', 'message' => 'Ingen Excel fil fundet for denne lektie']);
        exit;
    }
    
    // Parse the Excel file
    require_once '../includes/SimpleXLSX.php';
    
    $file_content = $excel_file['file_data'];
    $temp_file = tempnam(sys_get_temp_dir(), 'excel_');
    file_put_contents($temp_file, $file_content);
    
    if ($xlsx = SimpleXLSX::parse($temp_file)) {
        $rows = $xlsx->rows();
        
        // Skip header row
        array_shift($rows);
        
        $saved_count = 0;
        $errors = [];
        
        foreach($rows as $index => $row) {
            $mp3_filename = $row[0] ?? ''; // Column A (C1)
            $arabic_text = $row[1] ?? '';   // Column B (C2)
            
            if (empty($mp3_filename) || empty($arabic_text)) {
                continue;
            }
            
            // Check if MP3 file exists in temp directory
            $temp_dir = '../uploads/lektie/' . $homework['organisation_id'] . '/' . $homework['course_id'] . '/temp/';
            $mp3_path = $temp_dir . $mp3_filename;
            $m4a_path = $temp_dir . str_replace('.mp3', '.m4a', $mp3_filename);
            
            $source_file = null;
            if (file_exists($mp3_path)) {
                $source_file = $mp3_path;
            } elseif (file_exists($m4a_path)) {
                $source_file = $m4a_path;
                $mp3_filename = str_replace('.mp3', '.m4a', $mp3_filename);
            } else {
                $errors[] = "MP3 fil mangler: {$mp3_filename}";
                continue;
            }
            
            // Insert into homework_content
            $content_data = [
                'homework_id' => $homework_id,
                'content_order' => $index,
                'text' => $arabic_text,
                'audio_file' => $mp3_filename,
                'multiple' => 0,
                'type' => 0
            ];
            
            $content_id = $db->insert('homework_content', $content_data);
            
            if ($content_id) {
                // Create content-specific directory and copy file
                $target_dir = '../uploads/lektie/' . $homework['organisation_id'] . '/' . $homework['course_id'] . '/' . $content_id . '/';
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0755, true);
                }
                $target_file = $target_dir . $mp3_filename;
                
                if (copy($source_file, $target_file)) {
                    $saved_count++;
                    error_log("Auto-converted Excel to content: {$arabic_text} -> {$mp3_filename} (ID: {$content_id})");
                } else {
                    $errors[] = "Kunne ikke kopiere fil: {$mp3_filename}";
                }
            }
        }
        
        unlink($temp_file);
        
        if ($saved_count > 0) {
            echo json_encode([
                'status' => 'success',
                'message' => "Automatisk konverteret {$saved_count} ord fra Excel til lektieindhold",
                'saved_count' => $saved_count,
                'errors' => $errors
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Ingen ord blev konverteret',
                'errors' => $errors
            ]);
        }
        
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Kunne ikke parse Excel fil: ' . SimpleXLSX::parseError()]);
    }
    
} catch (Exception $e) {
    error_log("Error in auto_convert_excel_to_content.php: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Der skete en fejl: ' . $e->getMessage()]);
}
?>
