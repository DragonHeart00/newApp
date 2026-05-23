<?php require_once('../config.php');
//if(!is_admin() || !is_student()){
//    echo "Du har ikke adgang til denne side";    
//    header('Location: dashboard.php');
//    exit;
//}
/*if(isset($_POST['value'])){
    $_SESSION['course'] = $_POST['value'];
    echo "Session sat";
}*/

// we are receiving a file from AJAX request and we need to save it to the server
//             // Use Fetch API to upload the file
            //fetch('upload_audio.php', {
            //    method: 'POST',
            //    body: formData,
           // })
//var_dump($_POST);
//var_dump($_FILES);
$debugarray = array();
if(isset($_FILES['audioFile'])){
    // Verify session variables
    if (!isset($_SESSION['userid']) || !isset($_SESSION['course']) || !isset($_SESSION['organisation'])) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Session er udløbet. Venligst log ind igen.'
        ]);
        exit;
    }

 $debugarray['audioFile'] = 'true';
    $file = $_FILES['audioFile'];
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    $file_error = $file['error'];
    $file_ext = explode('.', $file_name);
    $file_ext = strtolower(end($file_ext));
    $allowed = array('mp3', 'wav', 'ogg', 'm4a', 'flac', 'aac', 'wma', 'alac', 'amr', 'webm', 'mp4');
    
    if(in_array($file_ext, $allowed)){
        $debugarray['file_ext'] = 'true';
        if($file_error === 0){
            $debugarray['file_error'] = 'true';
            if($file_size <= 2084845497152){
                $debugarray['file_size'] = 'true';
                $file_name_new = $_SESSION['userid'] . '_' . uniqid('', true) . '.' . $file_ext;
                
                // Organisation-specific directory structure
                $file_folder = "../uploads/assignments/" . $_SESSION['organisation'] . "/" . $_SESSION['course'] . "/";
                $file_destination = $file_folder . $file_name_new;
                
                // check if file_folder exists before attempting to move file there
                if (!file_exists($file_folder)) {
                    mkdir($file_folder, 0777, true);
                }
                if(move_uploaded_file($file_tmp, $file_destination)){
                    
                    
                    /* // Re-encode the file using FFmpeg
                    $reencoded_file_name = uniqid('', true) . '.' . $file_ext;
                    $reencoded_file_destination = $file_folder . $reencoded_file_name;
                    $ffmpeg_command = "ffmpeg -i " . escapeshellarg($file_destination) . " -codec:a libmp3lame -qscale:a 2 " . escapeshellarg($reencoded_file_destination);
                    exec($ffmpeg_command, $output, $return_var);
                    if ($return_var === 0) {
                        // Delete the original file
                        unlink($file_destination);
                        $file_name_new = $reencoded_file_name;
                        $file_destination = $reencoded_file_destination;
                    } else {
                        echo "Error in re-encoding file";
                        exit;
                    }
                        */

                    $homework_id = $_POST['homework_id'];
                    $student_id = $_SESSION['userid'];

                    // Prevent submissions before homework start_date
                    $db->where('id', $homework_id);
                    $db->where('organisation_id', $_SESSION['organisation']);
                    $db->where('course_id', $_SESSION['course']);
                    $homeworkRow = $db->getOne('homework');
                    if ($homeworkRow && !empty($homeworkRow['start_date'])) {
                        $nowTs = time();
                        $startTs = strtotime($homeworkRow['start_date']);
                        if ($nowTs < $startTs) {
                            // Delete the uploaded file since the submission is not allowed yet
                            if (file_exists($file_destination)) {
                                unlink($file_destination);
                            }
                            echo json_encode([
                                'status' => 'error',
                                'message' => 'Denne lektie er endnu ikke åben for aflevering. Startdato: ' . date('d/m/Y H:i', $startTs)
                            ]);
                            exit;
                        }
                    }

                    // Check if student already has a response for this homework
                    $db->where('homework_id', $homework_id);
                    $db->where('student_id', $student_id);
                    $existingResponse = $db->getOne('homework_student_response');

                    // If exists and is already passed (approved), prevent re-upload
                    if ($existingResponse && $existingResponse['passed'] == 1) {
                        // Delete the uploaded file since we won't use it
                        unlink($file_destination);
                        
                        echo json_encode([
                            'status' => 'error',
                            'message' => 'Din lektie er allerede godkendt af læreren. Du kan ikke uploade igen.'
                        ]);
                        exit;
                    }

                    $submitted_at = date('Y-m-d H:i:s');
                    $data = array(
                        "homework_id"      => $homework_id,
                        "audio_file"   => $file_name_new,
                        "course_id" => $_SESSION['course'],
                        "organisation_id" => $_SESSION['organisation'],
                        "student_id" => $student_id,
                        "created_at" => $submitted_at,
                    );

                    // If response exists but not passed, update it. Otherwise insert new.
                    if ($existingResponse) {
                        // Delete the old audio file if it exists
                        $old_file = "../uploads/assignments/" . $_SESSION['organisation'] . "/" . $_SESSION['course'] . "/" . $existingResponse['audio_file'];
                        if (file_exists($old_file)) {
                            unlink($old_file);
                        }
                        
                        // Update existing response
                        $db->where('id', $existingResponse['id']);
                        $success = $db->update('homework_student_response', $data);
                        
                        if ($success){
                            apply_points_after_student_submit((int)$existingResponse['id']);
                            telemetry_homework_try_log_submission(
                                (int) $student_id,
                                (int) $homework_id,
                                (int) $_SESSION['organisation'],
                                (int) $_SESSION['course'],
                                (int) $existingResponse['id'],
                                true,
                                (int) $file_size,
                                $file_ext,
                                'recording',
                                $_POST
                            );
                            echo json_encode([
                                'status' => 'success',
                                'message' => 'Aflevering opdateret',
                                'id' => $existingResponse['id'],
                                'updated' => true
                            ]);
                            exit;
                        } else {
                            echo json_encode([
                                'status' => 'error',
                                'message' => 'Database opdatering fejlede: ' . $db->getLastError()
                            ]);
                            exit;
                        }
                    } else {
                        // Insert new response
                        $id = $db->insert('homework_student_response', $data);
                        if ($id){
                            apply_points_after_student_submit((int)$id);
                            telemetry_homework_try_log_submission(
                                (int) $student_id,
                                (int) $homework_id,
                                (int) $_SESSION['organisation'],
                                (int) $_SESSION['course'],
                                (int) $id,
                                false,
                                (int) $file_size,
                                $file_ext,
                                'recording',
                                $_POST
                            );
                            echo json_encode([
                                'status' => 'success',
                                'message' => 'Fil uploadet og gemt i databasen',
                                'id' => $id
                            ]);
                            exit;
                        } else {
                            echo json_encode([
                                'status' => 'error',
                                'message' => 'Database error: ' . $db->getLastError()
                            ]);
                            exit;
                        }
                    }





                }else{
                    echo json_encode([
                        'status' => 'error',
                        'message' => 'Kunne ikke flytte den uploadede fil'
                    ]);
                    exit;
                }
            } else {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Filstørrelsen er for stor'
                ]);
                exit;
            }
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Upload fejl: ' . $file_error
            ]);
            exit;
        }
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Ugyldig filtype. Tilladt: ' . implode(', ', $allowed)
        ]);
        exit;
    }
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Ingen fil modtaget'
    ]);
    exit;
}

// Debug information as JSON
echo json_encode([
    'status' => 'debug',
    'post' => $_POST,
    'files' => $_FILES,
    'debug' => $debugarray
]);
?>
