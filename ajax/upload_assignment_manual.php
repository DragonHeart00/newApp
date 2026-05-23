<?php require_once('../config.php');

$debugarray = array();
if(isset($_FILES['manualAudioFile'])){
 $debugarray['manualAudioFile'] = 'true';
    $file = $_FILES['manualAudioFile'];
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
                
                if (!file_exists($file_folder)) {
                    mkdir($file_folder, 0777, true);
                }
                if(move_uploaded_file($file_tmp, $file_destination)){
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
                            echo json_encode(array('status' => 'error', 'message' => 'Denne lektie er endnu ikke åben for aflevering. Startdato: ' . date('d/m/Y H:i', $startTs)), JSON_PRETTY_PRINT);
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
                        
                        echo json_encode(array('status' => 'error', 'message' => 'Din lektie er allerede godkendt af læreren. Du kan ikke uploade igen.'), JSON_PRETTY_PRINT);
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
                        $old_file = $file_folder . $existingResponse['audio_file'];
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
                                'manual',
                                $_POST
                            );
                            echo json_encode(array('status' => 'success', 'message' => 'Aflevering opdateret', 'id' => $existingResponse['id'], 'updated' => true), JSON_PRETTY_PRINT);
                            exit;
                        } else {
                            echo json_encode(array('status' => 'error', 'message' => 'Database opdatering fejlede: ' . $db->getLastError()), JSON_PRETTY_PRINT);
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
                                'manual',
                                $_POST
                            );
                            echo json_encode(array('status' => 'success', 'message' => 'Fil uploadet og gemt i databasen', 'id' => $id), JSON_PRETTY_PRINT);
                            exit;
                        } else {
                            echo json_encode(array('status' => 'error', 'message' => 'Database opdatering fejlede: ' . $db->getLastError()), JSON_PRETTY_PRINT);
                            exit;
                        }
                    }
                } else {
                    echo json_encode(array('status' => 'error', 'message' => 'Fejl ved upload af fil'), JSON_PRETTY_PRINT);
                    exit;
                }
            }
        }
    }
}

echo json_encode(array('status' => 'error', 'message' => 'Ugyldig filtype eller filstørrelse'), JSON_PRETTY_PRINT);
?>
