<?php
/**
 * view_homework legacy header + submission history modal partial.
 *
 * Holds the original "Aflevering: <name>" h1 with edit-button (admin),
 * the sticky-header band with the "Se afleveringshistorik" trigger and
 * the corresponding modal listing all student submissions + feedback links.
 */
?>
<div class="top_title">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <h1 class="text-center" style="font-weight: bold;color: rgb(58,60,61);font-size: 24px;"><!-- line-height: 66px; -->
                        Aflevering: <?php echo $homework['homework_name']; ?> 
                        <small class="sub-title-header">
                            <span style="font-weight: normal !important;">
                                <?php echo $homework['short_desc']; ?>&nbsp;
                            </span>
                        </small>
                        <?php if(is_admin()){ ?>
                        <button class="btn btn-primary btn-sm text-truncate text-break edit_button_admin" type="button" onclick="window.location.href='index.php?page=edit_homework&id=<?php echo (int) $homework_id; ?>';" style="width: 100px;font-size: 13px;height: 35px;">Rediger</button>
                    <?php } ?>	
                    </h1>
                </div>
            </div>
            <div class="row"> 

            </div>
        </div>
    </div>
    <div class="">
        <div class="container">
            <div class="row">

            <!--    <div class="col-md-12">
                    <h1 class="text-center" style="font-weight: bold;color: rgb(58,60,61);font-size: 24px;line-height: 66px;"> -->
                        <?php if(is_admin()){
                        //    echo '...';
                        }else{ 
                        //    echo "..."; 
                        } ?>  
                        
                    <!-- </h1> -->
                        <!--
                        <span style="font-weight: bold;color: rgb(58,60,61);font-size: 24px;line-height: 66px;">
                        Beskrivelse herssss...</span>
                        <br>
                        <small class="sub-title-header text-center">
                        <span style="font-weight: normal !important;">
                        Introduktion til emnet&nbsp;
                    </span>
                </small>
                <br><br> -->
                
                <?php 
                $homework_content = get_homework_content($homework_id);
                $homework_content = homework_content_apply_alphabetical_sort_for_letter_homework($homework_content);
                //d($homework_content);

                ?>

                <?php
                //<embed src="<?php echo "uploads/". $_SESSION['organisation']."/". $_SESSION['course'] . "/". $lesson_id ."/". $lesson['lesson_pdf']; " type="application/pdf" width="100%" height="600px" />
                ?>
                <!-- </div> -->
            </div>
        </div>
    </div>
<link rel="stylesheet" href="components/fragments/view_homework/styles/sticky_header.css">
    <div style="background: #e9f1fa;height: 141px;">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <h1 class="text-center"> 
                    </h1> 

                    <?php $homework_response = get_homework_response_latest($homework_id,$_SESSION['userid']); ?>
                    <?php if($homework_response){ ?>

                    <?php if(is_student()){ ?>
                    <div class="text-center" id="homework-completed" style="display:block; font-weight: 600; color: #2c5530; margin-bottom: 1rem;">
                        Afleveret <?php echo $homework_response['created_at']; ?> 
                    </div>
                    <?php if(!$homework_approved): ?>
                    <div class="text-center submission-history-container" style="padding: 0.5rem; margin: 0 0 1rem 0;">
                        <button class="btn btn-lg submission-history-btn" data-bs-toggle="modal" data-bs-target="#modal1" style="
                            width: 100%;
                            max-width: 100%;
                            padding: 1rem 1.5rem;
                            font-size: 1.1rem;
                            font-weight: 700;
                            border-radius: 15px;
                            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
                            border: none;
                            color: white;
                            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
                            transition: all 0.3s ease;
                            display: inline-flex;
                            align-items: center;
                            justify-content: center;
                            gap: 0.75rem;
                            position: relative;
                            overflow: hidden;
                        ">
                            <i class="fas fa-history" style="font-size: 1.3rem;"></i>
                            <span>Se afleveringshistorik</span>
                        </button>
                        <!--<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal2">Se feedback</button>-->
                    </div>
                    <?php endif; ?>
                    <?php } ?>

                    <!-- Modal 1 -->
                    <div class="modal fade" id="modal1" tabindex="-1" aria-labelledby="modal1Label" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-scrollable">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="modal1Label">Afleveringshistorik</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <!-- Add your content here -->
                                     <?php 
                                        // $feedbacks is already defined at top of file
                                        $afleveringshistorik = get_student_responses_homeworkid($homework_id);
                                     //   d($afleveringshistorik);
                                     //   d($feedbacks);

                                        // array with: id	created_at	student_id	audio_file	status	passed	not_passed	homework_id	teacher_id	course_id	organisation_id  keys 
                                        //make foreach loop and display the created_at and status
                                        foreach($afleveringshistorik as $aflevering){
                                            echo '<div class="submission-item" style="padding: 15px; margin-bottom: 15px; border: 1px solid #dee2e6; border-radius: 8px; background: #f8f9fa;">';
                                            echo '<div class="submission-date" style="font-weight: 600; color: #2c5530; margin-bottom: 8px;">' . convert_mysql_datetime_to_danish($aflevering['created_at']) . '</div>';
                                            
                                            // Find feedback for this submission
                                            $submission_feedback = null;
                                            $latest_feedback_date = null;
                                            foreach($feedbacks as $feedback){
                                                if($aflevering['id'] == $feedback['homework_response_id']){
                                                    if($latest_feedback_date === null || $feedback['created_at'] > $latest_feedback_date){
                                                        $submission_feedback = $feedback;
                                                        $latest_feedback_date = $feedback['created_at'];
                                                    }
                                                }
                                            }
                                            
                                            // Check status - use intval to handle both string and integer values
                                            $not_passed = intval($aflevering['not_passed']);
                                            $passed = intval($aflevering['passed']);
                                            
                                            // If feedback exists, also check feedback status
                                            if($submission_feedback){
                                                $feedback_not_passed = intval($submission_feedback['not_passed']);
                                                $feedback_passed = intval($submission_feedback['passed']);
                                                
                                                // Use feedback status if response status is not set
                                                if($not_passed == 0 && $passed == 0){
                                                    $not_passed = $feedback_not_passed;
                                                    $passed = $feedback_passed;
                                                }
                                            }
                                            
                                            // Display status
                                            if($not_passed == 1){
                                                echo '<div class="submission-status text-danger" style="margin-bottom: 10px;"><i class="fas fa-times"></i> Denne aflevering blev ikke godkendt</div>';
                                            } elseif($passed == 1){
                                                echo '<div class="submission-status text-success" style="margin-bottom: 10px;"><i class="fas fa-check"></i> Tillykke! Afleveringen blev godkendt</div>';
                                            } else {
                                                echo '<div class="submission-status text-warning" style="margin-bottom: 10px;"><i class="fas fa-clock"></i> Afventer bedømmelse</div>';
                                            }

                                            
                                            $audio_path = koran_assignment_audio_url_for_response_id((int) $aflevering['id']);
                                            ?>
                    <div class="submission-actions" style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <button class="btn btn-primary btn-sm" type="button" data-audio="<?php echo htmlspecialchars($audio_path, ENT_QUOTES, 'UTF-8'); ?>" onclick="playAudioButton(this)" style="flex: 1; min-width: 120px;"><i class="fas fa-play"></i> Afspil</button>
                    <?php 
                    foreach($feedbacks as $feedback){
                        if($aflevering['id'] == $feedback['homework_response_id']){
                            ?>
                            <!--<button class="btn btn-primary text-truncate text-break homework-handin-item-button" type="button" data-bs-toggle="modal" data-bs-target="#modal2"><i class="fas fa-comment"></i><span class="hidden-text"> Feedback </span></button> -->
                            
                            <?php
                        echo '<a href="index.php?page=student_feedback&feedback_id=' . $feedback['id'] . '" class="btn btn-success btn-sm" style="flex: 1; min-width: 120px; text-decoration: none; display: inline-flex; align-items: center; justify-content: center;"><i class="fas fa-comments"></i> Se Feedback</a>';


                        }
                    }
                    ?>
                
                </div>
                </div>
                                            <?php
                                        }


                                        ?>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Luk</button>
                                </div>
                            </div>
                        </div>
                    </div>



                    <?php }else{    ?>
                        <div class="text-center" id="homework-completed" style="">Afleveret d.xx/xx/xxxx kl. xx.xx </div>
                 <?php   } ?>
                </div>
                </div>
            </div>
        </div>
    </div>
