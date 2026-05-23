<?php
require_once('../config.php');

if (!is_admin()) {
    echo json_encode(array('status' => 'error', 'message' => 'Du har ikke adgang til denne side'));
    exit;
}

$feedback_id = $_POST['id'];
$db->where('id', $feedback_id);
if ($db->delete('homework_teacher_response')) {
    echo json_encode(array('status' => 'success', 'message' => 'Feedback slettet'));
} else {
    echo json_encode(array('status' => 'error', 'message' => 'Fejl ved sletning af feedback'));
}
?>
