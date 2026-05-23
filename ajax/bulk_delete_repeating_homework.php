<?php
/**
 * Bulk Delete Repeating Homework
 * Sletter alle lektier i en gentagende gruppe
 */
require_once('../config.php');


header('Content-Type: application/json');

// Check admin access
if(!is_admin()){
    echo json_encode(['status' => 'error', 'message' => 'Du har ikke adgang til denne funktion']);
    exit;
}

// Get repeating_group_id
$repeating_group_id = $_POST['repeating_group_id'] ?? '';

if (empty($repeating_group_id)) {
    echo json_encode(['status' => 'error', 'message' => 'Mangler gruppe ID']);
    exit;
}

try {
    // Hent alle homework i gruppen
    $db->where('repeating_group_id', $repeating_group_id);
    $db->where('organisation_id', $_SESSION['organisation']);
    $homeworks = $db->get('homework');
    
    if (empty($homeworks)) {
        echo json_encode(['status' => 'error', 'message' => 'Ingen lektier fundet i denne gruppe']);
        exit;
    }
    
    $deleted_count = 0;
    $homework_ids = [];
    
    foreach ($homeworks as $homework) {
        $homework_ids[] = $homework['id'];
    }
    
    // Slet alle homework_content først (foreign key constraint)
    if (!empty($homework_ids)) {
        $db->where('homework_id', $homework_ids, 'IN');
        $db->delete('homework_content');
        
        // Slet homework_student_response
        $db->where('homework_id', $homework_ids, 'IN');
        $db->delete('homework_student_response');
        
        // Slet homework_teacher_response (via homework_response_id)
        // First get all response IDs
        $db->where('homework_id', $homework_ids, 'IN');
        $responses = $db->get('homework_student_response', null, 'id');
        $response_ids = array_column($responses, 'id');
        
        if (!empty($response_ids)) {
            $db->where('homework_response_id', $response_ids, 'IN');
            $db->delete('homework_teacher_response');
        }
    }
    
    // Slet alle homework i gruppen
    $db->where('repeating_group_id', $repeating_group_id);
    $db->where('organisation_id', $_SESSION['organisation']);
    $result = $db->delete('homework');
    
    if ($result) {
        $deleted_count = count($homeworks);
        
        echo json_encode([
            'status' => 'success',
            'message' => "✅ Slettet {$deleted_count} gentagende lektier",
            'deleted_count' => $deleted_count,
            'homework_ids' => $homework_ids
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Fejl ved sletning: ' . $db->getLastError()
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Der opstod en fejl: ' . $e->getMessage()
    ]);
}
?>
