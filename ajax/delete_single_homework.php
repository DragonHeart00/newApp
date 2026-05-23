<?php
require_once('../config.php');
require_once dirname(__DIR__) . '/includes/homework_content_type.php';

header('Content-Type: application/json');

if(!is_admin()){
    echo json_encode(['status' => 'error', 'message' => 'Ingen adgang']);
    exit;
}

$homework_id = $_POST['id'] ?? 0;

if (empty($homework_id)) {
    echo json_encode(['status' => 'error', 'message' => 'Mangler lektie ID']);
    exit;
}

try {
    $homework_id = (int)$homework_id;

    $db->where('id', $homework_id);
    $db->where('organisation_id', $_SESSION['organisation']);
    $hw = $db->getOne('homework');
    if (!$hw) {
        echo json_encode(['status' => 'error', 'message' => 'Lektie ikke fundet']);
        exit;
    }

    if (homework_lesson_has_submissions($homework_id)) {
        $n = homework_count_student_responses($homework_id);
        echo json_encode([
            'status' => 'error',
            'message' => 'Kan ikke slette denne lektion — mindst én elev har allerede afleveret (' . $n . ').',
            'code' => 'has_submissions',
        ]);
        exit;
    }
    
    // Delete homework_content
    $db->where('homework_id', $homework_id);
    $db->delete('homework_content');
    
    // Delete homework_student_response and related teacher responses
    $db->where('homework_id', $homework_id);
    $responses = $db->get('homework_student_response', null, 'id');
    $response_ids = array_column($responses, 'id');
    
    if (!empty($response_ids)) {
        $db->where('homework_response_id', $response_ids, 'IN');
        $db->delete('homework_teacher_response');
    }
    
    $db->where('homework_id', $homework_id);
    $db->delete('homework_student_response');
    
    // Delete the homework itself
    $db->where('id', $homework_id);
    $db->where('organisation_id', $_SESSION['organisation']);
    $result = $db->delete('homework');
    
    if ($result) {
        echo json_encode(['status' => 'success', 'message' => 'Lektion slettet']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Kunne ikke slette: ' . $db->getLastError()]);
    }
    
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
