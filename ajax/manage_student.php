<?php
require_once('../config.php');

// Check admin access
if(!is_admin()){
    echo json_encode(['success' => false, 'message' => 'Du har ikke adgang til denne side']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'delete') {
    // Delete student
    $student_id = $_POST['id'];
    
    if ($db->where('id', $student_id)->delete('students')) {
        echo json_encode(['success' => true, 'message' => 'Elev slettet']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Fejl ved sletning: ' . $db->getLastError()]);
    }
} else {
    // Add or update student
    $student_id = $_POST['id'] ?? '';
    
    $data = array(
        'first_name' => $_POST['first_name'],
        'last_name' => $_POST['last_name'],
        'email' => $_POST['email'],
        'phone_number' => $_POST['phone_number'],
        'status' => $_POST['status'],
        'course' => $_SESSION['course'],
        'organisation' => $_SESSION['organisation']
    );
    
    if (empty($student_id)) {
        // Add new student
        $data['password'] = hash('sha512', 'password123'); // Default password
        $data['created_at'] = date('Y-m-d H:i:s');
        
        if ($db->insert('students', $data)) {
            echo json_encode(['success' => true, 'message' => 'Elev tilføjet']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Fejl ved tilføjelse: ' . $db->getLastError()]);
        }
    } else {
        // Update existing student - check if course changed
        $current_student = $db->where('id', $student_id)->getOne('students');
        $old_course_id = $current_student['course'] ?? 0;
        $new_course_id = $_SESSION['course'];
        
        if ($db->where('id', $student_id)->update('students', $data)) {
            // If course changed, reset points for the new course
            if ($old_course_id != $new_course_id && $new_course_id > 0) {
                reset_student_points_for_new_course($student_id, $new_course_id);
                echo json_encode(['success' => true, 'message' => 'Elev opdateret. Points nulstillet for nyt hold.']);
            } else {
                echo json_encode(['success' => true, 'message' => 'Elev opdateret']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Fejl ved opdatering: ' . $db->getLastError()]);
        }
    }
}
?>
