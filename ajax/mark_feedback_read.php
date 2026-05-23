<?php
require_once('../config.php');

// Check if user is logged in
if (!isset($_SESSION['userid'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Check if user is a student
if (is_admin()) {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$student_id = $_SESSION['userid'];

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['student_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

try {
    // Mark all feedback as read for this student
    $data = array(
        'is_read' => 1,
        'read_at' => date('Y-m-d H:i:s')
    );
    
    $result = $db->where('student_id', $student_id)
                 ->where('is_read', 0)
                 ->update('homework_teacher_response', $data);
    
    echo json_encode(['success' => true, 'message' => 'Feedback marked as read']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
