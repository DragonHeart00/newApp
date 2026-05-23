<?php
/**
 * Bulk Edit Repeating Homework
 * Redigerer alle lektier i en gentagende gruppe på én gang
 */
require_once('../config.php');

header('Content-Type: application/json');

// Check admin access
if(!is_admin()){
    echo json_encode(['status' => 'error', 'message' => 'Du har ikke adgang til denne funktion']);
    exit;
}

// Get input data
$repeating_group_id = $_POST['repeating_group_id'] ?? '';
$edit_type = $_POST['edit_type'] ?? 'metadata'; // 'metadata', 'dates', 'both'

if (empty($repeating_group_id)) {
    echo json_encode(['status' => 'error', 'message' => 'Mangler gruppe ID']);
    exit;
}

try {
    // Hent alle homework i gruppen
    $db->where('repeating_group_id', $repeating_group_id);
    $db->where('organisation_id', $_SESSION['organisation']);
    $db->orderBy('start_date', 'ASC');
    $homeworks = $db->get('homework');
    
    if (empty($homeworks)) {
        echo json_encode(['status' => 'error', 'message' => 'Ingen lektier fundet i denne gruppe']);
        exit;
    }
    
    $updated_count = 0;
    $errors = [];
    
    // Prepare update data based on edit type
    $update_data = [];
    
    if ($edit_type === 'metadata' || $edit_type === 'both') {
        // Metadata changes (gælder for alle i gruppen)
        if (isset($_POST['homework_name_prefix'])) {
            // Opdaterer kun basis-navn; bevarer interval-suffix (fx "fra side 1 til 2") eller "Lektion X"
            $prefix = $_POST['homework_name_prefix'];
        }
        
        if (isset($_POST['description'])) {
            $update_data['short_desc'] = $_POST['description'];
        }
        
        if (isset($_POST['rtl'])) {
            $update_data['rtl'] = (int)$_POST['rtl'];
        }
        
        if (isset($_POST['tajweed'])) {
            $update_data['tajweed'] = (int)$_POST['tajweed'];
        }
        
        if (isset($_POST['recitation_id'])) {
            $update_data['recitation_id'] = (int)$_POST['recitation_id'];
        }
        
        if (isset($_POST['flex_width'])) {
            $update_data['flex_width'] = $_POST['flex_width'];
        }
    }
    
    // Process dates if provided
    $new_start_dates = [];
    $new_deadlines = [];
    
    if ($edit_type === 'dates' || $edit_type === 'both') {
        // Option 1: Shift all dates by X days
        if (isset($_POST['shift_days']) && $_POST['shift_days'] != 0) {
            $shift_days = (int)$_POST['shift_days'];
            
            foreach ($homeworks as $homework) {
                $old_start = new DateTime($homework['start_date']);
                $old_deadline = new DateTime($homework['deadline']);
                
                $old_start->modify("{$shift_days} days");
                $old_deadline->modify("{$shift_days} days");
                
                $new_start_dates[$homework['id']] = $old_start->format('Y-m-d H:i:s');
                $new_deadlines[$homework['id']] = $old_deadline->format('Y-m-d H:i:s');
            }
        }
        // Option 2: Manual dates per homework (with explicit homework_ids mapping)
        elseif (isset($_POST['start_dates']) && isset($_POST['deadlines'])) {
            $start_dates_input = $_POST['start_dates'];
            $deadlines_input = $_POST['deadlines'];
            $homework_ids_input = $_POST['homework_ids'] ?? [];
            
            if (!empty($homework_ids_input)) {
                // Use explicit homework_ids mapping from the table
                foreach ($homework_ids_input as $index => $hw_id) {
                    $hw_id = (int)$hw_id;
                    if (isset($start_dates_input[$index]) && !empty($start_dates_input[$index])) {
                        $new_start_dates[$hw_id] = $start_dates_input[$index] . ' 00:00:00';
                    }
                    if (isset($deadlines_input[$index]) && !empty($deadlines_input[$index])) {
                        $new_deadlines[$hw_id] = $deadlines_input[$index] . ' 23:59:59';
                    }
                }
            } else {
                // Fallback: use sorted order
                foreach ($homeworks as $index => $homework) {
                    if (isset($start_dates_input[$index])) {
                        $new_start_dates[$homework['id']] = $start_dates_input[$index] . ' 00:00:00';
                    }
                    if (isset($deadlines_input[$index])) {
                        $new_deadlines[$homework['id']] = $deadlines_input[$index] . ' 23:59:59';
                    }
                }
            }
        }
    }
    
    // Process content_from/content_to if provided
    $content_from_input = $_POST['content_from'] ?? [];
    $content_to_input = $_POST['content_to'] ?? [];
    $homework_ids_input = $_POST['homework_ids'] ?? [];
    
    // Apply updates to each homework
    foreach ($homeworks as $index => $homework) {
        $homework_id = $homework['id'];
        $individual_update = $update_data;
        
        // Update name prefix if provided
        if (isset($prefix)) {
            $parsed = homework_repeating_parse_lesson_name($homework['homework_name']);
            $suffix = $parsed['suffix'];
            if ($suffix === '') {
                $suffix = 'Lektion ' . ($index + 1);
            }
            $individual_update['homework_name'] = homework_repeating_compose_lesson_name($prefix, $suffix);
        }
        
        // Add date updates if available
        if (isset($new_start_dates[$homework_id])) {
            $individual_update['start_date'] = $new_start_dates[$homework_id];
        }
        if (isset($new_deadlines[$homework_id])) {
            $individual_update['deadline'] = $new_deadlines[$homework_id];
        }
        
        // Perform update
        if (!empty($individual_update)) {
            $db->where('id', $homework_id);
            $db->where('organisation_id', $_SESSION['organisation']);
            
            if ($db->update('homework', $individual_update)) {
                $updated_count++;
            } else {
                $errors[] = "Fejl ved opdatering af homework ID {$homework_id}: " . $db->getLastError();
            }
        }
        
        // Update content if from/to changed
        if (!empty($homework_ids_input)) {
            $hw_index = array_search($homework_id, array_map('intval', $homework_ids_input));
            if ($hw_index !== false && isset($content_from_input[$hw_index]) && isset($content_to_input[$hw_index])) {
                $from = trim($content_from_input[$hw_index]);
                $to = trim($content_to_input[$hw_index]);
                
                if (!empty($from) && !empty($to) && $from !== '-' && $to !== '-') {
                    $is_page = (stripos($from, 'PAGE:') !== false || is_numeric($from));
                    
                    // Delete old content
                    $db->where('homework_id', $homework_id);
                    $db->delete('homework_content');
                    
                    if ($is_page || (!strpos($from, ':') && is_numeric($from))) {
                        $page_from = (int)str_replace('PAGE:', '', $from);
                        $page_to = (int)str_replace('PAGE:', '', $to);
                        for ($p = $page_from; $p <= $page_to; $p++) {
                            $db->insert('homework_content', [
                                'homework_id' => $homework_id,
                                'text' => 'PAGE:' . $p
                            ]);
                        }
                    } else {
                        // Ayah-based: from = "2:5", to = "2:14"
                        $from_parts = explode(':', $from);
                        $to_parts = explode(':', $to);
                        if (count($from_parts) === 2 && count($to_parts) === 2) {
                            $surah_from = (int)$from_parts[0];
                            $ayah_from = (int)$from_parts[1];
                            $surah_to = (int)$to_parts[0];
                            $ayah_to = (int)$to_parts[1];
                            
                            if ($surah_from === $surah_to) {
                                for ($a = $ayah_from; $a <= $ayah_to; $a++) {
                                    $db->insert('homework_content', [
                                        'homework_id' => $homework_id,
                                        'text' => $surah_from . ':' . $a
                                    ]);
                                }
                            }
                        }
                    }
                }
            }
        }
    }
    
    if ($updated_count > 0) {
        echo json_encode([
            'status' => 'success',
            'message' => "✅ Opdateret {$updated_count} gentagende lektier",
            'updated_count' => $updated_count,
            'errors' => $errors
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Ingen lektier blev opdateret',
            'errors' => $errors
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Der opstod en fejl: ' . $e->getMessage()
    ]);
}
?>
