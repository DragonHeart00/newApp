<?php
/**
 * view_homework feedback + upload-confirmation modals partial.
 *
 * Wrapped in <?php if(is_student()) ?> like the original code.
 * Contains: existingFeedbackModal markup, uploadConfirmationModal markup,
 * the feedback_modal.js include and the closing divs of
 * .modern-homework-container.
 */
?>
<?php if(is_student()){ ?>
<script src="components/fragments/view_homework/js/bug_report.js"></script>
<script src="https://cdn.webrtc-experiment.com/RecordRTC.js"></script>
<script src="components/fragments/view_homework/js/recording.js"></script>

<script src="components/fragments/view_homework/js/legacy_audio.js"></script>

<!-- a new modal that displays existing feedback -->
<div class="modal fade" id="existingFeedbackModal" tabindex="-1" aria-labelledby="existingFeedbackModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="existingFeedbackModalLabel">Undervisnings Feedback</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" onclick="closeFeedbackModal()" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <ul class="list-group">
                    <?php if (!empty($feedbacks)) { ?>
                    <?php foreach($feedbacks as $f){ ?>
                    <div class="feedback-item" data-feedback-id="<?php echo $f['id']; ?>" style="display: none;">
                        <li class="list-group-item">
                            <div class="d-flex w-100 justify-content-between">
                                <h5 class="mb-1">Feedback</h5>
                                <small><?php echo convert_mysql_datetime_to_danish($f['created_at']); ?></small>
                            </div>
                            <p class="mb-1"><?php echo htmlspecialchars($f['feedback_text']); ?></p>
                            <?php if($f['picture_file']){ 
                                $picture_path = get_assignment_path($f['picture_file'], $f['organisation_id'], $f['course_id'], 'feedback', $f['homework_response_id']);
                            ?>
                            <img src="<?php echo $picture_path; ?>" class="img-fluid" alt="Feedback billede" style="max-width: 100%; margin-top: 10px;">
                            <?php } ?>
                            <?php if($f['audio_file']){ 
                                $feedback_audio_path = koran_assignment_audio_url_for_feedback_id((int) $f['id']);
                            ?>
                            <audio controls style="width: 100%; margin-top: 10px;">
                                <source src="<?php echo htmlspecialchars($feedback_audio_path, ENT_QUOTES, 'UTF-8'); ?>" type="audio/mpeg">
                                Din browser understøtter ikke audio elementet.
                            </audio>
                            <?php } ?>
                        </li>
                    </div>
                    <?php } ?>
                    <?php } else { ?>
                    <li class="list-group-item">
                        <p class="text-muted text-center mb-0">Ingen feedback fundet for denne aflevering.</p>
                    </li>
                    <?php } ?>
                </ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="closeFeedbackModal()">Luk</button>
                <button type="button" class="btn btn-primary" onclick="goBackToSubmissionHistory()">
                    Tilbage
                    <i class="fas fa-arrow-left"></i>
                </button>
            </div>
            </div>
        </div>
    </div>
</div>

<!-- Upload Confirmation Modal -->
<div class="modal fade" id="uploadConfirmationModal" tabindex="-1" role="dialog" aria-labelledby="uploadConfirmationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="uploadConfirmationModalLabel">
                    <i class="fa fa-upload me-2"></i>Bekræft Upload
                </h5>
                <button type="button" class="btn-close" id="modalCloseBtn" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <p class="mb-4">Vil du uploade denne optagelse?</p>
                <p class="small text-muted mb-3 px-2">
                    Afspiller vises ikke i dette vindue — du kan høre optagelsen på siden før du vælger upload; her bekræfter du kun eller starter forfra.
                </p>
                <!-- Recording Info -->
                <div class="recording-info mb-3">
                    <small class="text-muted" id="modalRecordingInfo" style="white-space: pre-line;">Optagelse klar til upload</small>
                </div>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" id="modalStartOverBtn">
                    <i class="fa fa-refresh me-2"></i>Start forfra
                </button>
                <button type="button" class="btn btn-primary" id="modalUploadBtn">
                    <i class="fa fa-upload me-2"></i>Upload
                </button>
            </div>
        </div>
    </div>
</div>

<script src="components/fragments/view_homework/js/feedback_modal.js"></script>

        </div>
    </div>
</div>
<!-- End Modern Homework Container -->

<?php } ?>
