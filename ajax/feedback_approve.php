<?php require_once('../config.php');
if(!is_admin() && !is_student()){
    echo "Du har ikke adgang til denne side";    
    header('Location: dashboard.php');
    exit;
}

$homework_response_id = $_POST['id'];

// Get teacher bonus if provided (0 or 2)
$teacher_bonus = isset($_POST['teacher_bonus']) && $_POST['teacher_bonus'] == 1 ? 2 : 0;

$data = array(
    "passed" => 1,
    "not_passed" => 0,
);
$id = $db->where('id', $homework_response_id)->update('homework_student_response', $data);

if($id){
    // Calculate and update points
    update_submission_points($homework_response_id, $teacher_bonus);
    
    echo json_encode(array(
        'status' => 'success', 
        'message' => 'Afleveringen er godkendt' . ($teacher_bonus > 0 ? ' med lærerbonus (+2 point)' : ''), 
        'id' => $id
    ), JSON_PRETTY_PRINT);
}else{
    echo json_encode(array('status' => 'error', 'message' => 'Kunne ikke godkende afleveringen'), JSON_PRETTY_PRINT);
}

?>