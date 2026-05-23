<?php
/**
 * view_homework client-side config bridge (PHP -> JS).
 *
 * Emits a global `window.HW` object so external JS modules can read PHP
 * values without each script needing inline PHP echoes.
 *
 * Requires variables prepared by _bootstrap.php:
 *   $homework, $homework_id, $homework_approved,
 *   $koran_student_submission_audio_url, $koran_student_response_id.
 */
?>
<script>
window.HW = {
    homeworkId: <?php echo (int) $homework_id; ?>,
    recitationId: <?php echo (int) $homework['recitation_id']; ?>,
    isStudent: <?php echo is_student() ? 'true' : 'false'; ?>,
    isAdmin: <?php echo is_admin() ? 'true' : 'false'; ?>,
    homeworkApproved: <?php echo $homework_approved ? 'true' : 'false'; ?>,
    studentResponseId: <?php echo (int) ($koran_student_response_id ?? 0); ?>,
    studentSubmissionAudioUrl: <?php echo json_encode($koran_student_submission_audio_url); ?>,
    homeworkStartDate: <?php echo json_encode(isset($homework['start_date']) ? $homework['start_date'] : ''); ?>,
    homeworkDeadline: <?php echo json_encode($homework['deadline'] ?? ''); ?>
};
</script>
