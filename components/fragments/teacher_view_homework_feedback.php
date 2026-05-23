<?php
// Debug: Check if fragment is being loaded
echo "<!-- Debug: teacher_view_homework_feedback fragment loaded -->";

// Check admin access
if(!is_admin()){
    echo "Du har ikke adgang til denne side";    
    header('Location: index.php');
    exit;
}

// Get parameters
$homework_id = $_GET['homework_id'] ?? null;
$student_id = $_GET['student_id'] ?? null;

if (!$homework_id || !$student_id) {
    echo '<div class="container"><div class="alert alert-danger">Manglende parametre (homework_id eller student_id)</div></div>';
    return;
}

$homework = get_homework($homework_id);
$responses = get_homework_student_response($homework_id, $student_id);
$student = get_student($student_id);
$feedback = get_feedbacks_homeworkid_studentid($homework_id, $student_id);

if (!$homework || !$student) {
    echo '<div class="container"><div class="alert alert-danger">Lektie eller elev ikke fundet</div></div>';
    return;
}

?>

<!-- DataTables CSS for Bootstrap 5 -->
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.bootstrap5.min.css"/>
<!-- Font Awesome 5 ... for gender icon-->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
<!-- jQuery (necessary for DataTables and Bootstrap 5) -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.12.1/js/jquery.dataTables.min.js"></script>
<!-- DataTables Bootstrap 5 JS -->
<script src="https://cdn.datatables.net/1.12.1/js/dataTables.bootstrap5.min.js"></script>

<style>
/* Skjult tekst til canvas-eksport (ayah-labels i range-visning) */
span.quran-ayah-canvas-label.teacher-feedback-sr-only {
    position: absolute !important;
    width: 1px !important;
    height: 1px !important;
    padding: 0 !important;
    margin: -1px !important;
    overflow: hidden !important;
    clip: rect(0, 0, 0, 0) !important;
    white-space: nowrap !important;
    border: 0 !important;
}

/* Afstand mellem synlig Surah:Ayah-label og arabisk vers (undgår overlap i RTL-blokke) */
.homework-content-section div.quran-ayah-canvas-label:not(.teacher-feedback-sr-only) {
    line-height: 1.35 !important;
    margin-bottom: 18px !important;
    padding-bottom: 4px;
}
.homework-content-section div.quran-ayah-canvas-label:not(.teacher-feedback-sr-only) + .verse-arabic {
    margin-top: 12px;
}

/* Canvas Audio Player Seek Bar Styling */
#canvasSeekBar::-webkit-slider-thumb {
    -webkit-appearance: none;
    appearance: none;
    width: 16px;
    height: 16px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    cursor: pointer;
    border-radius: 50%;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

#canvasSeekBar::-moz-range-thumb {
    width: 16px;
    height: 16px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    cursor: pointer;
    border-radius: 50%;
    border: none;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

#canvasSeekBar::-webkit-slider-thumb:hover {
    transform: scale(1.2);
}

#canvasSeekBar::-moz-range-thumb:hover {
    transform: scale(1.2);
}

/* Modern section styling */
.row-homework-holder {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.p-homework-status-text{
    font-weight: 700;
    font-size: 1.5rem;
    color: #2c3e50;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #f8f9fa;
    display: flex;
    align-items: center;
}

.p-homework-status-text::before {
    content: "\f0f6";
    font-family: "Font Awesome 6 Free";
    font-weight: 900;
    color: #667eea;
    margin-right: 1rem;
    font-size: 1.8rem;
}

/* Modern card for each submission */
.homework-handin-item-holder{
    background: white;
    border-radius: 15px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    border: 1px solid #e9ecef;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    height: auto;
    width: 100%;
    margin-left: 0;
}

.homework-handin-item-holder:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
    border-color: #667eea;
}

.homework-handin-item-holder::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: linear-gradient(135deg, #667eea, #764ba2);
}

/* Modern buttons */
.homework-handin-item-button{
    border-radius: 25px;
    font-size: 0.9rem;
    background: linear-gradient(135deg, #667eea, #764ba2);
    font-weight: 600;
    border: none;
    padding: 0.6rem 1.2rem;
    color: white;
    margin-left: 0.5rem;
    margin-top: 0;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.homework-handin-item-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
    background: linear-gradient(135deg, #764ba2, #667eea);
}

.homework-handin-item-button:disabled {
    background: #6c757d;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
    opacity: 0.6;
}

.homework-handin-item-button.btn-secondary {
    background: linear-gradient(135deg, #28a745, #20c997);
    box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
}

.homework-handin-item-button.btn-secondary:hover {
    background: linear-gradient(135deg, #20c997, #28a745);
    box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
}

.homework-handin-item-name{
    font-weight: 600;
    font-size: 1.1rem;
    color: #2c3e50;
    margin-bottom: 0.5rem;
    width: auto;
}

/* Status info box styling */
.col-md-12 p {
    color: #6c757d;
    line-height: 1.8;
}

/* Modern stats grid for status */
.stats-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.stat-info-card {
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    padding: 1rem;
    border-radius: 12px;
    border: 1px solid #dee2e6;
    text-align: center;
}

.stat-info-card strong {
    display: block;
    font-size: 1.5rem;
    color: #667eea;
    margin-bottom: 0.25rem;
}

.stat-info-card span {
    font-size: 0.85rem;
    color: #6c757d;
}

/* Status badge styling */
.status-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.5rem 1rem;
    border-radius: 25px;
    font-weight: 600;
    font-size: 0.9rem;
    margin-top: 0.5rem;
}

.status-badge.approved {
    background: linear-gradient(135deg, #d4edda, #c3e6cb);
    color: #155724;
    border: 1px solid #c3e6cb;
}

.status-badge.not-approved {
    background: linear-gradient(135deg, #f8d7da, #f5c6cb);
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.status-badge i {
    margin-right: 0.5rem;
}

.not-passed::before {
    content: "\f057"; /* Unicode for "fa-circle-xmark" in Font Awesome 6 */
    font-family: "Font Awesome 6 Free"; /* Adjusted for Font Awesome 6 */
    color: red; /* Icon color */
    padding-right: 5px; /* Space between icon and text */
    speak: none; /* Accessibility: Prevents screen readers from reading the icon */
}

.passed::before {
    content: "\f058"; /* Unicode for "fa-circle-check" in Font Awesome 6 */
    font-family: "Font Awesome 6 Free"; /* Adjusted for Font Awesome 6 */
    color: green; /* Icon color */
    padding-right: 5px; /* Space between icon and text */
    speak: none; /* Accessibility: Prevents screen readers from reading the icon */
}

/* pulse animation */ 
@keyframes pulse {
  0% {
    transform: scale(1);
    opacity: 1;
  }
  50% {
    transform: scale(1.2);
    opacity: 0.7;
  }
  100% {
    transform: scale(1);
    opacity: 1;
  }
}

#recordingAnimation .pulse {
  display: inline-block;
  animation: pulse 1.5s infinite;
  color: red;
}

/* dots animation */
#recordingAnimation .dots span {
  opacity: 0;
  transition: opacity 0.5s;
}

/* view size 992px */
@media (max-width: 992px) {
    .homework-handin-item-button{
        width: 16%;
    }  
    .hidden-text {
    display: none;
    }
}

/* Responsive design */
@media (max-width: 768px) {
    .buttons-holder{
        margin-top: 1rem;
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
        justify-content: flex-start;
    }
    
    .homework-handin-item-button {
        font-size: 1rem;
        padding: 1rem 1.5rem;
        margin-left: 0;
        min-height: 50px;
        width: 100%;
        justify-content: center;
        flex: 1 1 calc(50% - 0.375rem);
    }
    
    .homework-handin-item-button i {
        font-size: 1.2rem;
    }
    
    .homework-handin-item-holder {
        padding: 1.25rem;
    }
    
    .row-homework-holder {
        padding: 1.5rem;
        margin: 1rem;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    }
    
    .p-homework-status-text {
        font-size: 1.2rem;
    }
    
    /* Make full width buttons on very small screens */
    @media (max-width: 480px) {
        .homework-handin-item-button {
            flex: 1 1 100%;
        }
    }
}

@media (min-width: 769px) {
    .buttons-holder{
        margin-top: 0;
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        justify-content: flex-end;
        align-items: center;
    }  
}

.audio-player {
    display: flex;
    align-items: center;
    margin-top: 10px;
}

.audio-player button {
    margin-right: 10px;
}

.audio-player input[type="range"] {
    flex-grow: 1;
}

/* Modern container with white background for better readability */
body {
    background: #ffffff;
    min-height: 100vh;
}

.top_title {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 2rem 0;
    margin-bottom: 2rem;
}

.top_title h1 {
    color: white !important;
    font-weight: bold;
    font-size: 28px;
    margin: 0;
}

.sub-title-header {
    font-weight: normal !important;
    font-size: 18px;
    opacity: 0.9;
}

@font-face {
    font-family: 'UthmanTN_v2-0';
    src: url('assets/fonts/UthmanTN_v2-0.ttf') format('truetype');
}
.amiri-quran-regular {
    font-family: 'UthmanTN_v2-0';
}

.amiri-quran-regular {
    font-weight: 400;
    font-style: normal;
    font-size: 24px;
    font-family: 'kfgqpc uthmanic script hafs'; 
}

.homework_text {
    padding: 10px; /* Padding around the text */
    display: block; /* Ensures the span behaves like a block-level element */
    flex: 1; /* Grow to fill available space */
    white-space: normal; /* Wrap text within the span */
}

.rtl{
    direction: rtl;
}

@font-face {
    font-family: "kfgqpc uthmanic script hafs";
    src: url('assets/fonts/hafs/hafs.eot');
    src: url('assets/fonts/hafs/hafs.woff2') format('woff2'),
    url('assets/fonts/hafs/hafs.woff') format('woff'),
    url('assets/fonts/hafs/hafs.otf') format('opentype');
}

.description {
    font-size: 9px;
    width: 30px;
    white-space: break-spaces;
    height: 50%;
    margin-top: 10px;
}

/* for view on mobile */
@media (max-width: 767px) {
    .explanatory-box {
        display: inline-grid;
    }
}

.this_is_not_empty{
    display: block;
}

.homework_text{
    <?php 
    if ($homework['flex_width'] == 1) {
        echo "-webkit-flex: 0 0 100%;";
        echo "flex: 0 0 100%;";
    } elseif ($homework['flex_width'] == 2) {
        echo "-webkit-flex: 0 0 50%;";
        echo "flex: 0 0 50%;";
    } elseif ($homework['flex_width'] == 3) {
        echo "-webkit-flex: 0 0 33.333333%;";
        echo "flex: 0 0 33.333333%;";
    } elseif ($homework['flex_width'] == 4) {
        echo "-webkit-flex: 0 0 25%;";
        echo "flex: 0 0 25%;";
    } elseif ($homework['flex_width'] == 5) {
        echo "-webkit-flex: 0 0 20%;";
        echo "flex: 0 0 20%;";
    }
    ?>
}

/* Response selector button hover effects */
.response-selector-btn:hover {
    border-color: #667eea !important;
    background: rgba(102, 126, 234, 0.05) !important;
    transform: translateX(-3px);
    box-shadow: 0 2px 8px rgba(102, 126, 234, 0.2);
}

/* Seek bar styling */
#seekBar::-webkit-slider-thumb {
    -webkit-appearance: none;
    appearance: none;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: white;
    cursor: pointer;
    box-shadow: 0 2px 4px rgba(0,0,0,0.3);
}

#seekBar::-moz-range-thumb {
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: white;
    cursor: pointer;
    border: none;
    box-shadow: 0 2px 4px rgba(0,0,0,0.3);
}

/* Feedback panel scrollbar styling */
#feedbackPanel::-webkit-scrollbar {
    width: 6px;
}

#feedbackPanel::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

#feedbackPanel::-webkit-scrollbar-thumb {
    background: #667eea;
    border-radius: 10px;
}

#feedbackPanel::-webkit-scrollbar-thumb:hover {
    background: #764ba2;
}

/* Mobile responsive adjustments */
@media (max-width: 991px) {
    /* Stack layout vertically on mobile */
    .feedback-layout-container {
        flex-direction: column !important;
    }
    
    .feedback-panel-section {
        position: sticky !important;
        top: auto !important;
        bottom: 0 !important;
        width: 100% !important;
        max-height: 80vh !important;
        margin-top: 0 !important;
        padding: 15px !important;
        border-radius: 12px 12px 0 0 !important;
        z-index: 999 !important;
        transition: max-height 0.3s ease !important;
    }
    
    .feedback-panel-section.collapsed {
        display: none !important; /* Completely hide when collapsed */
    }
    
    .feedback-panel-content {
        max-height: calc(80vh - 80px);
        overflow-y: auto;
        transition: max-height 0.3s ease, opacity 0.3s ease;
    }
    
    .feedback-panel-section.collapsed .feedback-panel-content {
        max-height: 0 !important;
        opacity: 0 !important;
        pointer-events: none !important;
    }
    
    .mobile-only-toggle {
        display: none !important; /* Hide the old toggle button */
    }
    
    /* Mobile close button in panel header */
    .mobile-only-close {
        display: flex !important;
    }
    
    /* Floating Feedback Button */
    .floating-feedback-btn {
        position: fixed !important;
        bottom: 95px !important; /* Above audio player (adjust based on player height) */
        right: 20px !important;
        width: 60px !important;
        height: 60px !important;
        border-radius: 50% !important;
        background: linear-gradient(135deg, #667eea, #764ba2) !important;
        color: white !important;
        border: none !important;
        box-shadow: 0 4px 20px rgba(102, 126, 234, 0.4) !important;
        display: flex; /* No !important - let JS control visibility */
        align-items: center !important;
        justify-content: center !important;
        cursor: pointer !important;
        z-index: 999 !important; /* Above audio player (998) */
        transition: all 0.3s ease !important;
    }
    
    .floating-feedback-btn:active {
        transform: scale(0.95) !important;
    }
    
    .floating-feedback-btn i {
        font-size: 24px !important;
    }
    
    /* Show floating button on mobile when panel is collapsed */
    .feedback-panel-section.collapsed ~ .floating-feedback-btn {
        display: flex !important;
    }
    
    .homework-content-section {
        width: 100% !important;
    }
    
    /* Audio player mobile adjustments */
    .persistent-audio-player {
        position: fixed !important; /* Fixed position to work across all parents */
        bottom: 0 !important; /* At the bottom */
        left: 0 !important;
        right: 0 !important;
        top: auto !important;
        background: white !important; /* Match feedback panel theme */
        border-radius: 12px 12px 0 0 !important;
        padding: 15px !important;
        transition: all 0.3s ease !important;
        box-shadow: 0 -4px 12px rgba(0,0,0,0.15) !important;
        border: 2px solid #667eea !important;
        border-bottom: none !important;
        z-index: 998 !important; /* Below feedback panel */
        margin: 0 !important;
    }
    
    .persistent-audio-player.minimized {
        padding: 10px 15px !important;
    }
    
    /* Hide audio player when feedback panel is open on mobile */
    .persistent-audio-player.feedback-open {
        display: none !important;
    }
    
    /* Update text colors for white background */
    .persistent-audio-player .student-name-label,
    .persistent-audio-player .student-name-label-min {
        color: #2c3e50 !important;
    }
    
    .persistent-audio-player #currentTime,
    .persistent-audio-player #duration,
    .persistent-audio-player #currentTimeMin,
    .persistent-audio-player #durationMin {
        color: #667eea !important;
        font-weight: 600;
    }
    
    .persistent-audio-player #seekBar {
        background: rgba(102, 126, 234, 0.2) !important;
    }
    
    .persistent-audio-player #progressBarMin {
        background: #667eea !important;
    }
    
    .persistent-audio-player .audio-player-minimized > div > div:nth-child(2) > div:nth-child(2) {
        background: rgba(102, 126, 234, 0.2) !important;
    }
    
    .persistent-audio-player #togglePlayerBtn {
        background: rgba(102, 126, 234, 0.1) !important;
        border: 1px solid #667eea !important;
        color: #667eea !important;
    }
    
    .persistent-audio-player .audio-control-btn {
        background: rgba(102, 126, 234, 0.1) !important;
        border: 1px solid #667eea !important;
        color: #667eea !important;
    }
    
    .audio-player-minimized {
        display: flex !important;
    }
    
    .audio-player-full {
        display: none !important;
    }
    
    .persistent-audio-player:not(.minimized) .audio-player-full {
        display: block !important;
    }
    
    .persistent-audio-player:not(.minimized) .audio-player-minimized {
        display: none !important;
    }
    
    .audio-player-controls {
        flex-direction: column !important;
        gap: 8px !important;
        align-items: stretch !important;
    }
    
    .audio-progress-section {
        width: 100% !important;
        min-width: auto !important;
    }
    
    .audio-controls-buttons {
        width: 100% !important;
        justify-content: space-between !important;
        gap: 6px !important;
    }
    
    .audio-control-btn {
        flex: 1 !important;
        min-width: 0 !important;
        padding: 6px 8px !important;
        font-size: 11px !important;
    }
    
    .student-name-label {
        font-size: 11px !important;
    }
    
    #playPauseBtn {
        width: 36px !important;
        height: 36px !important;
    }
    
    #playPauseBtn i {
        font-size: 14px !important;
    }
    
    #currentTime, #duration {
        font-size: 10px !important;
        min-width: 38px !important;
    }
    
    #seekBar {
        height: 4px !important;
    }
    
    /* Make response selector buttons more mobile-friendly */
    .response-selector-btn {
        padding: 15px !important;
        font-size: 15px !important;
    }
    
    /* Larger touch targets for mobile */
    .btn {
        min-height: 44px !important;
    }
    
    /* Make form inputs more mobile-friendly */
    .form-control, .form-select {
        font-size: 16px !important;
        padding: 12px !important;
    }
    
    /* Compact response selection on mobile */
    .response-selection-section {
        margin-top: 15px !important;
        padding-top: 15px !important;
    }
    
    .response-selector-btn {
        padding: 10px !important;
        font-size: 13px !important;
        margin-bottom: 8px !important;
    }
    
    /* Compact form sections */
    .mb-3 {
        margin-bottom: 10px !important;
    }
    
    .form-label {
        margin-bottom: 5px !important;
        font-size: 13px !important;
    }
    
    /* Smaller buttons */
    #stickyFeedbackForm button {
        padding: 8px 12px !important;
        font-size: 13px !important;
    }
    
    /* Compact teacher bonus */
    #stickyTeacherBonusContainer {
        padding: 8px !important;
        margin-bottom: 10px !important;
    }
    
    /* Compact feedback panel header */
    .feedback-panel-section h5 {
        font-size: 16px !important;
    }
    
    /* Smaller response buttons */
    .response-selector-btn {
        padding: 12px !important;
    }
    
    .response-selector-btn > div > div:first-child {
        width: 35px !important;
        height: 35px !important;
    }
    
    .response-selector-btn i.fa-play {
        font-size: 14px !important;
    }
    
    /* Compact text areas */
    #stickyFeedbackText {
        min-height: 80px !important;
        font-size: 14px !important;
    }
    
    /* Smaller recording buttons */
    #stickyStartRecording,
    #stickyStopRecording,
    #stickyDeleteRecording {
        padding: 10px 12px !important;
        font-size: 13px !important;
    }
    
    /* Compact recording timer */
    #stickyRecordingTimer {
        font-size: 20px !important;
    }
    
    #stickyRecordingAnimation {
        font-size: 12px !important;
    }
    
    /* Primær scroll / touch på feedback-layout */
    .feedback-layout-container {
        min-height: 0;
    }
    .homework-content-section {
        min-height: 0;
        -webkit-overflow-scrolling: touch;
    }

    /* Fortryd på mobil: venstre side, under topbar — ikke over tegne-panel */
    #canvasModal #undoCanvasBtn {
        right: auto !important;
        left: 16px !important;
        top: 72px !important;
        min-width: 100px !important;
        padding: 8px 12px !important;
        font-size: 13px !important;
    }

    /* ========== CANVAS MODAL MOBILE STYLES ========== */
    
    /* Toggle tools button only shows in canvas modal on mobile */
    #canvasModal #toggleToolsBtn {
        display: flex !important;
        top: auto !important;
        bottom: 65px !important; /* Above audio player (approx 55px height + 10px gap) */
        right: 20px !important;
        z-index: 10006 !important; /* Above audio player (10005) */
    }
    
    #canvasModal #toggleToolsBtn.tools-open {
        display: none !important; /* Hide toggle button when tools are open */
    }
    
    #canvasModal #closeToolsBtn {
        display: block !important;
    }
    
    /* Tools panel visibility classes for mobile */
    #canvasModal #drawingToolsPanel.tools-hidden {
        display: none !important;
    }
    
    #canvasModal #drawingToolsPanel.tools-visible {
        display: block !important;
    }
    
    /* Audio player visibility classes for mobile */
    #canvasModal #canvasAudioPlayer.audio-hidden {
        display: none !important;
    }
    
    #canvasContainer {
        margin-top: 20px !important;
        margin-bottom: 20px !important;
        padding: 15px !important;
    }
    
    #drawingCanvas {
        max-width: 100% !important;
        height: auto !important;
        min-height: 400px !important;
    }
    
    /* Canvas Audio Player Mobile - match feedback page exactly */
    #canvasAudioPlayer {
        position: fixed !important;
        bottom: 0 !important;
        top: auto !important;
        left: 0 !important;
        right: 0 !important;
        background: white !important;
        border-radius: 12px 12px 0 0 !important;
        padding: 10px 12px !important;
        box-shadow: 0 -4px 12px rgba(0,0,0,0.15) !important;
        border-top: 2px solid #667eea !important;
        border-left: none !important;
        border-right: none !important;
        border-bottom: none !important;
        z-index: 10005 !important;
        margin: 0 !important;
    }
    
    /* Hide student name on mobile to save space */
    #canvasAudioPlayer > div > div:first-child {
        display: none !important;
    }
    
    #canvasAudioPlayer .canvas-playback-controls {
        display: none !important;
    }
    
    /* Canvas audio player controls on mobile - match feedback page exactly */
    #canvasPlayPauseBtn {
        width: 36px !important;
        height: 36px !important;
        min-width: 36px !important;
        background: linear-gradient(135deg, #667eea, #764ba2) !important;
    }
    
    #canvasPlayPauseBtn i {
        font-size: 14px !important;
    }
    
    #canvasCurrentTime,
    #canvasDuration {
        font-size: 10px !important;
        color: #6c757d !important;
        min-width: 38px !important;
    }
    
    #canvasSeekBar {
        height: 4px !important;
        background: #e9ecef !important;
        border-radius: 3px !important;
    }
    
    #canvasSeekBar::-webkit-slider-thumb {
        -webkit-appearance: none !important;
        appearance: none !important;
        width: 15px !important;
        height: 15px !important;
        background: #667eea !important;
        border-radius: 50% !important;
        cursor: pointer !important;
    }
    
    #canvasSeekBar::-moz-range-thumb {
        width: 15px !important;
        height: 15px !important;
        background: #667eea !important;
        border-radius: 50% !important;
        cursor: pointer !important;
        border: none !important;
    }
    
    /* Canvas student name styling */
    #canvasAudioPlayer > div > div:first-child {
        font-weight: 600 !important;
        color: #2c3e50 !important;
        font-size: 12px !important;
        margin-bottom: 4px !important;
    }
    
    /* Canvas Modal - smooth scrolling on mobile */
    #canvasModal {
        overflow-y: auto !important;
        overflow-x: hidden !important;
        -webkit-overflow-scrolling: touch !important;
        scroll-behavior: smooth !important;
    }
    
    #canvasModal > div {
        padding-bottom: 60px !important; /* Space for audio player */
        overflow: visible !important;
    }
}

/* Desktop/Tablet persistent audio player styling */
@media (min-width: 992px) {
    .persistent-audio-player {
        position: sticky;
        top: 0;
        z-index: 1000;
        background: linear-gradient(135deg, #667eea, #764ba2);
        padding: 15px 20px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        border-radius: 0 0 12px 12px;
        margin-bottom: 20px;
        display: none;
        transition: all 0.3s ease;
    }
    
    /* Hide floating button and mobile close button on desktop */
    .floating-feedback-btn,
    .mobile-only-close {
        display: none !important;
    }
    
    /* Canvas - show tools panel by default on desktop, hide toggle button */
    #canvasModal #toggleToolsBtn {
        display: none !important;
    }
    
    #canvasModal #drawingToolsPanel {
        display: block !important;
    }
}

/* Canvas Fortryd — uden for tegneværktøjspanel */
#canvasModal #undoCanvasBtn {
    position: fixed;
    z-index: 10002;
    right: calc(20px + 250px + 16px);
    top: 20px;
    min-width: 110px;
    padding: 10px 14px;
    background: #ffc107;
    color: #000;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 2px 8px rgba(0,0,0,0.12);
}
#canvasModal #undoCanvasBtn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

/* Tablet adjustments */
@media (max-width: 1200px) and (min-width: 992px) {
    .feedback-panel-section {
        width: 350px !important;
    }
}

/* Very small mobile screens */
@media (max-width: 576px) {
    /* Ultra compact audio player */
    #persistentAudioPlayer {
        padding: 6px 8px !important;
    }
    
    #playPauseBtn {
        width: 32px !important;
        height: 32px !important;
    }
    
    #playPauseBtn i {
        font-size: 13px !important;
    }
    
    #currentTime, #duration {
        font-size: 9px !important;
        min-width: 35px !important;
    }
    
    #seekBar {
        height: 3px !important;
    }
    
    .student-name-label {
        font-size: 10px !important;
    }
    
    .audio-control-btn {
        font-size: 9px !important;
        padding: 5px 6px !important;
    }
    
    .audio-controls-buttons {
        gap: 4px !important;
    }
    
    /* Compact feedback panel */
    .feedback-panel-section {
        padding: 10px !important;
    }
    
    .feedback-panel-section h5 {
        font-size: 14px !important;
        margin-bottom: 10px !important;
    }
    
    .mobile-only-toggle {
        font-size: 11px !important;
        padding: 6px 12px !important;
    }
    
    /* Compact form elements */
    .form-label {
        font-size: 11px !important;
        margin-bottom: 4px !important;
    }
    
    .form-control, .form-select {
        font-size: 14px !important;
        padding: 8px !important;
    }
    
    #stickyFeedbackText {
        min-height: 70px !important;
        font-size: 13px !important;
    }
    
    /* Compact buttons */
    #stickyFeedbackForm button {
        padding: 7px 10px !important;
        font-size: 11px !important;
    }
    
    /* Compact recording buttons */
    #stickyStartRecording,
    #stickyStopRecording,
    #stickyDeleteRecording {
        padding: 8px 10px !important;
        font-size: 12px !important;
    }
    
    /* Compact recording feedback */
    #stickyRecordingTimer {
        font-size: 18px !important;
    }
    
    #stickyRecordingAnimation {
        font-size: 11px !important;
    }
    
    #stickyRecordingFeedback {
        padding: 10px !important;
    }
    
    /* Compact response selector */
    .response-selector-btn {
        padding: 8px !important;
    }
    
    .response-selector-btn > div > div:first-child {
        width: 30px !important;
        height: 30px !important;
    }
    
    .response-selector-btn i.fa-play {
        font-size: 11px !important;
    }
    
    .response-selector-btn > div > div:nth-child(2) > div:first-child {
        font-size: 12px !important;
    }
    
    .response-selector-btn > div > div:nth-child(2) > div:last-child {
        font-size: 10px !important;
    }
    
    .response-selection-section label {
        font-size: 12px !important;
    }
    
    .response-selection-section p {
        font-size: 10px !important;
        margin-bottom: 10px !important;
    }
    
    /* Compact top title */
    .top_title {
        padding: 1rem 0 !important;
    }
    
    .top_title h1 {
        font-size: 16px !important;
        line-height: 1.3 !important;
    }
    
    .sub-title-header {
        font-size: 12px !important;
    }
    
    .row-homework-holder {
        padding: 0.5rem !important;
        margin: 0.5rem !important;
    }
    
    /* Compact teacher bonus */
    #stickyTeacherBonusContainer {
        padding: 8px !important;
    }
    
    #stickyTeacherBonusContainer label {
        font-size: 11px !important;
    }
    
    #stickyTeacherBonusContainer small {
        font-size: 9px !important;
    }
}
</style>

<div class="top_title">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="d-flex justify-content-between align-items-center">
                    <h1 class="text-center flex-grow-1 title_header_text">
                        Afleverings historik
                        <br>
                        <small class="sub-title-header">
                            <span style="font-weight: normal !important;">
                            Afleveringer for lektie: <?php echo htmlspecialchars($homework['homework_name']); ?>&nbsp;
                            </span>
                        </small>
                        <br><br>
                    </h1>
                    <div class="btn-group">
                        <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                            Menu
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="index.php?page=edit_homework&id=<?php echo (int) $homework['id']; ?>">Rediger</a></li>
                            <li><a class="dropdown-item" href="index.php?page=view_homework&id=<?php echo $homework['id'];?>">Se lektien</a></li>
                            <li><a class="dropdown-item" href="javascript:history.back()">Tilbage</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container">

    <?php 
    include 'includes/BrowserDetection.php';
    $Browser = new foroco\BrowserDetection();
    $useragent = $_SERVER['HTTP_USER_AGENT'];
    $result = $Browser->getAll($useragent);
    $ios = false;
    if($result['browser_name'] == 'Safari' || $result['os_family'] == 'macintosh'){
        $ios = true;
    }
    ?>
    
    <?php
    if($ios){
        include 'includes/quran_uthmani.php';
    }else{
        include 'includes/quran_uthmani_tajweed.php';
    }
    ?>
    <?php include 'includes/recitations_content.php'; ?>

    <!-- Persistent Audio Player (Sticky at top) -->
    <div id="persistentAudioPlayer" class="persistent-audio-player">
        <!-- Minimize/Expand Button -->
        <button id="togglePlayerBtn" onclick="toggleAudioPlayerMinimize()" style="
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(255,255,255,0.2);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 10;
            transition: all 0.3s ease;
        " title="Skjul/Vis afspiller">
            <i class="fas fa-chevron-up" id="togglePlayerIcon"></i>
        </button>
        
        <!-- Full Player View -->
        <div id="fullPlayerView" class="audio-player-full">
            <div class="audio-player-controls" style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                <button id="playPauseBtn" onclick="togglePlayPause()" style="
                    background: white;
                    border: none;
                    border-radius: 50%;
                    width: 50px;
                    height: 50px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    cursor: pointer;
                    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
                    transition: all 0.3s ease;
                    flex-shrink: 0;
                ">
                    <i class="fas fa-play" style="color: #667eea; font-size: 20px;"></i>
                </button>
                
                <div class="audio-progress-section" style="flex: 1; min-width: 200px;">
                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 5px;">
                        <span id="currentTime" style="color: white; font-size: 12px; min-width: 45px;">0:00</span>
                        <input type="range" id="seekBar" min="0" max="100" value="0" style="
                            flex: 1;
                            height: 6px;
                            border-radius: 3px;
                            background: rgba(255,255,255,0.3);
                            outline: none;
                            -webkit-appearance: none;
                        ">
                        <span id="duration" style="color: white; font-size: 12px; min-width: 45px;">0:00</span>
                    </div>
                    <div class="student-name-label" style="color: white; font-size: 13px; font-weight: 500;">
                        🎧 <?php echo htmlspecialchars($student['first_name']. " " . $student['last_name']); ?> - Aflevering
                    </div>
                </div>
                
                <div class="audio-controls-buttons" style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <button onclick="changePlaybackSpeed()" class="audio-control-btn" style="
                        background: rgba(255,255,255,0.2);
                        border: 1px solid rgba(255,255,255,0.3);
                        color: white;
                        padding: 8px 15px;
                        border-radius: 20px;
                        cursor: pointer;
                        font-size: 12px;
                        font-weight: 600;
                        white-space: nowrap;
                    ">
                        <i class="fas fa-tachometer-alt"></i> <span id="speedLabel">1x</span>
                    </button>
                    <button onclick="skipBackward()" class="audio-control-btn" style="
                        background: rgba(255,255,255,0.2);
                        border: 1px solid rgba(255,255,255,0.3);
                        color: white;
                        padding: 8px 12px;
                        border-radius: 20px;
                        cursor: pointer;
                        white-space: nowrap;
                    ">
                        <i class="fas fa-backward"></i> -5s
                    </button>
                    <button onclick="skipForward()" class="audio-control-btn" style="
                        background: rgba(255,255,255,0.2);
                        border: 1px solid rgba(255,255,255,0.3);
                        color: white;
                        padding: 8px 12px;
                        border-radius: 20px;
                        cursor: pointer;
                        white-space: nowrap;
                    ">
                        <i class="fas fa-forward"></i> +5s
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Minimized Player View -->
        <div id="minimizedPlayerView" class="audio-player-minimized" style="display: none;">
            <div style="display: flex; align-items: center; gap: 12px; width: 100%;">
                <button id="playPauseBtnMin" onclick="togglePlayPause()" style="
                    background: white;
                    border: none;
                    border-radius: 50%;
                    width: 40px;
                    height: 40px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    cursor: pointer;
                    box-shadow: 0 2px 6px rgba(0,0,0,0.2);
                    flex-shrink: 0;
                ">
                    <i class="fas fa-play" style="color: #667eea; font-size: 16px;"></i>
                </button>
                <div style="flex: 1; min-width: 0; overflow: hidden;">
                    <div class="student-name-label-min" style="color: white; font-size: 12px; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        🎧 <?php echo htmlspecialchars($student['first_name']. " " . $student['last_name']); ?>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px; margin-top: 2px;">
                        <span id="currentTimeMin" style="color: rgba(255,255,255,0.9); font-size: 11px;">0:00</span>
                        <div style="flex: 1; height: 4px; background: rgba(255,255,255,0.3); border-radius: 2px; position: relative; overflow: hidden; cursor: pointer;" onclick="seekOnMinimizedPlayer(event)">
                            <div id="progressBarMin" style="height: 100%; background: white; width: 0%; transition: width 0.1s ease;"></div>
                        </div>
                        <span id="durationMin" style="color: rgba(255,255,255,0.9); font-size: 11px;">0:00</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Split Layout: Content + Feedback Panel -->
    <div class="feedback-layout-container" style="display: flex; gap: 20px; align-items: flex-start; position: relative;">
        
        <!-- LEFT: Homework Content (scrollable) -->
        <div class="homework-content-section" style="flex: 1; min-width: 0;">
            <div class="row" style="margin-bottom: 10%;border-style: solid;border-color: var(--bs-gray-500);border-top-style: solid;margin-top: 4%;">
        <div class="col">
                    <h4 style="padding: 20px; color: #2c3e50; font-weight: 600;">📖 Lektieindhold</h4>
            <div class="text-center rtl" style="padding: 20px;">
                <?php 
                $homework_content = get_homework_content($homework_id);
                $homework_content = homework_content_apply_alphabetical_sort_for_letter_homework($homework_content);
                
                // Collect all ayah-based and page-based content first
                $allAyahs = [];
                $hasAyahContent = false;
                $hasPageContent = false;
                $pageRanges = [];
                
                foreach($homework_content as $content_item) {
                    // Check if it's page-based content (PAGE:x-y)
                    if(strpos($content_item['text'], 'PAGE:') !== false) {
                        $hasPageContent = true;
                        $pageText = str_replace('PAGE:', '', $content_item['text']);
                        if(strpos($pageText, '-') !== false) {
                            $parts = explode('-', $pageText);
                            $pageRanges[] = ['start' => (int)$parts[0], 'end' => (int)$parts[1]];
                        } else {
                            $pageNum = (int)$pageText;
                            $pageRanges[] = ['start' => $pageNum, 'end' => $pageNum];
                        }
                    }
                    // Check if it's ayah-based content
                    else if(strpos($content_item['text'], '{') !== false || strpos($content_item['text'], ':') !== false) {
                        $hasAyahContent = true;
                        $qurantext_raw = str_replace(["{", "}"], "", $content_item['text']);
                        if(strpos($qurantext_raw, ',') !== false) {
                            $ayahs_from_content = explode(',', $qurantext_raw);
                        } else {
                            $ayahs_from_content = [$qurantext_raw];
                        }
                        foreach($ayahs_from_content as $ayah_key) {
                            $allAyahs[] = trim($ayah_key);
                        }
                    }
                }

                // Display page-based content first
                if ($hasPageContent && count($pageRanges) > 0) {
                    foreach($pageRanges as $pageRange) {
                        $startPage = $pageRange['start'];
                        $endPage = $pageRange['end'];
                        
                        echo "<div class='page-based-container' style='width: 100%; padding: 20px; background: rgba(212, 175, 55, 0.05); border-radius: 8px; margin: 10px 0; border: 1px solid rgba(212, 175, 55, 0.2);'>";
                        
                        // Page header
                        echo "<div style='margin-bottom: 15px; padding: 15px; background: white; border-radius: 8px; border-left: 5px solid #d4af37;'>";
                        echo "<div style='font-size: 18px; font-weight: 600; color: #d4af37; margin-bottom: 5px;'>";
                        echo "📄 Side " . $startPage . ($endPage != $startPage ? "-" . $endPage : "");
                        echo "</div>";
                        echo "<div style='font-size: 13px; color: #6c757d;'>";
                        echo "Eleven skal recitere fra side " . $startPage . ($endPage != $startPage ? " til side " . $endPage : "");
                        echo "</div>";
                        echo "</div>";
                        
                        // Get all ayahs for this page range
                        $pageAyahs = [];
                        for ($currentPage = $startPage; $currentPage <= $endPage; $currentPage++) {
                            $ayahsForPage = getAyahsForPage($currentPage);
                            if (!empty($ayahsForPage)) {
                                $pageAyahs = array_merge($pageAyahs, $ayahsForPage);
                            }
                        }
                        
                        if (!empty($pageAyahs)) {
                            echo "<div style='padding: 20px; background: white; border-radius: 8px; text-align: right; direction: rtl; line-height: 2.5;'>";
                            
                            foreach ($pageAyahs as $ayahKey) {
                                $qurantext = get_tanzil_quran_by_key($ayahKey);
                                
                                if (!empty($qurantext)) {
                                    echo "<div style='margin-bottom: 15px; padding: 10px; border-bottom: 1px solid #f0f0f0; line-height: normal;'>";
                                    
                                    // Surah:Ayah info (klasse til canvas-eksport)
                                    echo "<div class='quran-ayah-canvas-label' style='display:block;width:100%;font-size: 11px; color: #6c757d; margin: 0 0 16px 0; padding: 0 0 6px 0; line-height: 1.35; text-align: right; direction: ltr;'>";
                                    echo "Surah:Ayah - " . htmlspecialchars($ayahKey, ENT_QUOTES, 'UTF-8');
                                    echo "</div>";
                                    
                                    echo "<div class='verse-arabic' style='text-align: right; direction: rtl; line-height: 2;'>";
                                    echo "<span class='amiri-quran-regular verse-arabic-text' style='font-size: 24px; line-height: 1.9; display: block;'>";
                                    echo $qurantext;
                                    echo "</span></div>";
                                    
                        echo "</div>";
                                }
                            }
                            
                            echo "</div>";
                        } else {
                            echo "<div class='alert alert-warning' style='margin: 20px;'>Ingen ayahs fundet for side(r) {$startPage}" . ($endPage != $startPage ? "-{$endPage}" : "") . "</div>";
                        }
                        
                        echo "</div>"; // End page-based-container
                    }
                }
                
                // If there is any ayah-based content, display it unified
                if ($hasAyahContent && count($allAyahs) > 0) {
                    $ayahs = $allAyahs;
                    
                    // Parse and group ayahs into ranges
                    $ranges = [];
                    $currentRange = null;
                    
                    foreach($ayahs as $ayah) {
                        $ayah = trim($ayah);
                        if($ayah) {
                            $quran_ayah = str_replace(["{", "}"], "", $ayah);
                            $parts = explode(':', $quran_ayah);
                            $surah = (int)$parts[0];
                            $ayahNum = (int)$parts[1];
                            
                            if (!$currentRange || 
                                $currentRange['surah'] != $surah || 
                                $ayahNum != $currentRange['end_ayah'] + 1) {
                                // Start new range
                                if ($currentRange) {
                                    $ranges[] = $currentRange;
                                }
                                $currentRange = [
                                    'surah' => $surah,
                                    'start_ayah' => $ayahNum,
                                    'end_ayah' => $ayahNum,
                                    'ayahs' => [$quran_ayah]
                                ];
                            } else {
                                // Extend current range
                                $currentRange['end_ayah'] = $ayahNum;
                                $currentRange['ayahs'][] = $quran_ayah;
                            }
                        }
                    }
                    if ($currentRange) {
                        $ranges[] = $currentRange;
                    }
                    
                    // Display all collected ayahs together
                    echo "<div class='multiple-ayahs-container' style='width: 100%; padding: 15px; background: rgba(40, 167, 69, 0.03); border-radius: 8px; margin: 10px 0; border: 1px solid rgba(40, 167, 69, 0.15);'>";
                    
                    foreach($ranges as $range) {
                        // Create range display text
                        if ($range['start_ayah'] == $range['end_ayah']) {
                            $rangeText = $range['surah'] . ":" . $range['start_ayah'];
                        } else {
                            $rangeText = $range['surah'] . ":" . $range['start_ayah'] . "-" . $range['end_ayah'];
                        }
                        
                        echo "<div class='ayah-range-container' style='margin-bottom: 25px; padding: 20px; background: white; border-radius: 8px; border-left: 5px solid #28a745; box-shadow: 0 3px 6px rgba(0,0,0,0.1);'>";
                        
                        // Range header
                        echo "<div class='range-header' style='margin-bottom: 15px;'>";
                        echo "<div class='range-title' style='font-size: 16px; font-weight: 600; color: #28a745; margin-bottom: 8px;'>";
                        echo "📖 " . $rangeText . " (" . count($range['ayahs']) . " ayah" . (count($range['ayahs']) > 1 ? 's' : '') . ")";
                        echo "</div>";
                        echo "</div>";
                        
                        // Arabic text container
                        echo "<div class='ayahs-text' style='text-align: right; line-height: 2.2; padding: 20px; background: white; border-radius: 6px; border: 1px solid #e9ecef;'>";
                        
                        foreach($range['ayahs'] as $index => $quran_ayah) {
                            $qurantext = get_tanzil_quran_by_key($quran_ayah);
                            
                            $quranmp3url = get_quran_mp3_full_url($recitations, $homework['recitation_id'], $quran_ayah);
                            
                            // Individual ayah container
                            echo "<div class='single-verse-container' style='position: relative; margin-bottom: 12px; padding: 15px; background: white; border: none; border-bottom: 1px solid #e9ecef; border-radius: 4px;'>";
                            
                            // Skjult label til canvas-eksport (samme tekst som før)
                            echo "<span class='quran-ayah-canvas-label teacher-feedback-sr-only'>Surah:Ayah - " . htmlspecialchars($quran_ayah, ENT_QUOTES, 'UTF-8') . "</span>";
                            
                            echo "<div class='verse-arabic' style='text-align: right; direction: rtl; line-height: 2;'>";
                            echo "<span class='amiri-quran-regular homework_text verse-arabic-text' style='font-size: 28px; word-spacing: 0; letter-spacing: 0; display: block; line-height: 1.8;'>";
                            echo $qurantext;
                            echo "</span></div>";
                            
                            echo "</div>"; // End single-verse-container
                        }
                        
                        echo "</div>"; // End ayahs-text
                        echo "</div>"; // End ayah-range-container
                    }
                    
                    echo "</div>"; // End multiple-ayahs-container
                }

                // Then display non-ayah and non-page content
                foreach($homework_content as $content){
                    if(strpos($content['text'], '{') !== false || strpos($content['text'], ':') !== false || strpos($content['text'], 'PAGE:') !== false) {
                        // This is ayah-based or page-based content, already handled above
                        continue;
                    } else {
                        // Non-Quran content
                        $audiofilename = $content['audio_file'];
                        $audiopath = "uploads/lektie/". $_SESSION['organisation']."/". $_SESSION['course'] . "/". $content['id'] ."/";
                        if(strpos($audiofilename, '.') === false){
                            $audiopath = "uploads/".$_SESSION['organisation']."/";
                            $files = glob($audiopath . $audiofilename . ".*");
                            if(count($files) > 0){
                                $audiofilename = basename($files[0]);
                    }else{
                                $audiofilename = $audiofilename . ".mp3";
                            }
                        }
                        $audioFullPath = $audiopath . $audiofilename;
                        
                        echo "<div style='padding: 20px; background: white; border-radius: 8px; border-left: 5px solid #28a745; box-shadow: 0 3px 6px rgba(0,0,0,0.1); margin-bottom: 15px;'>";
                        echo "<span class='amiri-quran-regular homework_text rtl' style='font-size: 24px; display: block;'>";
                        echo $content['text'];
                        echo "</span>";
                        echo "</div>";
                    }
                }
                ?>
            </div>
        </div>
    </div>
            <!-- end homework content row -->
</div>
        <!-- END LEFT CONTENT -->

        <!-- RIGHT: Sticky Feedback Panel -->
        <div id="feedbackPanel" class="feedback-panel-section" style="
            width: 400px;
            position: sticky;
            top: 180px;
            max-height: calc(100vh - 200px);
            overflow-y: auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.15);
            padding: 25px;
            border: 2px solid #667eea;
        ">
            <!-- Header with close button for mobile -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h5 style="color: #2c3e50; font-weight: 700; margin: 0; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-comments" style="color: #667eea;"></i>
                    Giv Feedback
                </h5>
                <button id="closeFeedbackPanel" onclick="toggleFeedbackPanel()" class="mobile-only-close" style="
                    background: rgba(102, 126, 234, 0.1);
                    border: 1px solid #667eea;
                    color: #667eea;
                    width: 32px;
                    height: 32px;
                    border-radius: 50%;
                    cursor: pointer;
                    font-size: 14px;
                    font-weight: 600;
                    display: none;
                    align-items: center;
                    justify-content: center;
                ">
                    <i class="fas fa-times"></i>
                </button>
      </div>
            
            <!-- Collapsible content -->
            <div id="feedbackPanelContent" class="feedback-panel-content">
            
            <form id="stickyFeedbackForm" class="sticky-feedback-form">
                <input type="hidden" id="stickyFeedbackId" name="id" value="">

                <!-- Status Dropdown -->
          <div class="mb-3">
                    <label for="stickyFeedbackPassed" class="form-label" style="font-weight: 600; color: #495057;">Status</label>
                    <select class="form-select" id="stickyFeedbackPassed" name="passed" style="border: 2px solid #e9ecef; border-radius: 8px;">
                        <option value="2" selected>✅ Godkendt</option>
                        <option value="1">❌ Ikke godkendt</option>
              </select>
          </div>

                <!-- Teacher Bonus -->
                <div class="mb-3" id="stickyTeacherBonusContainer" style="display: none;">
                    <div class="form-check" style="background: #d4edda; padding: 12px; border-radius: 8px; border: 1px solid #c3e6cb;">
                        <input class="form-check-input" type="checkbox" id="stickyTeacherBonus" name="teacher_bonus" value="1" style="width: 20px; height: 20px;">
                        <label class="form-check-label" for="stickyTeacherBonus" style="margin-left: 8px; margin-top: 2px; font-weight: 600; color: #155724;">
                            ⭐ Giv lærerbonus (+2 point)
                  </label>
                        <small class="d-block mt-1" style="color: #155724; margin-left: 28px;">Ekstra point for særlig god oplæsning</small>
              </div>
          </div>

                <!-- Feedback Text -->
          <div class="mb-3">
                    <label for="stickyFeedbackText" class="form-label" style="font-weight: 600; color: #495057;">Skriftlig Feedback</label>
                    <textarea class="form-control" id="stickyFeedbackText" name="text" rows="4" placeholder="Skriv din feedback her..." style="border: 2px solid #e9ecef; border-radius: 8px;"></textarea>
          </div>

        
                <!-- Canvas Drawing Section -->
          <div class="mb-3">
                    <label class="form-label" style="font-weight: 600; color: #495057;">
                        <i class="fas fa-pen"></i> Tegn på Tekst
                    </label>
                    <div style="display: flex; gap: 10px; margin-bottom: 10px;">
                        <button type="button" id="toggleCanvasBtn" onclick="toggleCanvasDrawing()" class="btn btn-primary" style="flex: 1; border-radius: 8px; font-weight: 600; background: linear-gradient(135deg, #667eea, #764ba2); border: none;">
                            <i class="fas fa-pen"></i> Start Tegning
                        </button>
                        <button type="button" id="saveCanvasBtn" onclick="saveCanvasDrawing()" class="btn btn-success" disabled style="flex: 1; border-radius: 8px; font-weight: 600; display: none;">
                            <i class="fas fa-save"></i> Gem Tegning
                        </button>
          </div>
                    <!-- Canvas Preview -->
                    <div id="canvasPreview" style="display: none; margin-top: 10px;">
                        <img id="canvasPreviewImage" src="" style="max-width: 100%; border: 2px solid #28a745; border-radius: 8px;">
                        <button type="button" onclick="clearCanvasDrawing()" class="btn btn-sm btn-danger" style="margin-top: 5px; border-radius: 8px;">
                            <i class="fas fa-trash"></i> Slet Tegning
                        </button>
                    </div>
                    <input type="hidden" id="canvasImageData" name="canvas_image">
          </div>

                <!-- Image Upload -->
          <div class="mb-3">
                    <label for="stickyFeedbackImage" class="form-label" style="font-weight: 600; color: #495057;">
                        <i class="fas fa-image"></i> Billede
                    </label>
                    <input type="file" class="form-control" id="stickyFeedbackImage" name="image" accept="image/png, image/jpeg, image/gif" style="border: 2px solid #e9ecef; border-radius: 8px;">
          </div>

                <!-- Audio Recording -->
          <div class="mb-3">
                    <label class="form-label" style="font-weight: 600; color: #495057;">
                        <i class="fas fa-microphone"></i> Lyd Feedback
                    </label>
                    <div style="display: flex; gap: 10px; margin-bottom: 10px; flex-wrap: wrap;">
                        <button type="button" id="stickyStartRecording" class="btn btn-danger" style="flex: 1; min-width: 90px; border-radius: 8px; font-weight: 600;">
                            <i class="fas fa-circle"></i> Start
                        </button>
                        <button type="button" id="stickyStopRecording" class="btn btn-warning" disabled style="flex: 1; min-width: 90px; border-radius: 8px; font-weight: 600;">
                            <i class="fas fa-stop"></i> Stop
                        </button>
                        <button type="button" id="stickyDeleteRecording" class="btn btn-outline-danger" disabled style="flex: 1; min-width: 90px; border-radius: 8px; font-weight: 600;">
                            <i class="fas fa-trash-alt"></i> Slet
                        </button>
          </div>
                    <p class="small text-muted" style="margin-bottom: 10px;">Stop pauser optagelsen; Start igen for at fortsætte. Slet fjerner optagelsen. Ved send samles lyden automatisk.</p>
                    <audio id="stickyAudioPlayback" controls hidden style="width: 100%; margin-top: 10px;"></audio>
                    <input type="hidden" name="audioBlob" id="stickyAudioBlob">
                    
                    <div id="stickyRecordingFeedback" style="display: none; background: #fff3cd; padding: 12px; border-radius: 8px; margin-top: 10px; text-align: center;">
                        <p id="stickyRecordingTimer" style="font-size: 24px; font-weight: 700; color: #856404; margin: 0;">00:00</p>
                        <div id="stickyRecordingAnimation">
                            <span class="pulse" style="font-size: 20px;">🔴</span>
                            <span id="recordingStatusText" style="color: #856404; font-weight: 600;">Optager</span>
                            <span class="dots"><span>.</span><span>.</span><span>.</span></span>
      </div>
      </div>
    </div>
                
                <!-- Submit Buttons -->
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" onclick="clearFeedbackForm()" style="flex: 1; border-radius: 8px; font-weight: 600;">
                        <i class="fas fa-times"></i> Ryd
                    </button>
                    <button type="button" class="btn btn-primary" onclick="submitStickyFeedback()" style="flex: 2; border-radius: 8px; font-weight: 600; background: linear-gradient(135deg, #667eea, #764ba2); border: none;">
                        <i class="fas fa-paper-plane"></i> Send Feedback
                    </button>
  </div>
            </form>

            <!-- Student Submissions -->
            <div class="response-selection-section" style="margin-top: 25px; padding-top: 20px; border-top: 2px solid #e9ecef;">
                <label style="font-weight: 600; color: #495057; margin-bottom: 10px; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-headphones" style="color: #667eea;"></i>
                    Elevens Afleveringer
                </label>
                <p style="font-size: 12px; color: #6c757d; margin-bottom: 15px;">
                    Klik for at lytte til elevens optagelse
                </p>
                <?php foreach($responses as $response): 
                    $audio_path = koran_assignment_audio_url_for_response_id((int) $response['id']);
                   // Check if this response has feedback
                    $response_feedback = null;
                    foreach($feedback as $f) {
                        if($f['homework_response_id'] == $response['id']) {
                            $response_feedback = $f;
                            break;
                        }
                    }
                ?>
                    <div style="margin-bottom: 10px; position: relative;">
                        <button class="response-selector-btn" data-response-id="<?php echo $response['id']; ?>" data-audio="<?php echo htmlspecialchars($audio_path); ?>" onclick="selectResponse(<?php echo $response['id']; ?>, <?php echo htmlspecialchars(json_encode($audio_path), ENT_QUOTES); ?>)" style="
                            width: 100%;
                            padding: 15px;
                            background: white;
                            border: 2px solid #e9ecef;
                            border-radius: 8px;
                            cursor: pointer;
                            transition: all 0.3s ease;
                            text-align: left;
                            font-size: 14px;
                        ">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div style="
                                    width: 40px;
                                    height: 40px;
                                    background: linear-gradient(135deg, #667eea, #764ba2);
                                    border-radius: 50%;
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                    flex-shrink: 0;
                                ">
                                    <i class="fas fa-play" style="color: white; font-size: 16px;"></i>
                </div>
                                <div style="flex: 1; min-width: 0;">
                                    <div style="font-weight: 600; color: #2c3e50; margin-bottom: 4px;">
                                        🎙️ Aflevering
                                </div>
                                    <div style="font-size: 12px; color: #6c757d;">
                                        📅 <?php echo convert_mysql_datetime_to_danish($response['created_at']); ?>
                                    </div>
                                </div>
                                <?php if($response['passed'] == 1): ?>
                                    <span style="background: #d4edda; color: #155724; padding: 6px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; white-space: nowrap;">
                                        ✅ Godkendt
                                    </span>
                                <?php endif; ?>
                        </div>
                        </button>
                        
                        <?php if($response_feedback): ?>
                        <div class="btn-group" style="position: absolute; top: 8px; right: 8px;">
                            <button type="button" class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" onclick="event.stopPropagation();" style="
                                padding: 4px 8px;
                                font-size: 12px;
                                border-radius: 6px;
                                border: 1px solid #dee2e6;
                            ">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="#" onclick="event.preventDefault(); event.stopPropagation(); editFeedback(<?php echo $response_feedback['id']; ?>)">
                                    <i class="fas fa-edit text-primary"></i> Rediger Feedback
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="#" onclick="event.preventDefault(); event.stopPropagation(); deleteFeedback(<?php echo $response_feedback['id']; ?>)">
                                    <i class="fas fa-trash"></i> Slet Feedback
                                </a></li>
                            </ul>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
            </div>
            
            </div> <!-- END feedbackPanelContent -->
            </div>
        <!-- END RIGHT FEEDBACK PANEL -->
        
        </div>
    <!-- END SPLIT LAYOUT -->
</div>

<!-- Floating Feedback Button (Mobile Only) -->
<button id="floatingFeedbackBtn" class="floating-feedback-btn" onclick="toggleFeedbackPanel()">
    <i class="fas fa-comments"></i>
</button>

<!-- Canvas Drawing Modal -->
<div id="canvasModal" style="
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: #f8f9fa;
    z-index: 10000;
    overflow-y: auto;
    overflow-x: hidden;
    -webkit-overflow-scrolling: touch;
    overscroll-behavior-y: contain;
">
    <!-- Scrollable Content Area -->
    <div style="padding: 20px 10px 60px 10px; min-height: 100%;">
        <!-- Canvas Container will be here -->
        
        <!-- Canvas Container -->
        <div id="canvasContainer" style="
            max-width: 900px;
            margin: 20px auto;
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            border: 2px solid #667eea;
        ">
            <canvas id="drawingCanvas" style="
                display: block;
                width: 100%;
                border: 2px solid #e9ecef;
                border-radius: 8px;
                cursor: crosshair;
                touch-action: none;
            "></canvas>
        </div>
        <!-- END Canvas Container -->
    </div>
    <!-- END Scrollable Content Area -->
    
    <!-- Fixed Elements -->
    <!-- Audio Player in Canvas Modal -->
    <div id="canvasAudioPlayer" style="
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            padding: 15px 20px;
            box-shadow: 0 -4px 12px rgba(0,0,0,0.15);
            border-top: 2px solid #667eea;
            z-index: 10002;
            border-radius: 12px 12px 0 0;
        ">
            <div style="display: flex; align-items: center; gap: 15px;">
                <button onclick="toggleCanvasAudioPlayPause()" id="canvasPlayPauseBtn" style="
                    width: 45px;
                    height: 45px;
                    background: linear-gradient(135deg, #667eea, #764ba2);
                    border: none;
                    border-radius: 50%;
                    cursor: pointer;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    box-shadow: 0 2px 6px rgba(102, 126, 234, 0.3);
                    flex-shrink: 0;
                ">
                    <i class="fas fa-play" style="color: white; font-size: 18px;"></i>
                </button>
                
                <div style="flex: 1;">
                    <div style="font-weight: 600; color: #2c3e50; margin-bottom: 5px; font-size: 13px;">
                        🎙️ <span id="canvasStudentName">Elevens Oplæsning</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span id="canvasCurrentTime" style="font-size: 11px; color: #6c757d; min-width: 40px;">0:00</span>
                        <input type="range" id="canvasSeekBar" value="0" min="0" max="100" style="
                            flex: 1;
                            height: 5px;
                            -webkit-appearance: none;
                            appearance: none;
                            background: #e9ecef;
                            outline: none;
                            border-radius: 3px;
                        ">
                        <span id="canvasDuration" style="font-size: 11px; color: #6c757d; min-width: 40px;">0:00</span>
                    </div>
                </div>
            </div>
            
            <!-- Playback Controls (hidden on mobile to save space) -->
            <div style="display: none; gap: 10px; justify-content: center;" class="canvas-playback-controls">
                <button onclick="canvasSkipBackward()" style="
                    background: #6c757d;
                    border: none;
                    color: white;
                    padding: 8px 12px;
                    border-radius: 6px;
                    cursor: pointer;
                    font-size: 12px;
                ">
                    <i class="fas fa-backward"></i> -5s
                </button>
                
                <button onclick="canvasChangeSpeed()" id="canvasSpeedBtn" style="
                    background: #6c757d;
                    border: none;
                    color: white;
                    padding: 8px 12px;
                    border-radius: 6px;
                    cursor: pointer;
                    font-size: 12px;
                    min-width: 60px;
                ">
                    <span id="canvasSpeedLabel">1x</span>
                </button>
                
                <button onclick="canvasSkipForward()" style="
                    background: #6c757d;
                    border: none;
                    color: white;
                    padding: 8px 12px;
                    border-radius: 6px;
                    cursor: pointer;
                    font-size: 12px;
                ">
                    +5s <i class="fas fa-forward"></i>
                </button>
            </div>
        </div>

        <!-- Toggle Tools Button (Mobile) -->
        <button id="toggleToolsBtn" onclick="toggleDrawingTools()" style="
            position: fixed;
            top: 80px;
            right: 20px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 12px 16px;
            border-radius: 50%;
            cursor: pointer;
            z-index: 10003;
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
            display: none;
            width: 50px;
            height: 50px;
            align-items: center;
            justify-content: center;
        ">
            <i class="fas fa-paint-brush" style="font-size: 18px;"></i>
        </button>

        <!-- Fortryd: uden for tegneværktøjs-boksen (position styres i CSS) -->
        <button type="button" id="undoCanvasBtn" onclick="undoCanvas()" disabled>
            <i class="fas fa-undo"></i> Fortryd
        </button>

        <!-- Drawing Tools Panel -->
        <div id="drawingToolsPanel" data-hidden="true" style="
            position: fixed;
            top: 20px;
            right: 20px;
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            border: 2px solid #667eea;
            z-index: 10001;
            min-width: 200px;
            max-width: 250px;
            display: none;
        ">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h6 style="margin: 0; font-weight: 700; color: #2c3e50;">
                    <i class="fas fa-paint-brush"></i> Tegneværktøjer
                </h6>
                <button onclick="toggleDrawingTools()" style="
                    background: transparent;
                    border: none;
                    color: #6c757d;
                    cursor: pointer;
                    padding: 5px;
                    font-size: 18px;
                    display: none;
                " id="closeToolsBtn">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <!-- Pen Type -->
            <div style="margin-bottom: 15px;">
                <label style="font-size: 12px; font-weight: 600; color: #6c757d; margin-bottom: 5px; display: block;">Værktøj</label>
                <select id="canvasTool" onchange="changeCanvasTool()" style="width: 100%; padding: 8px; border: 2px solid #e9ecef; border-radius: 6px;">
                    <option value="pen">✏️ Pen</option>
                    <option value="highlighter">🖍️ Highlighter</option>
                    <option value="eraser">🧹 Viskelæder</option>
                </select>
            </div>

            <!-- Pen Size -->
            <div style="margin-bottom: 15px;">
                <label style="font-size: 12px; font-weight: 600; color: #6c757d; margin-bottom: 5px; display: block;">Tykkelse: <span id="sizeLabel">3</span>px</label>
                <input type="range" id="canvasSize" min="1" max="20" value="3" oninput="changeCanvasSize()" style="width: 100%;">
            </div>

            <!-- Colors -->
            <div style="margin-bottom: 15px;">
                <label style="font-size: 12px; font-weight: 600; color: #6c757d; margin-bottom: 8px; display: block;">Farve</label>
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px;">
                    <button onclick="changeCanvasColor('#dc3545')" style="width: 40px; height: 40px; background: #dc3545; border: 2px solid #dee2e6; border-radius: 6px; cursor: pointer;"></button>
                    <button onclick="changeCanvasColor('#28a745')" style="width: 40px; height: 40px; background: #28a745; border: 2px solid #dee2e6; border-radius: 6px; cursor: pointer;"></button>
                    <button onclick="changeCanvasColor('#ffc107')" style="width: 40px; height: 40px; background: #ffc107; border: 2px solid #dee2e6; border-radius: 6px; cursor: pointer;"></button>
                    <button onclick="changeCanvasColor('#007bff')" style="width: 40px; height: 40px; background: #007bff; border: 2px solid #dee2e6; border-radius: 6px; cursor: pointer;"></button>
                    <button onclick="changeCanvasColor('#000000')" style="width: 40px; height: 40px; background: #000000; border: 2px solid #dee2e6; border-radius: 6px; cursor: pointer;"></button>
                    <button onclick="changeCanvasColor('#ffffff')" style="width: 40px; height: 40px; background: #ffffff; border: 2px solid #dee2e6; border-radius: 6px; cursor: pointer;"></button>
                    <button onclick="changeCanvasColor('#764ba2')" style="width: 40px; height: 40px; background: #764ba2; border: 2px solid #dee2e6; border-radius: 6px; cursor: pointer;"></button>
                    <button onclick="changeCanvasColor('#ff6b6b')" style="width: 40px; height: 40px; background: #ff6b6b; border: 2px solid #dee2e6; border-radius: 6px; cursor: pointer;"></button>
                </div>
            </div>

            <!-- Clear Canvas -->
            <button onclick="clearCanvas()" style="
                width: 100%;
                padding: 10px;
                background: #6c757d;
                color: white;
                border: none;
                border-radius: 6px;
                font-weight: 600;
                cursor: pointer;
                margin-bottom: 10px;
            ">
                <i class="fas fa-eraser"></i> Ryd Alt
            </button>
            
            <!-- Save Drawing -->
            <button onclick="saveCanvasDrawing()" style="
                width: 100%;
                padding: 12px;
                background: linear-gradient(135deg, #28a745, #20c997);
                color: white;
                border: none;
                border-radius: 6px;
                font-weight: 600;
                cursor: pointer;
                margin-bottom: 10px;
                box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
            ">
                <i class="fas fa-check"></i> Gem Tegning
            </button>
            
            <!-- Close Canvas Modal -->
            <button onclick="closeCanvasModal()" style="
                width: 100%;
                padding: 12px;
                background: white;
                color: #dc3545;
                border: 2px solid #dc3545;
                border-radius: 6px;
                font-weight: 600;
                cursor: pointer;
                box-shadow: 0 2px 8px rgba(220, 53, 69, 0.2);
            ">
                <i class="fas fa-times"></i> Luk & Gå Tilbage
            </button>
        </div>
</div>

<script>
// Store existing feedback data for each response
const existingFeedback = <?php echo json_encode($feedback); ?>;
console.log('📦 Existing feedback loaded:', existingFeedback);

$(document).ready(function() {
    // Auto-select first response if available
    console.log('🔄 Auto-selecting first response...');
    var firstResponseBtn = document.querySelector('.response-selector-btn');
    if (firstResponseBtn) {
        var firstResponseId = firstResponseBtn.getAttribute('data-response-id');
        var firstAudioPath = firstResponseBtn.getAttribute('data-audio');
        console.log('✅ Auto-selecting response ID:', firstResponseId);
        selectResponse(firstResponseId, firstAudioPath);
    } else {
        console.warn('⚠️ No responses found to auto-select');
    }
});

// Global audio instance for persistent player
let globalStudentAudio = null;
let currentPlaybackSpeed = 1;
let currentResponseId = null;
let currentFeedbackId = null; // Track if we're editing existing feedback

// Load existing feedback for a response
function loadExistingFeedback(responseId) {
    console.log('🔍 Looking for existing feedback for response:', responseId);
    
    // Find feedback for this response
    const feedback = existingFeedback.find(f => f.homework_response_id == responseId);
    
    if (feedback) {
        console.log('✅ Found existing feedback:', feedback);
        currentFeedbackId = feedback.id;
        
        // Pre-fill form with existing data
        document.getElementById('stickyFeedbackText').value = feedback.feedback_text || '';
        
        // Set status
        if (feedback.passed == 1) {
            document.getElementById('stickyFeedbackPassed').value = '2'; // Godkendt
            document.getElementById('stickyTeacherBonusContainer').style.display = 'block';
            document.getElementById('stickyTeacherBonus').checked = feedback.teacher_bonus == 1;
        } else if (feedback.not_passed == 1) {
            document.getElementById('stickyFeedbackPassed').value = '1'; // Ikke godkendt
            document.getElementById('stickyTeacherBonusContainer').style.display = 'none';
        }
        
        // Show existing audio if available
        if (feedback.audio_file && feedback.id) {
            const audioPath = 'serve_assignment_audio.php?feedback_id=' + encodeURIComponent(feedback.id);
            document.getElementById('stickyAudioPlayback').src = audioPath;
            document.getElementById('stickyAudioPlayback').hidden = false;
            console.log('🎵 Loaded existing feedback audio:', audioPath);
        } else {
            document.getElementById('stickyAudioPlayback').hidden = true;
}

        // Show existing image if available
        if (feedback.picture_file) {
            const imagePath = 'uploads/assignments/' + feedback.organisation_id + '/' + feedback.course_id + '/feedback/' + responseId + '/' + feedback.picture_file;
            // TODO: Show image preview
            console.log('🖼️ Existing feedback image:', imagePath);
        }
        
        // Change button text to indicate editing
        const submitBtn = document.querySelector('#stickyFeedbackForm button[onclick="submitStickyFeedback()"]');
        if (submitBtn) {
            submitBtn.innerHTML = '<i class="fas fa-edit"></i> Opdater Feedback';
        }
        
        console.log('📝 Form pre-filled with existing feedback');
    } else {
        console.log('ℹ️ No existing feedback found - creating new');
        currentFeedbackId = null;
        
        // Clear form
        document.getElementById('stickyFeedbackText').value = '';
        document.getElementById('stickyFeedbackPassed').value = '2'; // Default to Godkendt
        document.getElementById('stickyTeacherBonusContainer').style.display = 'block'; // Show bonus option for Godkendt
        document.getElementById('stickyAudioPlayback').hidden = true;

        // Reset button text
        const submitBtn = document.querySelector('#stickyFeedbackForm button[onclick="submitStickyFeedback()"]');
        if (submitBtn) {
            submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Feedback';
        }
    }
}

// Select a response and load it into the persistent player
function selectResponse(responseId, audioPath) {
    currentResponseId = responseId;
    
    // Update UI to show which response is selected
    document.querySelectorAll('.response-selector-btn').forEach(btn => {
        if (btn.getAttribute('data-response-id') == responseId) {
            btn.style.borderColor = '#667eea';
            btn.style.background = 'linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1))';
        } else {
            btn.style.borderColor = '#e9ecef';
            btn.style.background = 'white';
}
    });
    
    // Load audio into persistent player
    if (globalStudentAudio) {
        globalStudentAudio.pause();
    }
    
    globalStudentAudio = new Audio(audioPath);
    globalStudentAudio.playbackRate = currentPlaybackSpeed;

    // Update UI
    document.getElementById('persistentAudioPlayer').style.display = 'block';
    document.getElementById('stickyFeedbackId').value = responseId;
    
    // Load existing feedback if available
    loadExistingFeedback(responseId);
    
    // Setup audio event listeners
    globalStudentAudio.addEventListener('loadedmetadata', function() {
        const duration = formatTime(globalStudentAudio.duration);
        document.getElementById('duration').textContent = duration;
        document.getElementById('durationMin').textContent = duration;
        document.getElementById('seekBar').max = globalStudentAudio.duration;
    });
    
    globalStudentAudio.addEventListener('timeupdate', function() {
        const currentTime = formatTime(globalStudentAudio.currentTime);
        const progress = globalStudentAudio.duration > 0 ? (globalStudentAudio.currentTime / globalStudentAudio.duration) * 100 : 0;
        
        // Update full view
        document.getElementById('currentTime').textContent = currentTime;
        document.getElementById('seekBar').value = globalStudentAudio.currentTime;
        
        // Update minimized view
        document.getElementById('currentTimeMin').textContent = currentTime;
        document.getElementById('progressBarMin').style.width = progress + '%';
    });
    
    globalStudentAudio.addEventListener('ended', function() {
        const playIcon = '<i class="fas fa-play" style="color: #667eea; font-size: 20px;"></i>';
        const playIconMin = '<i class="fas fa-play" style="color: #667eea; font-size: 16px;"></i>';
        document.getElementById('playPauseBtn').innerHTML = playIcon;
        document.getElementById('playPauseBtnMin').innerHTML = playIconMin;
    });
    
    // Don't auto-play - keep play icon as default
    const playIcon = '<i class="fas fa-play" style="color: #667eea; font-size: 20px;"></i>';
    const playIconMin = '<i class="fas fa-play" style="color: #667eea; font-size: 16px;"></i>';
    document.getElementById('playPauseBtn').innerHTML = playIcon;
    document.getElementById('playPauseBtnMin').innerHTML = playIconMin;
}

// Toggle play/pause
function togglePlayPause() {
    if (!globalStudentAudio) return;
    
    const pauseIcon = '<i class="fas fa-pause" style="color: #667eea; font-size: 20px;"></i>';
    const playIcon = '<i class="fas fa-play" style="color: #667eea; font-size: 20px;"></i>';
    const pauseIconMin = '<i class="fas fa-pause" style="color: #667eea; font-size: 16px;"></i>';
    const playIconMin = '<i class="fas fa-play" style="color: #667eea; font-size: 16px;"></i>';
    
    if (globalStudentAudio.paused) {
        globalStudentAudio.play();
        document.getElementById('playPauseBtn').innerHTML = pauseIcon;
        document.getElementById('playPauseBtnMin').innerHTML = pauseIconMin;
    } else {
        globalStudentAudio.pause();
        document.getElementById('playPauseBtn').innerHTML = playIcon;
        document.getElementById('playPauseBtnMin').innerHTML = playIconMin;
    }
}

// Toggle audio player minimize/expand
function toggleAudioPlayerMinimize() {
    const player = document.getElementById('persistentAudioPlayer');
    const icon = document.getElementById('togglePlayerIcon');
    
    if (player.classList.contains('minimized')) {
        // Expand
        player.classList.remove('minimized');
        icon.classList.remove('fa-chevron-down');
        icon.classList.add('fa-chevron-up');
    } else {
        // Minimize
        player.classList.add('minimized');
        icon.classList.remove('fa-chevron-up');
        icon.classList.add('fa-chevron-down');
    }
}

// Seek on minimized player progress bar
function seekOnMinimizedPlayer(event) {
    if (!globalStudentAudio || !globalStudentAudio.duration) return;
    
    const progressBar = event.currentTarget;
    const rect = progressBar.getBoundingClientRect();
    const clickX = event.clientX - rect.left;
    const percentage = clickX / rect.width;
    const newTime = percentage * globalStudentAudio.duration;
    
    globalStudentAudio.currentTime = newTime;
    document.getElementById('seekBar').value = newTime;
}

// Seek functionality
document.addEventListener('DOMContentLoaded', function() {
    const seekBar = document.getElementById('seekBar');
    if (seekBar) {
        seekBar.addEventListener('input', function() {
            if (globalStudentAudio) {
                globalStudentAudio.currentTime = this.value;
            }
        });
    }
});

// Skip forward/backward
function skipForward() {
    if (globalStudentAudio) {
        globalStudentAudio.currentTime = Math.min(globalStudentAudio.currentTime + 5, globalStudentAudio.duration);
    }
}

function skipBackward() {
    if (globalStudentAudio) {
        globalStudentAudio.currentTime = Math.max(globalStudentAudio.currentTime - 5, 0);
    }
}

// Change playback speed
function changePlaybackSpeed() {
    const speeds = [0.5, 0.75, 1, 1.25, 1.5, 2];
    const currentIndex = speeds.indexOf(currentPlaybackSpeed);
    const nextIndex = (currentIndex + 1) % speeds.length;
    currentPlaybackSpeed = speeds[nextIndex];
    
    if (globalStudentAudio) {
        globalStudentAudio.playbackRate = currentPlaybackSpeed;
    }
    
    document.getElementById('speedLabel').textContent = currentPlaybackSpeed + 'x';
}

// Format time helper
function formatTime(seconds) {
    if (isNaN(seconds)) return '0:00';
    const mins = Math.floor(seconds / 60);
    const secs = Math.floor(seconds % 60);
    return mins + ':' + (secs < 10 ? '0' : '') + secs;
}

// Toggle feedback panel on mobile
function toggleFeedbackPanel() {
    const panel = document.getElementById('feedbackPanel');
    const floatingBtn = document.getElementById('floatingFeedbackBtn');
    const audioPlayer = document.getElementById('persistentAudioPlayer');
    
    if (panel.classList.contains('collapsed')) {
        // Opening the feedback panel
        panel.classList.remove('collapsed');
        
        // Hide floating button when panel is open
        if (floatingBtn) {
            floatingBtn.style.display = 'none';
        }
        
        // Hide the audio player when feedback panel is open
        if (audioPlayer) {
            audioPlayer.classList.add('feedback-open');
        }
    } else {
        // Closing the feedback panel
        panel.classList.add('collapsed');
        
        // Show floating button when panel is closed (only on mobile)
        if (floatingBtn && window.innerWidth <= 991) {
            floatingBtn.style.display = 'flex';
        }
        
        // Show the audio player when feedback panel is closed
        if (audioPlayer) {
            audioPlayer.classList.remove('feedback-open');
        }
    }
}

// Auto-collapse on mobile on page load
document.addEventListener('DOMContentLoaded', function() {
    if (window.innerWidth <= 991) {
        const panel = document.getElementById('feedbackPanel');
        const audioPlayer = document.getElementById('persistentAudioPlayer');
        const floatingBtn = document.getElementById('floatingFeedbackBtn');
        
        if (panel) {
            panel.classList.add('collapsed');
            
            // Show floating button on mobile
            if (floatingBtn) {
                floatingBtn.style.display = 'flex';
            }
            
            // Make sure audio player is visible when panel is collapsed on load
            if (audioPlayer) {
                audioPlayer.classList.remove('feedback-open');
            }
        }
        
        // Close panel when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 991 && panel && !panel.classList.contains('collapsed')) {
                // Check if click is outside the panel and not on the floating button
                if (!panel.contains(e.target) && !floatingBtn.contains(e.target)) {
                    toggleFeedbackPanel();
                }
            }
        });
    }
});

// OLD playAudio function (keep for compatibility with old buttons)
function playAudio(button) {
    const audioSrc = button.getAttribute('data-audio');
    const responseId = button.closest('.homework-handin-item-holder').querySelector('[data-response-id]')?.getAttribute('data-response-id');
    
    if (responseId) {
        selectResponse(responseId, audioSrc);
    }
}

var stickyFeedbackSubmitInProgress = false;

function setStickyFeedbackSubmitting(isSending) {
    var submitBtn = document.querySelector('#stickyFeedbackForm button[onclick="submitStickyFeedback()"]');
    if (!submitBtn) {
        return;
    }
    if (isSending) {
        if (!submitBtn.dataset.origHtml) {
            submitBtn.dataset.origHtml = submitBtn.innerHTML;
        }
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sender…';
    } else {
        submitBtn.disabled = false;
        submitBtn.innerHTML = submitBtn.dataset.origHtml || '<i class="fas fa-paper-plane"></i> Send Feedback';
    }
}

function runStickyFeedbackAjax(form) {
    var formData = new FormData(form);

    console.log('📋 Form Data:');
    for (var pair of formData.entries()) {
        console.log('  ' + pair[0] + ': ' + pair[1]);
    }

    var responseId = formData.get('id');
    if (!responseId || responseId === '' || responseId === '0') {
        if (currentResponseId) {
            formData.set('id', currentResponseId);
        } else {
            stickyFeedbackSubmitInProgress = false;
            setStickyFeedbackSubmitting(false);
            alert("❌ Fejl: Ingen aflevering valgt!\n\nKlik på en 'Aflevering #X' knap til venstre først.");
            return;
        }
    }

    if (currentFeedbackId) {
        formData.append('feedback_id', currentFeedbackId);
    }

    if (globalAudioBlob) {
        formData.append('audioFeedback', globalAudioBlob, 'audioFeedback.mp4');
        formData.delete('audioBlob');
        formData.append('audioBlob', globalAudioBlob, 'audioFeedback.mp4');
    }

    if (canvasImageBlob) {
        formData.append('canvas_image', canvasImageBlob, 'canvas_drawing.png');
    }

    console.log('📤 Sending AJAX request to ajax/upload_feedback.php');

    $.ajax({
        url: 'ajax/upload_feedback.php',
        type: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        success: function(response) {
            var jsonResponse;
            try {
                if (typeof response === 'string') {
                    jsonResponse = JSON.parse(response);
                } else {
                    jsonResponse = response;
                }
                if (jsonResponse.status === 'success') {
                    globalAudioBlob = null;
                    alert("✅ " + jsonResponse.message);
                    location.reload();
                    return;
                }
                stickyFeedbackSubmitInProgress = false;
                setStickyFeedbackSubmitting(false);
                alert("❌ Fejl: " + jsonResponse.message);
            } catch (e) {
                globalAudioBlob = null;
                alert("✅ Feedback er afsendt!");
                location.reload();
            }
        },
        error: function(xhr, status, error) {
            stickyFeedbackSubmitInProgress = false;
            setStickyFeedbackSubmitting(false);
            alert("❌ Der opstod en fejl: " + error + "\nSe console for detaljer.");
        }
    });
}

// Function to submit sticky feedback
function submitStickyFeedback() {
    if (stickyFeedbackSubmitInProgress) {
        return;
    }

    var form = document.getElementById("stickyFeedbackForm");
    if (!form) {
        alert("❌ Fejl: Form ikke fundet");
        return;
    }

    if (mediaRecorder && (mediaRecorder.state === 'recording' || mediaRecorder.state === 'paused')) {
        stickyFeedbackSubmitInProgress = true;
        setStickyFeedbackSubmitting(true);
        stickyPendingAfterStop = function(blob) {
            globalAudioBlob = blob;
            runStickyFeedbackAjax(form);
        };
        try {
            if (typeof mediaRecorder.requestData === 'function') {
                mediaRecorder.requestData();
            }
        } catch (e) {}
        mediaRecorder.stop();
        return;
    }

    stickyFeedbackSubmitInProgress = true;
    setStickyFeedbackSubmitting(true);
    runStickyFeedbackAjax(form);
}

// Clear feedback form
function clearFeedbackForm() {
    document.getElementById('stickyFeedbackForm').reset();
    // Set default to Godkendt after reset
    document.getElementById('stickyFeedbackPassed').value = '2';
    document.getElementById('stickyTeacherBonusContainer').style.display = 'block'; // Show bonus option for Godkendt
    var stickyAp = document.getElementById('stickyAudioPlayback');
    if (stickyAp) {
        if (stickyAp.src && stickyAp.src.indexOf('blob:') === 0) {
            try { URL.revokeObjectURL(stickyAp.src); } catch (e) {}
        }
        stickyAp.removeAttribute('src');
        stickyAp.hidden = true;
    }
    if (mediaRecorder && mediaRecorder.state !== 'inactive') {
        stickyPendingAfterStop = 'discard';
        try {
            if (typeof mediaRecorder.requestData === 'function') {
                mediaRecorder.requestData();
            }
        } catch (e) {}
        mediaRecorder.stop();
    } else {
        globalAudioBlob = null;
        audioChunks = [];
        stickyRecordingTick = 0;
        var tr = document.getElementById('stickyRecordingTimer');
        if (tr) tr.textContent = '00:00';
        if (typeof stickyUpdateRecordingButtons === 'function') {
            stickyUpdateRecordingButtons();
        }
    }

    // Clear canvas state as well
    canvasImageBlob = null;
    savedCanvasState = null;
    canvasInitialized = false;
    document.getElementById('canvasImageData').value = '';
    document.getElementById('canvasPreview').style.display = 'none';
    document.getElementById('toggleCanvasBtn').innerHTML = '<i class="fas fa-pen"></i> Start Tegning';
    
    // Reset feedback ID and button text
    currentFeedbackId = null;
    const submitBtn = document.querySelector('#stickyFeedbackForm button[onclick="submitStickyFeedback()"]');
    if (submitBtn) {
        submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Feedback';
    }

    console.log('🧹 Feedback form and canvas cleared, ID reset');
}

// Helper function to select response and open feedback panel on mobile
function selectResponseAndOpenPanel(responseId, audioPath) {
    // Select the response
    selectResponse(responseId, audioPath);
    
    // On mobile, open the feedback panel
    if (window.innerWidth <= 991) {
        const panel = document.getElementById('feedbackPanel');
        if (panel && panel.classList.contains('collapsed')) {
            toggleFeedbackPanel();
        }
    }
    
    // Scroll to feedback panel on mobile
    if (window.innerWidth <= 991) {
        setTimeout(function() {
            document.getElementById('feedbackPanel').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }, 100);
    }
}

// Show/hide teacher bonus based on approval status
$(document).on('change', '#stickyFeedbackPassed', function() {
    if ($(this).val() == '2') {
        $('#stickyTeacherBonusContainer').show();
    } else {
        $('#stickyTeacherBonusContainer').hide();
        $('#stickyTeacherBonus').prop('checked', false);
    }
});

// Sticky audio: Start / Stop (pause) / Slet; blob finalized on send
let mediaRecorder = null;
let stickyMediaStream = null;
let audioChunks = [];
let stickyRecordingInterval = null;
let stickyRecordingTick = 0;
let globalAudioBlob = null;
let stickyPendingAfterStop = null;

function stickyReleaseMic() {
    if (stickyMediaStream) {
        stickyMediaStream.getTracks().forEach(function(t) { t.stop(); });
        stickyMediaStream = null;
    }
}

function stickyUpdateRecordingButtons() {
    var startBtn = document.getElementById("stickyStartRecording");
    var stopBtn = document.getElementById("stickyStopRecording");
    var delBtn = document.getElementById("stickyDeleteRecording");
    if (!startBtn || !stopBtn) return;
    var hasActive = mediaRecorder && (mediaRecorder.state === 'recording' || mediaRecorder.state === 'paused');
    var hasBlob = !!globalAudioBlob;
    if (mediaRecorder && mediaRecorder.state === 'paused') {
        startBtn.disabled = false;
        startBtn.innerHTML = '<i class="fas fa-play"></i> Fortsæt';
        stopBtn.disabled = true;
    } else if (mediaRecorder && mediaRecorder.state === 'recording') {
        startBtn.disabled = true;
        startBtn.innerHTML = '<i class="fas fa-circle"></i> Start';
        stopBtn.disabled = false;
    } else {
        startBtn.disabled = false;
        startBtn.innerHTML = '<i class="fas fa-circle"></i> Start';
        stopBtn.disabled = true;
    }
    if (delBtn) delBtn.disabled = !hasActive && !hasBlob;
}

function stickyClearPlaybackPreview() {
    var ap = document.getElementById("stickyAudioPlayback");
    if (ap && ap.src && ap.src.indexOf('blob:') === 0) {
        try { URL.revokeObjectURL(ap.src); } catch (e) {}
    }
    if (ap) {
        ap.removeAttribute('src');
        ap.hidden = true;
    }
    globalAudioBlob = null;
}

function stickyStopTimer() {
    if (stickyRecordingInterval) {
        clearInterval(stickyRecordingInterval);
        stickyRecordingInterval = null;
    }
}

function stickyStartTimer() {
    stickyStopTimer();
    stickyRecordingInterval = setInterval(function() {
        stickyRecordingTick++;
        var m = Math.floor(stickyRecordingTick / 60).toString().padStart(2, '0');
        var s = (stickyRecordingTick % 60).toString().padStart(2, '0');
        var el = document.getElementById("stickyRecordingTimer");
        if (el) el.textContent = m + ':' + s;
    }, 1000);
}

function stickyOnRecorderStop() {
    var mime = (mediaRecorder && mediaRecorder.mimeType) ? mediaRecorder.mimeType : 'audio/mp4';
    var pending = stickyPendingAfterStop;
    stickyPendingAfterStop = null;
    stickyStopTimer();
    var panel = document.getElementById("stickyRecordingFeedback");
    if (panel) panel.style.display = "none";
    var statusText = document.getElementById("recordingStatusText");
    stickyReleaseMic();

    if (pending === 'discard') {
        audioChunks = [];
        mediaRecorder = null;
        stickyClearPlaybackPreview();
        stickyRecordingTick = 0;
        var t = document.getElementById("stickyRecordingTimer");
        if (t) t.textContent = '00:00';
        if (statusText) {
            statusText.textContent = 'Optager';
            statusText.style.color = '#856404';
        }
        stickyUpdateRecordingButtons();
        return;
    }

    if (typeof pending === 'function') {
        var blob = audioChunks.length ? new Blob(audioChunks, { type: mime }) : null;
        audioChunks = [];
        mediaRecorder = null;
        globalAudioBlob = blob;
        stickyRecordingTick = 0;
        var t2 = document.getElementById("stickyRecordingTimer");
        if (t2) t2.textContent = '00:00';
        if (statusText) {
            statusText.textContent = 'Optager';
            statusText.style.color = '#856404';
        }
        stickyUpdateRecordingButtons();
        pending(blob);
        return;
    }

    audioChunks = [];
    mediaRecorder = null;
    stickyRecordingTick = 0;
    var t3 = document.getElementById("stickyRecordingTimer");
    if (t3) t3.textContent = '00:00';
    if (statusText) {
        statusText.textContent = 'Optager';
        statusText.style.color = '#856404';
    }
    stickyUpdateRecordingButtons();
}

document.addEventListener('DOMContentLoaded', function() {
    var startBtn = document.getElementById("stickyStartRecording");
    var stopBtn = document.getElementById("stickyStopRecording");
    var delBtn = document.getElementById("stickyDeleteRecording");

    if (startBtn) {
        startBtn.addEventListener("click", function(event) {
            event.preventDefault();
            if (mediaRecorder && mediaRecorder.state === 'paused') {
                mediaRecorder.resume();
                var st = document.getElementById("recordingStatusText");
                if (st) {
                    st.textContent = "Optager";
                    st.style.color = "#856404";
                }
                document.getElementById("stickyRecordingFeedback").style.display = "block";
                stickyStartTimer();
                stickyUpdateRecordingButtons();
                return;
            }
            if (mediaRecorder && (mediaRecorder.state === 'recording' || mediaRecorder.state === 'paused')) {
                return;
            }
            navigator.mediaDevices.getUserMedia({ audio: true })
                .then(function(stream) {
                    stickyRecordingTick = 0;
                    var tr = document.getElementById("stickyRecordingTimer");
                    if (tr) tr.textContent = '00:00';
                    stickyMediaStream = stream;
                    audioChunks = [];
                    try {
                        mediaRecorder = new MediaRecorder(stream);
                    } catch (e) {
                        mediaRecorder = new MediaRecorder(stream);
                    }
                    mediaRecorder.ondataavailable = function(ev) {
                        if (ev.data && ev.data.size > 0) {
                            audioChunks.push(ev.data);
                        }
                    };
                    mediaRecorder.onstop = stickyOnRecorderStop;
                    mediaRecorder.start(1000);
                    document.getElementById("stickyRecordingFeedback").style.display = "block";
                    var st2 = document.getElementById("recordingStatusText");
                    if (st2) {
                        st2.textContent = "Optager";
                        st2.style.color = "#856404";
                    }
                    stickyStartTimer();
                    stickyUpdateRecordingButtons();
                })
                .catch(function(err) {
                    alert('Kunne ikke få adgang til mikrofon: ' + (err && err.message ? err.message : err));
                });
        });
    }

    if (stopBtn) {
        stopBtn.addEventListener("click", function(event) {
            event.preventDefault();
            if (mediaRecorder && mediaRecorder.state === 'recording') {
                mediaRecorder.pause();
                stickyStopTimer();
                document.getElementById("stickyRecordingFeedback").style.display = "none";
                var st = document.getElementById("recordingStatusText");
                if (st) {
                    st.textContent = "Pause";
                    st.style.color = "#ffc107";
                }
                stickyUpdateRecordingButtons();
            }
        });
    }

    if (delBtn) {
        delBtn.addEventListener("click", function(event) {
            event.preventDefault();
            if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                stickyPendingAfterStop = 'discard';
                try {
                    if (typeof mediaRecorder.requestData === 'function') {
                        mediaRecorder.requestData();
                    }
                } catch (e) {}
                mediaRecorder.stop();
                return;
            }
            stickyClearPlaybackPreview();
            stickyRecordingTick = 0;
            var tr = document.getElementById("stickyRecordingTimer");
            if (tr) tr.textContent = '00:00';
            stickyUpdateRecordingButtons();
        });
    }

    stickyUpdateRecordingButtons();
});


//add dots animation recording
function animateDots() {
  const dots = document.querySelectorAll('#recordingAnimation .dots span');
  let activeDot = 0;
  setInterval(() => {
    dots.forEach((dot, index) => {
      dot.style.opacity = index === activeDot ? '1' : '0';
    });
    activeDot = (activeDot + 1) % dots.length;
  }, 500); // Adjust time to control speed
}

animateDots();

function approveFeedback(responseId) {
    // Create a custom modal for approval with teacher bonus option
    const modalHtml = `
        <div class="modal fade" id="approvalModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Godkend Aflevering</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p>Er du sikker på at du vil godkende denne aflevering?</p>
                        <div class="form-check mt-3">
                            <input class="form-check-input" type="checkbox" id="approvalTeacherBonus" value="1" style="width: 20px; height: 20px;">
                            <label class="form-check-label" for="approvalTeacherBonus" style="margin-left: 8px; margin-top: 2px;">
                                <strong>Giv lærerbonus (+2 point)</strong> - God recitation
                            </label>
                        </div>
                        <small class="text-muted">Valgfrit: Giv ekstra point for særlig god oplæsning</small>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuller</button>
                        <button type="button" class="btn btn-primary" id="confirmApprovalBtn">Godkend</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remove existing modal if any
    $('#approvalModal').remove();
    
    // Add modal to body
    $('body').append(modalHtml);
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('approvalModal'));
    modal.show();
    
    // Handle confirmation
    $('#confirmApprovalBtn').on('click', function() {
        const teacherBonus = $('#approvalTeacherBonus').is(':checked') ? 1 : 0;
        
        fetch('ajax/feedback_approve.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'id=' + responseId + '&teacher_bonus=' + teacherBonus
        })
        .then(response => response.json())
        .then(data => {
            modal.hide();
            alert(data.message || 'Godkendt!');
            window.location.reload();
        })
        .catch((error) => {
            console.error('Error:', error);
            alert('Error approving feedback. Please try again.');
        });
    });
}

function deleteFeedback(feedbackId) {
    if (confirm('Er du sikker på at du vil slette denne feedback?')) {
        fetch('ajax/delete_feedback.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'id=' + feedbackId
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                alert('Feedback slettet!');
                window.location.reload();
            } else {
                alert('Fejl ved sletning af feedback. Prøv igen.');
            }
        })
        .catch((error) => {
            console.error('Error:', error);
            alert('Fejl ved sletning af feedback. Prøv igen.');
        });
    }
}

function editFeedback(feedbackId) {
    console.log('📝 Editing feedback ID:', feedbackId);
    const feedback = existingFeedback.find(f => f.id == feedbackId);
    if (feedback) {
        console.log('✅ Found feedback to edit:', feedback);
        loadExistingFeedback(feedback.homework_response_id);
        
        // Scroll to form on desktop, open panel on mobile
        const feedbackPanel = document.getElementById('feedbackPanel');
        if (feedbackPanel && window.innerWidth <= 991) {
            // Mobile: ensure panel is expanded
            if (feedbackPanel.classList.contains('collapsed')) {
                toggleFeedbackPanel();
            }
        }
        
        // Scroll to form
        setTimeout(() => {
            document.getElementById('stickyFeedbackForm').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, 100);
    } else {
        console.error('❌ Feedback not found with ID:', feedbackId);
        alert('Kunne ikke finde feedback at redigere');
    }
}

// ========================================
// CANVAS DRAWING FUNCTIONALITY
// ========================================

let canvas, ctx;
let isDrawing = false;
let currentTool = 'pen';
let currentColor = '#dc3545';
let currentSize = 3;
let canvasImageBlob = null;
let canvasAudio = null;
let canvasPlaybackSpeed = 1;
let savedCanvasState = null; // Store canvas state for resume
let canvasInitialized = false; // Track if canvas has been drawn on
let canvasBackgroundImage = null; // Store background (Arabic text) separately to protect it from eraser
let drawingHistory = []; // Stack to store drawing states for undo
let maxHistorySize = 50; // Limit history to prevent memory issues

function toggleCanvasDrawing() {
    console.log('🎨 Toggling canvas drawing mode');
    
    // Get the homework content section
    const contentSection = document.querySelector('.homework-content-section');
    if (!contentSection) {
        alert('Kunne ikke finde lektieindhold at tegne på');
        return;
    }
    
    // Check if student audio is playing
    if (!globalStudentAudio || !currentResponseId) {
        alert('⚠️ Vælg først en elevaflevering til venstre for at høre lydfilen');
        return;
    }
    
    // Update button to show we're editing or creating
    if (savedCanvasState && canvasInitialized) {
        console.log('📝 Resuming canvas editing');
    } else {
        console.log('🆕 Starting new canvas');
    }
    
    // Show modal
    document.getElementById('canvasModal').style.display = 'block';
    document.body.style.overflow = 'hidden';
    
    // Ensure tools panel is hidden and toggle button is visible on mobile
    const drawingPanel = document.getElementById('drawingToolsPanel');
    const toggleBtn = document.getElementById('toggleToolsBtn');
    if (window.innerWidth <= 768) {
        // Mobile: hide panel initially with !important
        drawingPanel.setAttribute('data-hidden', 'true');
        drawingPanel.style.cssText = drawingPanel.style.cssText.replace(/display:\s*block\s*!important;?/gi, '') + 'display: none !important;';
    } else {
        // Desktop: show panel by default with !important
        drawingPanel.setAttribute('data-hidden', 'false');
        drawingPanel.style.cssText = drawingPanel.style.cssText.replace(/display:\s*none\s*!important;?/gi, '') + 'display: block !important;';
    }
    
    // Initialize canvas and audio
    setTimeout(() => {
        initializeCanvas();
        initializeCanvasAudio();
    }, 100);
}

function initializeCanvasAudio() {
    console.log('🎵 Initializing canvas audio player');
    
    // Use the same audio source as the main player
    if (globalStudentAudio && globalStudentAudio.src) {
        // Pause main player
        if (!globalStudentAudio.paused) {
            globalStudentAudio.pause();
        }
        
        // Create new audio instance for canvas with same source
        canvasAudio = new Audio(globalStudentAudio.src);
        canvasAudio.currentTime = globalStudentAudio.currentTime;
        canvasAudio.playbackRate = currentPlaybackSpeed;
        
        // Update student name
        const selectedBtn = document.querySelector('.response-selector-btn[style*="667eea"]');
        if (selectedBtn) {
            document.getElementById('canvasStudentName').textContent = 'Elevens Oplæsning';
        }
        
        // Setup event listeners
        canvasAudio.addEventListener('loadedmetadata', function() {
            const duration = formatTime(canvasAudio.duration);
            document.getElementById('canvasDuration').textContent = duration;
            document.getElementById('canvasSeekBar').max = canvasAudio.duration;
        });
        
        canvasAudio.addEventListener('timeupdate', function() {
            const currentTime = formatTime(canvasAudio.currentTime);
            document.getElementById('canvasCurrentTime').textContent = currentTime;
            document.getElementById('canvasSeekBar').value = canvasAudio.currentTime;
        });
        
        canvasAudio.addEventListener('ended', function() {
            document.getElementById('canvasPlayPauseBtn').innerHTML = '<i class="fas fa-play" style="color: white; font-size: 20px;"></i>';
        });
        
        // Setup seek bar
        const seekBar = document.getElementById('canvasSeekBar');
        seekBar.addEventListener('input', function() {
            if (canvasAudio) {
                canvasAudio.currentTime = this.value;
            }
        });
        
        // Don't auto-play - let teacher start manually
        document.getElementById('canvasPlayPauseBtn').innerHTML = '<i class="fas fa-play" style="color: white; font-size: 20px;"></i>';
        
        console.log('✅ Canvas audio initialized (paused)');
    }
}

function toggleCanvasAudioPlayPause() {
    if (!canvasAudio) return;
    
    if (canvasAudio.paused) {
        canvasAudio.play();
        document.getElementById('canvasPlayPauseBtn').innerHTML = '<i class="fas fa-pause" style="color: white; font-size: 20px;"></i>';
    } else {
        canvasAudio.pause();
        document.getElementById('canvasPlayPauseBtn').innerHTML = '<i class="fas fa-play" style="color: white; font-size: 20px;"></i>';
    }
}

function canvasSkipBackward() {
    if (canvasAudio) {
        canvasAudio.currentTime = Math.max(canvasAudio.currentTime - 5, 0);
    }
}

function canvasSkipForward() {
    if (canvasAudio) {
        canvasAudio.currentTime = Math.min(canvasAudio.currentTime + 5, canvasAudio.duration);
    }
}

function canvasChangeSpeed() {
    const speeds = [0.5, 0.75, 1, 1.25, 1.5, 2];
    const currentIndex = speeds.indexOf(canvasPlaybackSpeed);
    const nextIndex = (currentIndex + 1) % speeds.length;
    canvasPlaybackSpeed = speeds[nextIndex];
    
    if (canvasAudio) {
        canvasAudio.playbackRate = canvasPlaybackSpeed;
    }
    
    document.getElementById('canvasSpeedLabel').textContent = canvasPlaybackSpeed + 'x';
}

function initializeCanvas() {
    console.log('🖼️ Initializing canvas');
    
    canvas = document.getElementById('drawingCanvas');
    ctx = canvas.getContext('2d');
    
    // Get content to draw on
    const contentSection = document.querySelector('.homework-content-section');
    if (!contentSection) return;
    
    // Set canvas size based on content
    const rect = contentSection.getBoundingClientRect();
    canvas.width = Math.min(rect.width, 1200);
    canvas.height = Math.max(rect.height, 800);
    
    // Initialize drawing layer
    drawingLayerCanvas = document.createElement('canvas');
    drawingLayerCanvas.width = canvas.width;
    drawingLayerCanvas.height = canvas.height;
    drawingLayerCtx = drawingLayerCanvas.getContext('2d');
    
    // Check if we have a saved state to restore
    if (savedCanvasState && canvasInitialized) {
        console.log('♻️ Restoring previous canvas state');
        const img = new Image();
        img.onload = function() {
            ctx.drawImage(img, 0, 0);
            
            // Extract drawing layer from saved state
            // The saved state contains background + drawings, so we need to separate them
            if (canvasBackgroundImage) {
                // Create temp canvas to extract drawings
                const tempCanvas = document.createElement('canvas');
                tempCanvas.width = canvas.width;
                tempCanvas.height = canvas.height;
                const tempCtx = tempCanvas.getContext('2d');
                tempCtx.drawImage(img, 0, 0);
                
                // Get image data
                const fullData = tempCtx.getImageData(0, 0, canvas.width, canvas.height);
                const bgImg = new Image();
                bgImg.src = canvasBackgroundImage.src;
                bgImg.onload = function() {
                    tempCtx.clearRect(0, 0, canvas.width, canvas.height);
                    tempCtx.drawImage(bgImg, 0, 0);
                    const bgData = tempCtx.getImageData(0, 0, canvas.width, canvas.height);
                    
                    // Extract drawings (difference)
                    const drawingData = new ImageData(canvas.width, canvas.height);
                    for (let i = 0; i < fullData.data.length; i += 4) {
                        const rDiff = Math.abs(fullData.data[i] - bgData.data[i]);
                        const gDiff = Math.abs(fullData.data[i + 1] - bgData.data[i + 1]);
                        const bDiff = Math.abs(fullData.data[i + 2] - bgData.data[i + 2]);
                        
                        if (rDiff > 10 || gDiff > 10 || bDiff > 10) {
                            drawingData.data[i] = fullData.data[i];
                            drawingData.data[i + 1] = fullData.data[i + 1];
                            drawingData.data[i + 2] = fullData.data[i + 2];
                            drawingData.data[i + 3] = fullData.data[i + 3];
                        }
                    }
                    drawingLayerCtx.putImageData(drawingData, 0, 0);
                    
                    // Save the restored state as the first history entry
                    if (drawingHistory.length === 0) {
                        drawingHistory.push(drawingData);
                        updateUndoButton();
                    }
                };
            }
            
            console.log('✅ Canvas state restored');
        };
        img.src = savedCanvasState;
    } else {
        console.log('🆕 Creating new canvas');
        // Fill white background
        ctx.fillStyle = 'white';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        
        // Render content to canvas
        renderContentToCanvas();
        
        // Save background (Arabic text) as image to protect it from eraser
        canvasBackgroundImage = new Image();
        canvasBackgroundImage.src = canvas.toDataURL('image/png');
        console.log('🛡️ Background (Arabic text) saved and protected');
        
        // Mark as initialized
        canvasInitialized = true;
        
        // Initialize history with empty state
        drawingHistory = [];
        updateUndoButton();
    }
    
    // Setup drawing event listeners (always needed)
    setupCanvasEvents();
}

function renderContentToCanvas() {
    let yPos = 60;
    const padding = 50;
    const lineHeight = 80;
    /** Ekstra luft mellem Surah:Ayah-label og første verslinje (canvas: undgå overlap ved alphabetic-baseline) */
    const labelToVerseGap = 20;
    const verseFont = '42px "kfgqpc uthmanic script hafs", "hafs", serif';
    const maxWidth = canvas.width - (padding * 2);
    let maxYPos = yPos;
    const drawnTextEls = new Set();

    function drawWrappedVerse(text) {
        if (!text) return;
        ctx.font = verseFont;
        ctx.textAlign = 'right';
        ctx.textBaseline = 'top';
        ctx.direction = 'rtl';
        const words = text.split(' ');
        let line = '';
        const lines = [];
        words.forEach(word => {
            const testLine = line + word + ' ';
            const metrics = ctx.measureText(testLine);
            if (metrics.width > maxWidth && line !== '') {
                lines.push(line);
                line = word + ' ';
            } else {
                line = testLine;
            }
        });
        lines.push(line);
        ctx.fillStyle = '#000000';
        lines.forEach(ln => {
            ctx.textBaseline = 'top';
            ctx.fillText(ln.trim(), canvas.width - padding, yPos);
            yPos += lineHeight;
            maxYPos = Math.max(maxYPos, yPos);
        });
    }

    let ayahLabels = document.querySelectorAll('.quran-ayah-canvas-label');
    if (!ayahLabels.length) {
        ayahLabels = document.querySelectorAll('[style*="Surah:Ayah"]');
    }

    ayahLabels.forEach(label => {
        const holder = label.closest('.single-verse-container') || label.parentElement;
        if (!holder) return;
        const textEl = holder.querySelector('.homework_text, .amiri-quran-regular');
        const labelText = label.textContent.trim();
        if (labelText) {
            ctx.font = '16px Arial';
            ctx.textAlign = 'right';
            ctx.textBaseline = 'top';
            ctx.direction = 'ltr';
            ctx.fillStyle = '#6c757d';
            ctx.fillText(labelText, canvas.width - padding, yPos);
            const lm = ctx.measureText(labelText);
            let labelH = 22;
            if (lm.actualBoundingBoxAscent != null && lm.actualBoundingBoxDescent != null) {
                labelH = Math.ceil(lm.actualBoundingBoxAscent + lm.actualBoundingBoxDescent) + 6;
            }
            yPos += labelH + labelToVerseGap;
            maxYPos = Math.max(maxYPos, yPos);
        }
        const verseEl = holder.querySelector('.verse-arabic-text') || textEl;
        if (verseEl) {
            drawWrappedVerse(verseEl.textContent.trim());
            drawnTextEls.add(verseEl);
        }
        yPos += 25;
        maxYPos = Math.max(maxYPos, yPos);
    });

    document.querySelectorAll('.homework_text, .amiri-quran-regular').forEach(element => {
        if (drawnTextEls.has(element)) return;
        const text = element.textContent.trim();
        if (text) {
            drawWrappedVerse(text);
            yPos += 25;
            maxYPos = Math.max(maxYPos, yPos);
        }
    });

    window.canvasContentHeight = maxYPos + 40;
}

function setupCanvasEvents() {
    // Mouse events
    canvas.addEventListener('mousedown', startDrawing);
    canvas.addEventListener('mousemove', draw);
    canvas.addEventListener('mouseup', stopDrawing);
    canvas.addEventListener('mouseout', stopDrawing);
    
    // Touch events for mobile
    canvas.addEventListener('touchstart', handleTouchStart, { passive: true });
    canvas.addEventListener('touchmove', handleTouchMove, { passive: false });
    canvas.addEventListener('touchend', handleTouchEnd, { passive: true });
    canvas.addEventListener('touchcancel', handleTouchEnd, { passive: true });
}

function startDrawing(e) {
    isDrawing = true;
    const pos = getMousePos(e);
    
    // Initialize drawing layer if needed
    if (!drawingLayerCanvas) {
        drawingLayerCanvas = document.createElement('canvas');
        drawingLayerCanvas.width = canvas.width;
        drawingLayerCanvas.height = canvas.height;
        drawingLayerCtx = drawingLayerCanvas.getContext('2d');
    }
    
    // Set starting point for drawing layer
    drawingLayerCtx.beginPath();
    drawingLayerCtx.moveTo(pos.x, pos.y);
}

// Store drawing layer separately
let drawingLayerCanvas = null;
let drawingLayerCtx = null;

// Touch: skelne vertikal scroll fra tegning (én finger); flere fingre = aldrig tegn
let canvasTouchStartX = 0;
let canvasTouchStartY = 0;
let canvasTouchGestureDecided = false;
let canvasTouchIsScroll = false;
const CANVAS_TOUCH_SCROLL_THRESHOLD = 14;

function draw(e) {
    if (!isDrawing) return;
    
    e.preventDefault();
    const pos = getMousePos(e);
    
    ctx.lineWidth = currentSize;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    
    if (currentTool === 'eraser') {
        // Protect background (Arabic text) from eraser
        // Use drawing layer approach: only erase from drawing layer
        
        // Initialize drawing layer if not exists
        if (!drawingLayerCanvas) {
            drawingLayerCanvas = document.createElement('canvas');
            drawingLayerCanvas.width = canvas.width;
            drawingLayerCanvas.height = canvas.height;
            drawingLayerCtx = drawingLayerCanvas.getContext('2d');
        }
        
        // Erase from drawing layer only
        drawingLayerCtx.globalCompositeOperation = 'destination-out';
        drawingLayerCtx.lineWidth = currentSize;
        drawingLayerCtx.lineCap = 'round';
        drawingLayerCtx.lineJoin = 'round';
        drawingLayerCtx.strokeStyle = 'rgba(0,0,0,1)';
        drawingLayerCtx.lineTo(pos.x, pos.y);
        drawingLayerCtx.stroke();
        drawingLayerCtx.beginPath();
        drawingLayerCtx.moveTo(pos.x, pos.y);
        
        // Re-composite: background + drawing layer
        if (canvasBackgroundImage) {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = 'white';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(canvasBackgroundImage, 0, 0);
        } else {
            ctx.fillStyle = 'white';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            renderContentToCanvas();
            canvasBackgroundImage = new Image();
            canvasBackgroundImage.src = canvas.toDataURL('image/png');
        }
        ctx.globalCompositeOperation = 'source-over';
        ctx.drawImage(drawingLayerCanvas, 0, 0);
        
    } else if (currentTool === 'highlighter') {
        // Draw on drawing layer
        if (!drawingLayerCanvas) {
            drawingLayerCanvas = document.createElement('canvas');
            drawingLayerCanvas.width = canvas.width;
            drawingLayerCanvas.height = canvas.height;
            drawingLayerCtx = drawingLayerCanvas.getContext('2d');
        }
        
        drawingLayerCtx.globalCompositeOperation = 'source-over';
        drawingLayerCtx.strokeStyle = currentColor;
        drawingLayerCtx.globalAlpha = 0.3;
        drawingLayerCtx.lineWidth = currentSize;
        drawingLayerCtx.lineCap = 'round';
        drawingLayerCtx.lineJoin = 'round';
        drawingLayerCtx.lineTo(pos.x, pos.y);
        drawingLayerCtx.stroke();
        drawingLayerCtx.beginPath();
        drawingLayerCtx.moveTo(pos.x, pos.y);
        drawingLayerCtx.globalAlpha = 1.0;
        
        // Re-composite
        if (canvasBackgroundImage) {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = 'white';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(canvasBackgroundImage, 0, 0);
        }
        ctx.globalCompositeOperation = 'source-over';
        ctx.drawImage(drawingLayerCanvas, 0, 0);
        
    } else { // pen
        // Draw on drawing layer
        if (!drawingLayerCanvas) {
            drawingLayerCanvas = document.createElement('canvas');
            drawingLayerCanvas.width = canvas.width;
            drawingLayerCanvas.height = canvas.height;
            drawingLayerCtx = drawingLayerCanvas.getContext('2d');
        }
        
        drawingLayerCtx.globalCompositeOperation = 'source-over';
        drawingLayerCtx.strokeStyle = currentColor;
        drawingLayerCtx.globalAlpha = 1.0;
        drawingLayerCtx.lineWidth = currentSize;
        drawingLayerCtx.lineCap = 'round';
        drawingLayerCtx.lineJoin = 'round';
        drawingLayerCtx.lineTo(pos.x, pos.y);
        drawingLayerCtx.stroke();
        drawingLayerCtx.beginPath();
        drawingLayerCtx.moveTo(pos.x, pos.y);
        
        // Re-composite
        if (canvasBackgroundImage) {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = 'white';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(canvasBackgroundImage, 0, 0);
        }
        ctx.globalCompositeOperation = 'source-over';
        ctx.drawImage(drawingLayerCanvas, 0, 0);
    }
}

function stopDrawing() {
    if (isDrawing) {
        isDrawing = false;
        if (drawingLayerCtx) {
            drawingLayerCtx.beginPath();
        }
        
        // Save the current state to history after completing a drawing stroke
        saveDrawingState();
    }
}

function getMousePos(e) {
    const rect = canvas.getBoundingClientRect();
    const scaleX = canvas.width / rect.width;
    const scaleY = canvas.height / rect.height;
    
    return {
        x: (e.clientX - rect.left) * scaleX,
        y: (e.clientY - rect.top) * scaleY
    };
}

function handleTouchStart(e) {
    if (e.touches.length !== 1) {
        canvasTouchGestureDecided = true;
        canvasTouchIsScroll = true;
        return;
    }
    canvasTouchStartX = e.touches[0].clientX;
    canvasTouchStartY = e.touches[0].clientY;
    canvasTouchGestureDecided = false;
    canvasTouchIsScroll = false;
}

function handleTouchMove(e) {
    if (e.touches.length > 1) {
        return;
    }
    const touch = e.touches[0];
    if (!canvasTouchGestureDecided) {
        const dx = touch.clientX - canvasTouchStartX;
        const dy = touch.clientY - canvasTouchStartY;
        const adx = Math.abs(dx);
        const ady = Math.abs(dy);
        if (ady > CANVAS_TOUCH_SCROLL_THRESHOLD && ady > adx * 1.15) {
            canvasTouchGestureDecided = true;
            canvasTouchIsScroll = true;
            return;
        }
        if (adx > CANVAS_TOUCH_SCROLL_THRESHOLD || ady > CANVAS_TOUCH_SCROLL_THRESHOLD) {
            canvasTouchGestureDecided = true;
            canvasTouchIsScroll = false;
            e.preventDefault();
            const downEvt = new MouseEvent('mousedown', {
                bubbles: true,
                cancelable: true,
                clientX: canvasTouchStartX,
                clientY: canvasTouchStartY,
                view: window
            });
            canvas.dispatchEvent(downEvt);
            const moveEvt = new MouseEvent('mousemove', {
                bubbles: true,
                cancelable: true,
                clientX: touch.clientX,
                clientY: touch.clientY,
                view: window
            });
            canvas.dispatchEvent(moveEvt);
        }
        return;
    }
    if (canvasTouchIsScroll) {
        return;
    }
    e.preventDefault();
    const moveEvt = new MouseEvent('mousemove', {
        bubbles: true,
        cancelable: true,
        clientX: touch.clientX,
        clientY: touch.clientY,
        view: window
    });
    canvas.dispatchEvent(moveEvt);
}

function handleTouchEnd(e) {
    if (!canvasTouchIsScroll && canvasTouchGestureDecided && isDrawing) {
        const upEvt = new MouseEvent('mouseup', { bubbles: true, cancelable: true, view: window });
        canvas.dispatchEvent(upEvt);
    }
    stopDrawing();
    canvasTouchGestureDecided = false;
    canvasTouchIsScroll = false;
}

function changeCanvasTool() {
    currentTool = document.getElementById('canvasTool').value;
    console.log('🔧 Tool changed to:', currentTool);
}

function changeCanvasColor(color) {
    currentColor = color;
    console.log('🎨 Color changed to:', color);
    
    // Reset tool to pen if using eraser
    if (currentTool === 'eraser') {
        currentTool = 'pen';
        document.getElementById('canvasTool').value = 'pen';
    }
}

function changeCanvasSize() {
    currentSize = document.getElementById('canvasSize').value;
    document.getElementById('sizeLabel').textContent = currentSize;
}

function saveDrawingState() {
    // Save current drawing layer state to history
    if (drawingLayerCanvas) {
        const state = drawingLayerCtx.getImageData(0, 0, drawingLayerCanvas.width, drawingLayerCanvas.height);
        drawingHistory.push(state);
        
        // Limit history size to prevent memory issues
        if (drawingHistory.length > maxHistorySize) {
            drawingHistory.shift();
        }
        
        // Enable undo button
        updateUndoButton();
        
        console.log('💾 Drawing state saved. History length:', drawingHistory.length);
    }
}

function updateUndoButton() {
    const undoBtn = document.getElementById('undoCanvasBtn');
    if (undoBtn) {
        undoBtn.disabled = drawingHistory.length === 0;
        undoBtn.style.opacity = drawingHistory.length === 0 ? '0.5' : '1';
        undoBtn.style.cursor = drawingHistory.length === 0 ? 'not-allowed' : 'pointer';
    }
}

function undoCanvas() {
    if (drawingHistory.length === 0) {
        console.log('⚠️ No history to undo');
        return;
    }
    
    // Remove the current state
    drawingHistory.pop();
    
    // Clear the drawing layer
    if (drawingLayerCtx) {
        drawingLayerCtx.clearRect(0, 0, drawingLayerCanvas.width, drawingLayerCanvas.height);
    }
    
    // Restore the previous state if available
    if (drawingHistory.length > 0) {
        const previousState = drawingHistory[drawingHistory.length - 1];
        drawingLayerCtx.putImageData(previousState, 0, 0);
    }
    
    // Re-composite the canvas (background + drawings)
    if (canvasBackgroundImage) {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = 'white';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(canvasBackgroundImage, 0, 0);
    }
    ctx.globalCompositeOperation = 'source-over';
    ctx.drawImage(drawingLayerCanvas, 0, 0);
    
    // Update undo button state
    updateUndoButton();
    
    console.log('↩️ Undo performed. Remaining history:', drawingHistory.length);
}

function clearCanvas() {
    if (confirm('Er du sikker på at du vil rydde alle tegninger på canvas?')) {
        // Clear drawing layer
        if (drawingLayerCanvas && drawingLayerCtx) {
            drawingLayerCtx.clearRect(0, 0, drawingLayerCanvas.width, drawingLayerCanvas.height);
        }

        // Re-render content without drawings
        ctx.fillStyle = 'white';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        renderContentToCanvas();

        // Update background image
        canvasBackgroundImage = new Image();
        canvasBackgroundImage.src = canvas.toDataURL('image/png');

        // Update saved state
        savedCanvasState = canvas.toDataURL('image/png');
        
        // Clear history
        drawingHistory = [];
        updateUndoButton();

        console.log('🧹 Canvas cleared and background protected');
    }
}

function saveCanvasDrawing() {
    console.log('💾 Saving canvas drawing - trimming to content');
    
    // First, ensure canvas shows combined state (background + drawings)
    if (canvasBackgroundImage && drawingLayerCanvas) {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = 'white';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(canvasBackgroundImage, 0, 0);
        ctx.globalCompositeOperation = 'source-over';
        ctx.drawImage(drawingLayerCanvas, 0, 0);
    }
    
    // Get the actual content height (set during renderContentToCanvas)
    const contentHeight = window.canvasContentHeight || canvas.height;
    
    // Create a temporary canvas with trimmed size
    const trimmedCanvas = document.createElement('canvas');
    trimmedCanvas.width = canvas.width;
    trimmedCanvas.height = Math.min(contentHeight, canvas.height); // Don't exceed original
    
    const trimmedCtx = trimmedCanvas.getContext('2d');
    
    // Copy the content area from original canvas (trim bottom empty space)
    trimmedCtx.drawImage(
        canvas,
        0, 0, canvas.width, trimmedCanvas.height, // Source: from top to content height
        0, 0, trimmedCanvas.width, trimmedCanvas.height  // Destination: fit to new size
    );
    
    console.log(`📏 Original: ${canvas.height}px, Trimmed: ${trimmedCanvas.height}px`);
    
    // Convert trimmed canvas to blob
    trimmedCanvas.toBlob(function(blob) {
        canvasImageBlob = blob;
        
        // Create data URL for preview from trimmed canvas
        const dataUrl = trimmedCanvas.toDataURL('image/png');
        
        // Save the FULL canvas state for editing (not trimmed)
        savedCanvasState = canvas.toDataURL('image/png');
        
        // Store TRIMMED version for feedback
        document.getElementById('canvasImageData').value = dataUrl;
        
        // Show preview
        document.getElementById('canvasPreviewImage').src = dataUrl;
        document.getElementById('canvasPreview').style.display = 'block';
        
        // Update button states
        document.getElementById('toggleCanvasBtn').innerHTML = '<i class="fas fa-pen"></i> Rediger Tegning';
        document.getElementById('saveCanvasBtn').style.display = 'none';
        
        // Close modal
        closeCanvasModal();
        
        console.log('✅ Canvas saved (trimmed) and full state preserved for editing');
        alert('✅ Tegning gemt! Du kan fortsætte redigering ved at klikke "Rediger Tegning".');
    }, 'image/png');
}

function clearCanvasDrawing() {
    if (confirm('Er du sikker på at du vil slette tegningen? Dette vil fjerne alle dine markeringer.')) {
        canvasImageBlob = null;
        savedCanvasState = null; // Clear saved state
        canvasInitialized = false; // Reset initialization flag
        drawingHistory = []; // Clear undo history
        updateUndoButton();
        document.getElementById('canvasImageData').value = '';
        document.getElementById('canvasPreview').style.display = 'none';
        document.getElementById('toggleCanvasBtn').innerHTML = '<i class="fas fa-pen"></i> Start Tegning';
        console.log('🗑️ Canvas drawing and state cleared');
        alert('Tegning slettet. Næste gang du åbner canvas vil det være tomt.');
    }
}

function closeCanvasModal() {
    // Save current canvas state before closing
    if (canvas) {
        savedCanvasState = canvas.toDataURL('image/png');
        console.log('💾 Canvas state saved for later');
    }
    
    // Sync audio position back to main player
    if (canvasAudio && globalStudentAudio) {
        globalStudentAudio.currentTime = canvasAudio.currentTime;
        
        // Stop canvas audio
        canvasAudio.pause();
        canvasAudio = null;
    }
    
    document.getElementById('canvasModal').style.display = 'none';
    document.body.style.overflow = 'auto';
    isDrawing = false;
    
    console.log('🎨 Canvas modal closed, state saved, audio synced');
}

function toggleDrawingTools() {
    const panel = document.getElementById('drawingToolsPanel');
    const toggleBtn = document.getElementById('toggleToolsBtn');
    const audioPlayer = document.getElementById('canvasAudioPlayer');
    
    // Check current visibility
    const isHidden = panel.getAttribute('data-hidden') === 'true';
    
    if (isHidden) {
        // Show panel - hide audio player
        panel.setAttribute('data-hidden', 'false');
        panel.style.cssText = panel.style.cssText.replace(/display:\s*none\s*!important;?/gi, '') + 'display: block !important;';
        toggleBtn.classList.add('tools-open');
        if (audioPlayer) {
            audioPlayer.style.cssText = audioPlayer.style.cssText.replace(/display:\s*block\s*!important;?/gi, '') + 'display: none !important;';
        }
        console.log('📱 Tools panel shown, audio player hidden');
    } else {
        // Hide panel - show audio player
        panel.setAttribute('data-hidden', 'true');
        panel.style.cssText = panel.style.cssText.replace(/display:\s*block\s*!important;?/gi, '') + 'display: none !important;';
        toggleBtn.classList.remove('tools-open');
        if (audioPlayer) {
            audioPlayer.style.cssText = audioPlayer.style.cssText.replace(/display:\s*none\s*!important;?/gi, '') + 'display: block !important;';
        }
        console.log('📱 Tools panel hidden, audio player shown');
    }
}

// Auto-hide tools on mobile when canvas modal opens
document.addEventListener('DOMContentLoaded', function() {
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.attributeName === 'style') {
                const canvasModal = document.getElementById('canvasModal');
                if (canvasModal && canvasModal.style.display === 'block') {
                    // Canvas opened
                    if (window.innerWidth <= 768) {
                        const panel = document.getElementById('drawingToolsPanel');
                        if (panel) {
                            panel.classList.add('hidden-mobile');
                        }
                    }
                }
            }
        });
    });
    
    const canvasModal = document.getElementById('canvasModal');
    if (canvasModal) {
        observer.observe(canvasModal, { attributes: true });
    }
});

console.log('✅ Canvas drawing system initialized');
</script>
