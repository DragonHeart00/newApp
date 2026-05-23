<?php
require_once('../config.php');

// Check if user is logged in
if(!isset($_SESSION['userid'])){
    echo json_encode(array('status' => 'error', 'message' => 'Du er ikke logget ind'));
    exit;
}

// Check if user is admin
if(!is_admin()){
    echo json_encode(array('status' => 'error', 'message' => 'Du har ikke adgang til denne side'));
    exit;
}

// Check if response_id is provided
if(!isset($_GET['response_id']) || empty($_GET['response_id'])){
    echo json_encode(array('status' => 'error', 'message' => 'Mangler response ID'));
    exit;
}

$response_id = $_GET['response_id'];

// Get existing feedback for this response
$db->where('homework_response_id', $response_id);
$db->orderBy('created_at', 'DESC');
$feedback = $db->getOne('homework_teacher_response');

if($feedback){
    echo json_encode(array(
        'status' => 'success',
        'feedback' => $feedback,
        'has_feedback' => true
    ));
} else {
    echo json_encode(array(
        'status' => 'success',
        'feedback' => null,
        'has_feedback' => false
    ));
}
?>
