<?php 
// Start output buffering to catch any unwanted output
ob_start();

require_once('../config.php');

// Set JSON header
header('Content-Type: application/json');

// Enable error logging
error_log("=== FEEDBACK UPLOAD START ===");
error_log("POST data: " . print_r($_POST, true));
error_log("FILES data: " . print_r($_FILES, true));

// Set up error handler to catch any errors
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    error_log("PHP Error [$errno]: $errstr in $errfile on line $errline");
    return true;
});

// Set up shutdown handler to catch fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        ob_clean();
        error_log("FATAL ERROR: " . print_r($error, true));
        echo json_encode([
            'status' => 'error',
            'message' => 'Server error: ' . $error['message']
        ]);
    }
});

// Check if user is logged in
if(!isset($_SESSION['userid'])){
    error_log("ERROR: User not logged in");
    ob_clean();
    echo json_encode(array('status' => 'error', 'message' => 'Du er ikke logget ind'));
    exit;
}

// Check if user is admin (teachers are also admins in this system)
if(!is_admin()){
    error_log("ERROR: User is not admin. User ID: " . $_SESSION['userid'] . ", Usertype: " . $_SESSION['usertype']);
    ob_clean();
    echo json_encode(array('status' => 'error', 'message' => 'Du har ikke adgang til denne side'));
    exit;
}

// Check if homework_response_id is provided
if(!isset($_POST['id']) || empty($_POST['id'])){
    error_log("ERROR: No homework_response_id provided");
    ob_clean();
    echo json_encode(array('status' => 'error', 'message' => 'Mangler afleverings ID'));
    exit;
}

$homework_response_id = $_POST['id'];
error_log("Processing feedback for homework_response_id: " . $homework_response_id);

$homework_response = $db->where('id', $homework_response_id)->getOne('homework_student_response');

if(!$homework_response){
    error_log("ERROR: Homework response not found for ID: " . $homework_response_id);
    ob_clean();
    echo json_encode(array('status' => 'error', 'message' => 'Aflevering ikke fundet'));
    exit;
}

$student_id = $homework_response['student_id'];
$homework_id = $homework_response['homework_id'];

error_log("Student ID: " . $student_id . ", Homework ID: " . $homework_id);
error_log("Session - User: " . $_SESSION['userid'] . ", Org: " . $_SESSION['organisation'] . ", Course: " . $_SESSION['course']);

// Check if feedback text is provided
$feedback_text = isset($_POST['text']) ? $_POST['text'] : '';
if(empty($feedback_text)){
    error_log("WARNING: No feedback text provided");
}

// Determine status from POST data
// Status: 0 = Afventer (Pending), 1 = Afvist (Rejected), 2 = Godkendt (Approved)
$status = 0; // Default to pending

if(isset($_POST['passed'])){
    $status = intval($_POST['passed']);
}

$data = array(
    "homework_response_id" => $homework_response_id,
    "teacher_id" => $_SESSION['userid'],
    "course_id" => $_SESSION['course'],
    "organisation_id" => $_SESSION['organisation'],
    "feedback_text" => $feedback_text,
    "student_id" => $student_id,
    "homework_id" => $homework_id,
    "is_read" => 0,
    "read_at" => null,
    "status" => $status
    );

error_log("Data to insert: " . print_r($data, true));



if(isset($_FILES['audioFeedback'])){
 
    $file = $_FILES['audioFeedback'];
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    $file_error = $file['error'];
    $file_ext = explode('.', $file_name);
    $file_ext = strtolower(end($file_ext));
    $allowed = array('mp3', 'wav', 'ogg', 'm4a', 'flac', 'aac', 'wma', 'alac', 'amr', 'webm', 'mp4');
    
    if(in_array($file_ext, $allowed)){
        if($file_error === 0){
            if($file_size <= 2097154155548485452){
                $file_name_new = uniqid('', true) . '.' . $file_ext;
                
                // Organisation-specific directory structure for feedback
                $file_folder = "../uploads/assignments/" . $_SESSION['organisation'] . "/" . $_SESSION['course'] . "/feedback/" . $homework_response_id . "/";
                $file_destination = $file_folder . $file_name_new;
                
                // check if file_folder exists before attempting to move file there
                if (!file_exists($file_folder)) {
                    mkdir($file_folder, 0777, true);
                }
                if(move_uploaded_file($file_tmp, $file_destination)){
                    //echo $file_destination;


                    /*
                    $data = array(
                        "homework_id"      => $homework_id,
                        "audio_file"   => $file_name_new,
                        "course_id" => $_SESSION['course'],
                        "organisation_id" => $_SESSION['organisation'],
                        "student_id" => $student_id
                        );
                
                        $id = $db->insert ('homework_student_response', $data);
                        if ($id){
                            $updated = 1;

                            //return json response that everything went fine and file was uploaded and saved to database
                            echo json_encode(array('status' => 'success', 'message' => 'Fil uploadet og gemt i databasen', 'id' => $id), JSON_PRETTY_PRINT);

                         //   header('Location: lesson.php?id=' . $id);
                       //  echo "<script>window.location.href='create_content_homework.php?id=" . $id . "';</script>";
                
                        } else {
                            $updated = 2;
                            echo 'update failed: ' . $db->getLastError();
                        }


*/
                    $data['audio_file'] = $file_name_new;
                    /*
                    $id = $db->insert('homework_feedback', $data);
                    if($id){
                        echo "File uploaded";
                    }else{
                        echo "Error in upload file";
                    }*/


                }else{
                    error_log("ERROR: Failed to move uploaded audio file");
                }
            }
        }
    }

}

// now we check if POST image is set, if it is, then we upload it
if(isset($_FILES['image'])){
    $file = $_FILES['image'];
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    $file_error = $file['error'];
    $file_ext = explode('.', $file_name);
    $file_ext = strtolower(end($file_ext));
    $allowed = array('jpg', 'jpeg', 'png', 'gif');
    
    if(in_array($file_ext, $allowed)){
        if($file_error === 0){
            if($file_size <= 2097157848574754551547847842){
                $file_name_new = uniqid('', true) . '.' . $file_ext;
                
                // Organisation-specific directory structure for feedback images
                $file_folder = "../uploads/assignments/" . $_SESSION['organisation'] . "/" . $_SESSION['course'] . "/feedback/" . $homework_response_id . "/";
                $file_destination = $file_folder . $file_name_new;
                
                // check if file_folder exists before attempting to move file there
                if (!file_exists($file_folder)) {
                    mkdir($file_folder, 0777, true);
                }
                if(move_uploaded_file($file_tmp, $file_destination)){
                    //echo $file_destination;
                    $data['picture_file'] = $file_name_new;
                }else{
                    error_log("ERROR: Failed to move uploaded image file");
                }
            }
        }
    }
}

// Check if canvas image is uploaded
if(isset($_FILES['canvas_image'])){
    $file = $_FILES['canvas_image'];
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    $file_error = $file['error'];
    $file_ext = explode('.', $file_name);
    $file_ext = strtolower(end($file_ext));
    $allowed = array('jpg', 'jpeg', 'png', 'gif');
    
    if(in_array($file_ext, $allowed)){
        if($file_error === 0){
            if($file_size <= 10485760){ // 10MB limit for canvas
                $file_name_new = 'canvas_' . uniqid('', true) . '.' . $file_ext;
                
                // Organisation-specific directory structure for feedback images
                $file_folder = "../uploads/assignments/" . $_SESSION['organisation'] . "/" . $_SESSION['course'] . "/feedback/" . $homework_response_id . "/";
                $file_destination = $file_folder . $file_name_new;
                
                // check if file_folder exists before attempting to move file there
                if (!file_exists($file_folder)) {
                    mkdir($file_folder, 0777, true);
                }
                if(move_uploaded_file($file_tmp, $file_destination)){
                    // Store canvas image separately or in same field
                    // For now, we'll use picture_file field, but you might want a separate canvas_image field
                    if(!isset($data['picture_file']) || empty($data['picture_file'])){
                        $data['picture_file'] = $file_name_new;
                    }
                    error_log("SUCCESS: Canvas image uploaded: " . $file_name_new);
                }else{
                    error_log("ERROR: Failed to move uploaded canvas image");
                }
            }
        }
    }
}


// Check if we're updating existing feedback or creating new
$feedback_id = isset($_POST['feedback_id']) ? $_POST['feedback_id'] : null;

$id = null;

if ($feedback_id) {
    // UPDATE existing feedback
    error_log("Attempting to UPDATE existing feedback ID: " . $feedback_id);
    $db->where('id', $feedback_id);
    $success = $db->update('homework_teacher_response', $data);
    
    if ($success !== false) {
        error_log("SUCCESS: Feedback updated with ID: " . $feedback_id);
        $id = $feedback_id; // Use existing ID
    } else {
        $db_error = $db->getLastError();
        error_log("ERROR: Database update failed: " . $db_error);
        ob_clean();
        echo json_encode(array('status' => 'error', 'message' => 'Database fejl: ' . $db_error));
        exit;
    }
} else {
    // INSERT new feedback
    error_log("Attempting to INSERT new feedback into database...");
    $id = $db->insert('homework_teacher_response', $data);
    
    if (!$id) {
        $db_error = $db->getLastError();
        error_log("ERROR: Database insert failed: " . $db_error);
        ob_clean();
        echo json_encode(array('status' => 'error', 'message' => 'Database fejl: ' . $db_error));
        exit;
    }
    error_log("SUCCESS: Feedback inserted with ID: " . $id);
}

if($id !== null && $id !== false){
    $teacher_bonus = 0;
    $is_update = isset($_POST['feedback_id']);
    $feedback_message = $is_update ? 'Feedback er opdateret' : 'Feedback er gemt';
    
    // Update homework_student_response based on status
    if($status == 2){
        // GODKENDT - Approved
        // Get teacher bonus if provided (0 or 2)
        $teacher_bonus = isset($_POST['teacher_bonus']) && $_POST['teacher_bonus'] == 1 ? 2 : 0;
        
        // Update homework_student_response - set passed=1, not_passed=0
        $db->where('id', $homework_response_id)->update('homework_student_response', array(
            'passed' => 1,
            'not_passed' => 0,
            'teacher_id' => $_SESSION['userid']
        ));
        
        // Save teacher bonus to homework_teacher_response
        if ($teacher_bonus > 0) {
            $db->where('id', $id)->update('homework_teacher_response', array('teacher_bonus' => 1));
        }
        
        // Calculate and update points
        update_submission_points($homework_response_id, $teacher_bonus);
        
        $feedback_message = ($is_update ? 'Feedback opdateret - ' : '') . 'Afleveringen er godkendt' . ($teacher_bonus > 0 ? ' med lærerbonus (+2 point)' : '');
        
    } else if($status == 1){
        // AFVIST - Rejected
        // Ingen point indtil ny aflevering; nulstil bonus og opdater total
        $db->where('id', $homework_response_id)->update('homework_student_response', array(
            'not_passed' => 1,
            'passed' => 0,
            'teacher_id' => $_SESSION['userid'],
            'points' => 0,
            'teacher_bonus' => 0,
            'streak_bonus' => 0,
        ));
        persist_student_points_totals((int)$student_id, (int)$homework_response['course_id']);
        
        $feedback_message = ($is_update ? 'Feedback opdateret - ' : 'Feedback gemt - ') . 'ikke godkendt';
        
    } else {
        // AFVENTER - Pending (status = 0)
        // Marker som "har modtaget feedback" men ikke godkendt/ikke-godkendt
        $db->where('id', $homework_response_id)->update('homework_student_response', array(
            'teacher_id' => $_SESSION['userid']
        ));
        
        $feedback_message = 'Feedback er gemt (afventer bedømmelse)';
    }
    
    error_log("Returning success response");
    ob_clean();
    echo json_encode(array('status' => 'success', 'message' => $feedback_message, 'id' => $id), JSON_PRETTY_PRINT);
    ob_end_flush();
    exit;

}else{
    $db_error = $db->getLastError();
    error_log("ERROR: Database insert failed: " . $db_error);
    ob_clean();
    echo json_encode(array('status' => 'error', 'message' => 'Database fejl: ' . $db_error));
    ob_end_flush();
    exit;
}


// var_dump($_POST);
?>