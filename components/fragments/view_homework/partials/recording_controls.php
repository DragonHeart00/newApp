<?php
/**
 * view_homework recording controls partial (student-only).
 *
 * Renders the sticky-header status div, hidden recording buttons,
 * the approved-homework box, the floating audio control bar and the
 * window.koranHomeworkSubmission bridge.
 */
?>
<?php if(is_student()){ ?>
    <div class="text-center sticky-header">
        <!-- Status message -->
        <div id="status_message" style="margin-top: 10px; font-weight: bold;"></div>
    </div>
<?php } ?>


<?php if(is_student()){ ?>
<!-- Hidden recording control buttons (for JavaScript functionality) - Only for students -->
<button id="user_button_6" style="display: none;">Start/Resume Recording</button>
<button id="user_button_7" style="display: none;">Pause Recording</button>
<button id="user_button_11" style="display: none;" onclick="stopRecording()">Stop Recording</button>

<!-- Approved homework message - Only shown if homework is already approved -->
<?php if ($homework_approved): ?>
<div class="homework-approved-box text-center">
    <i class="fas fa-check-circle approval-icon"></i>
    <h5 class="approval-title">Lektien er godkendt!</h5>
    <p class="approval-message">Din lærer har allerede godkendt denne aflevering. Du kan ikke uploade igen.</p>
    <button class="btn btn-lg submission-history-btn approval-btn" data-bs-toggle="modal" data-bs-target="#modal1" style="
        width: 90%;
        max-width: 400px;
        padding: 1rem 1.5rem;
        font-size: 1.1rem;
        font-weight: 700;
        border-radius: 15px;
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        border: none;
        color: white;
        box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
        margin-top: 1rem;
    ">
        <i class="fas fa-history" style="font-size: 1.3rem; margin-right: 0.5rem;"></i>
        <span>Se afleveringshistorik</span>
    </button>
</div>
<?php else: ?>
<p id="koranRecordingStudentHint" class="text-muted small text-center px-3 mb-2" style="max-width: 36rem; margin-left: auto; margin-right: auto;">
    Tryk én gang på flueben når du er helt færdig. Undervejs: hold pauser i én optagelse — start ikke forfra mellem vers.
</p>
<!-- Compact Audio Control Bar - always visible, dynamically changes - Only for students -->
<div class="audio-control-bar" id="audioControlBar">
    <button class="audio-control-btn audio-control-cancel" id="user_button_9" style="display: none;">
        <i class="fa-solid fa-times"></i>
        </button>
    
    <div class="audio-control-center" id="audioControlCenter">
        <button class="audio-control-play" id="user_button_8">
            <i class="fa-solid fa-microphone" id="audioControlIcon"></i>
        </button>
        <div class="audio-control-separator" id="audioControlSeparator" style="display: none;"></div>
        <div class="audio-control-timer" id="studentHomeworkRecorderTimer" style="display: none;">00:00</div>
    </div>
    
    <button class="audio-control-btn audio-control-confirm" id="user_button_10" style="display: none;">
        <i class="fa-solid fa-check"></i>
        </button>
    </div>
<?php if (!empty($koran_student_submission_audio_url)): ?>
    <div id="koranStartOverSubmissionWrap" class="text-center my-2 px-3">
        <button type="button" class="btn btn-outline-secondary btn-sm" id="koranStartOverSubmissionBtn">
            Optag ny aflevering (erstatter ved næste upload)
        </button>
    </div>
<?php endif; ?>
<?php endif; ?>

<!-- Floating bug report (elev feedback til support / debugging) -->
<button type="button" class="btn btn-warning shadow koran-bug-report-fab" id="koranBugReportFab" title="Rapportér problem" aria-label="Rapportér problem" data-bs-toggle="modal" data-bs-target="#koranBugReportModal">
    <i class="fas fa-bug"></i>
    <span class="koran-bug-report-fab-label">Fejl?</span>
</button>
<style>
.koran-bug-report-fab {
    position: fixed;
    right: max(16px, env(safe-area-inset-right));
    bottom: calc(88px + env(safe-area-inset-bottom));
    z-index: 1040;
    border-radius: 999px;
    padding: 0.55rem 0.9rem;
    font-weight: 600;
    font-size: 0.9rem;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}
.koran-bug-report-fab .koran-bug-report-fab-label {
    white-space: nowrap;
}
@media (max-width: 480px) {
    .koran-bug-report-fab .koran-bug-report-fab-label {
        display: none;
    }
}
</style>
<div class="modal fade" id="koranBugReportModal" tabindex="-1" aria-labelledby="koranBugReportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="koranBugReportModalLabel">
                    <i class="fas fa-bug text-warning me-2"></i>Rapportér problem
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Luk"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">
                    Vi sender en kort tekstbeskrivelse og teknik-info fra denne side (fx fejl fra browser og seneste konsol‑linjer) til KoranRejsen. Ikke alt fra konsollen kan hentes bagudrettet.
                </p>
                <label for="koranBugReportMessage" class="form-label">Hvad gik galt?</label>
                <textarea class="form-control" id="koranBugReportMessage" rows="4" maxlength="4000" placeholder="Beskriv hvad du gjorde, og hvad du forventede…"></textarea>
                <div id="koranBugReportAlert" class="alert alert-danger mt-3 d-none py-2 small" role="alert"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuller</button>
                <button type="button" class="btn btn-primary" id="koranBugReportSubmit">
                    <span class="koran-bug-submit-label">Send</span>
                    <span class="spinner-border spinner-border-sm d-none koran-bug-submit-spinner ms-1" role="status" aria-hidden="true"></span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
window.koranHomeworkSubmission = <?php echo json_encode([
    'mode' => $koran_student_submission_audio_url ? 'submitted' : 'none',
    'audioUrl' => $koran_student_submission_audio_url,
    'responseId' => $koran_student_response_id,
    'canReplace' => true,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
</script>

<?php } ?>
