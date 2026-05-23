<?php
/**
 * view_homework inline styles partial.
 *
 * Holds the giant <style> block from the original view_homework.php.
 * Kept inline (rather than as a static .css) because of one PHP-driven
 * flex-width rule (.homework_text). Future cleanup: extract static parts
 * to .css and use a class-based dynamic switch.
 */
?>
<style>
/* Include theme colors */
@import url('../assets/css/theme-colors.css');
@import url('../assets/css/celebration-modal.css');

/* Modern Page Layout - Teacher Theme */
body.homework-view {
    background: var(--teacher-bg-main);
    min-height: 100vh;
}

body:not(.homework-view) {
    background: var(--teacher-bg-main);
}

.modern-homework-container {
    max-width: 100%;
    width: 100%;
    margin: 0;
    padding: 1rem;
}

/* Modern Header Card */
.homework-header-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.homework-title {
    font-size: 2rem;
    font-weight: 700;
    color: #2c3e50;
    margin-bottom: 1rem;
    text-align: center;
}

.homework-meta-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-top: 1.5rem;
}

.meta-badge {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0.75rem 1rem;
    border-radius: 15px;
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    border: 1px solid #dee2e6;
}

.meta-badge i {
    margin-right: 0.5rem;
    color: #667eea;
}

.meta-badge strong {
    color: #2c3e50;
}

.meta-badge span {
    color: #6c757d;
    margin-left: 0.5rem;
}

/* Modern Content Card */
.homework-content-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 1.5rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    margin-bottom: 1rem;
    width: 100%;
    max-width: 100%;
}

.homework-content-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--teacher-gradient-main);
    border-radius: 20px 20px 0 0;
}

.amiri-quran-regular {
 /* font-family: "Amiri Quran", serif; */
  font-weight: 400;
  font-style: normal;
  font-size: 24px;
 /* font-family: 'kfgqpc uthmanic script hafs'; */
}
.homework_text {
    /* Removed black border for clean, minimal design */
    padding: 10px; /* Padding around the text */
    display: block; /* Ensures the span behaves like a block-level element */
    flex: 1; /* Grow to fill available space */
    white-space: normal; /* Wrap text within the span */
    
}
.rtl{
    direction: rtl;
}

@font-face {
  font-family: 'kfgqpc uthmanic script hafs';
  src: url('assets/fonts/KFGQPC_Uthmanic_Script_HAFS.otf') format('opentype');
}

@font-face {
font-family: "hafs";
src: url('assets/fonts/hafs/hafs.eot');
src: url('assets/fonts/hafs/hafs.woff2') format('woff2'),
url('assets/fonts/hafs/hafs.woff') format('woff'),
url('assets/fonts/hafs/hafs.otf') format('opentype');
}


.user_button_1{
    border-radius: 10px;
    font-size: 14px;
    background: rgba(15,183,255,0.54);
    font-family: 'Noto Sans Inscriptional Pahlavi', sans-serif;
    font-weight: bold;
    width: 80px;
    border-width: 0px;
    margin-right: 3%;
    color: rgb(0,0,0);
    margin-left: 3%;
    text-align: center;
    padding-right: 7px;
    padding-left: 5px;
    height: 46.5px;
}

.user_button_2{
    border-radius: 10px;
    background: rgb(230,231,232);
    font-weight: bold;
    border-width: 0px;
    color: rgb(0,0,0);
    height: 46.5px;
    margin: 0px 15px;
}

.user_button_3{
    border-radius: 10px;
    background: rgb(241,24,24);
    font-weight: bold;
    border-width: 0px;
    height: 46.5px;
    color: rgb(0,0,0);
    margin: 0px 15px;

}

.user_button_4{
    border-radius: 10px;
    font-weight: bold;
    background: rgb(18,188,35);
    border-width: 0px;
    height: 46.5px;
    color: rgb(0,0,0);
    margin: 0px 15px;

}

.user_button_5{
    border-radius: 10px;
   /* background: rgb(230, 231, 232); */
    font-weight: bold;
    border-width: 0px;
   /* color: rgb(0, 0, 0); */
    height: 46.5px;
    margin: 0px 15px;
}

.audio-controls{
    text-align:center;
}

@media (max-width: 991px) {
    .audio-controls-span  {
        display:none;
    }
}
@media (max-width: 518px) {
    .audio-controls-span-top  {
        display:none;
    }
}

#homework-completed{
    color: green;
    font-weight: 700;
    font-size: larger;
    display:none;
}




.explanatory-box {
            display: inline-flex;
            margin-bottom: 10px;
            width: 11%;
        }
        .color-box {
            /* width: 30px;
            height: 30px;
            margin-right: 10px; */ 
            font-size: 32px;
            width: 30px;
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


.homework_text{
    .this_is_not_empty{
        display: block;
    }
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

/* Mushaf-style animations and styling */
@keyframes mushafPulse {
    0% { 
        box-shadow: 0 0 15px rgba(212,175,55,0.6), inset 0 1px 3px rgba(255,255,255,0.3);
        transform: scale(1.05);
    }
    50% { 
        box-shadow: 0 0 25px rgba(212,175,55,0.8), inset 0 1px 3px rgba(255,255,255,0.5);
        transform: scale(1.08);
    }
    100% { 
        box-shadow: 0 0 15px rgba(212,175,55,0.6), inset 0 1px 3px rgba(255,255,255,0.3);
        transform: scale(1.05);
    }
}

/* Additional Mushaf styling improvements */
.mushaf-container {
    font-feature-settings: "liga" 1, "dlig" 1, "calt" 1;
}

.mushaf-ayah {
    word-spacing: 0.1em;
    letter-spacing: 0.02em;
    border: none !important;
}

/* Mushaf font size integration with slider */
.quran-font-adjustable {
    /* Font size will be controlled by the slider JavaScript */
}

/* Audio timer styling - make the box smaller */
#studentHomeworkRecorderTimer,
#ayahPlayerAudioTimer {
    font-size: 14px;
    font-weight: normal;
    color: #666;
    background: rgba(0,0,0,0.05);
    padding: 4px 8px;
    border-radius: 4px;
    display: inline-block;
    margin: 5px;
    border: 1px solid rgba(0,0,0,0.1);
}


/* Compact Audio Control Bar - Modern Design */
.audio-control-bar {
    position: fixed;
    bottom: 20px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 999;
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(10px);
    border-radius: 30px;
    box-shadow: 0 8px 32px rgba(102, 126, 234, 0.25);
    padding: 12px 16px;
    display: flex;
    align-items: center;
    gap: 16px;
    min-width: 350px;
    max-width: 500px;
    border: 2px solid rgba(102, 126, 234, 0.2);
    opacity: 1;
    visibility: visible;
}

.audio-control-btn {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
    font-size: 20px;
}

.audio-control-cancel {
    background: #6c757d;
    color: white;
}

.audio-control-cancel:hover {
    background: #5a6268;
    transform: scale(1.1);
}

.audio-control-cancel:disabled {
    background: #6c757d;
    color: #adb5bd;
    cursor: not-allowed;
    opacity: 0.4;
}

.audio-control-cancel:disabled:hover {
    background: #6c757d;
    transform: scale(1);
}

.audio-control-confirm {
    background: #20c997;
    color: white;
}

.audio-control-confirm:hover {
    background: #1aa179;
    transform: scale(1.1);
}

.audio-control-confirm:disabled {
    background: #6c757d;
    color: #adb5bd;
    cursor: not-allowed;
    opacity: 0.6;
}

.audio-control-confirm:disabled:hover {
    background: #6c757d;
    transform: scale(1);
}

.audio-control-center {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--teacher-gradient-main);
    border-radius: 25px;
    padding: 12px 20px;
    gap: 16px;
    cursor: pointer;
    transition: all 0.3s ease;
    user-select: none;
    -webkit-user-select: none;
    -moz-user-select: none;
    -ms-user-select: none;
}

.audio-control-center:hover {
    background: linear-gradient(135deg, #5568d3, #653a8b);
    transform: scale(1.02);
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
}

.audio-control-center:active {
    transform: scale(0.98);
}

/* Default state - ALWAYS show with blue background */
.audio-control-bar .audio-control-center {
    background: #667eea; /* Purple-blue gradient color */
}

.audio-control-bar .audio-control-center:hover {
    background: #5568d3;
    transform: scale(1.02);
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
}

.audio-control-bar .audio-control-center.recording {
    background: #ff6b6b;
}

.audio-control-bar .audio-control-center.recording:hover {
    background: #e55555;
    transform: scale(1.02);
    box-shadow: 0 4px 12px rgba(255, 107, 107, 0.3);
}

.audio-control-bar .audio-control-center.paused {
    background: #007bff;
}

.audio-control-bar .audio-control-center.paused:hover {
    background: #0056b3;
    transform: scale(1.02);
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
}

/* Recording paused state - orange color */
.audio-control-bar .audio-control-center.recording-paused {
    background: #fd7e14;
}

.audio-control-bar .audio-control-center.recording-paused:hover {
    background: #e8590c;
    transform: scale(1.02);
    box-shadow: 0 4px 12px rgba(253, 126, 20, 0.3);
}

/* Mobile modal fixes */
@media (max-width: 768px) {
    .modal-dialog {
        margin: 0.5rem;
        max-height: calc(100vh - 1rem);
        max-height: calc(var(--vh, 1vh) * 100 - 1rem);
    }
    
    .modal-dialog-scrollable {
        max-height: calc(100vh - 1rem);
        max-height: calc(var(--vh, 1vh) * 100 - 1rem);
    }
    
    .modal-dialog-scrollable .modal-content {
        max-height: calc(100vh - 1rem);
        max-height: calc(var(--vh, 1vh) * 100 - 1rem);
    }
    
    .modal-body {
        max-height: calc(100vh - 200px);
        max-height: calc(var(--vh, 1vh) * 100 - 200px);
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
        padding: 1rem 0.75rem;
    }
    
    .modal-header {
        padding: 0.75rem;
        border-bottom: 1px solid #dee2e6;
    }
    
    .modal-title {
        font-size: 1.1rem;
    }
    
    /* Feedback modal specific mobile styles */
    .modal#existingFeedbackModal {
        z-index: 1055;
    }
    
    .modal#existingFeedbackModal.show {
        display: block;
    }
    
    #existingFeedbackModal .modal-dialog {
        z-index: 1056;
        position: relative;
    }
    
    #existingFeedbackModal .modal-body {
        padding: 1rem 0.75rem;
    }
    
    #existingFeedbackModal .list-group-item {
        padding: 0.75rem;
        margin-bottom: 0.5rem;
    }
    
    #existingFeedbackModal .list-group-item h5 {
        font-size: 1rem;
    }
    
    #existingFeedbackModal .list-group-item p {
        font-size: 0.9rem;
        line-height: 1.5;
    }
    
    #existingFeedbackModal .modal-footer {
        padding: 0.75rem;
        flex-direction: column;
        gap: 0.5rem;
    }
    
    #existingFeedbackModal .modal-footer .btn {
        width: 100%;
        margin: 0;
    }
    
    /* Main homework layout improvements */
    .homework-content-card {
        margin: 0 !important;
        padding: 8px !important;
        border-radius: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
    }
    
    .modern-homework-container {
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
    }
    
    .container {
        padding-left: 0 !important;
        padding-right: 0 !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
    }
    
    /* Header improvements */
    .homework-header {
        padding: 1rem 0.5rem;
    }
    
    .homework-title {
        font-size: 1.25rem;
        line-height: 1.3;
        margin-bottom: 0.5rem;
    }
    
    /* Meta badges responsive */
    .meta-badges {
        flex-direction: column;
        gap: 0.5rem;
        align-items: stretch;
    }
    
    .meta-badge {
        padding: 0.5rem;
        font-size: 0.9rem;
        text-align: center;
    }
    
    /* Intention reminder mobile */
    .col[style*="text-align: center"] > div {
        margin: 0.5rem 0;
        padding: 1rem;
        font-size: 0.9rem;
    }
    
    /* Arabic text improvements */
    .mushaf-content {
        padding: 1rem 0.5rem;
    }
    
    .mushaf-text-area {
        padding: 1rem 0.75rem !important;
        font-size: 20px !important;
        line-height: 2.5 !important;
    }
    
    /* Control buttons mobile */
    .range-header {
        flex-direction: column;
        gap: 0.75rem;
        align-items: stretch;
    }
    
    .range-title {
        text-align: center;
        font-size: 1rem;
    }
    
    /* Qari selector and controls */
    .range-header > div[style*="display: flex"] {
        justify-content: center;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    .range-header select,
    .range-header button {
        font-size: 0.85rem;
        padding: 0.5rem 0.75rem;
    }
    
    /* Ayah range containers */
    .ayah-range-container {
        width: 100%;
        max-width: 100%;
        margin-bottom: 1rem;
        padding: 1rem;
    }
    
    /* Audio hint */
    .audio-hint {
        font-size: 0.8rem;
        text-align: center;
        margin-top: 0.5rem;
    }
    
    /* Homework meta grid mobile */
    .homework-meta-grid {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }
    
    /* Modern homework container mobile */
    .modern-homework-container {
        padding: 0.5rem;
    }
    
    /* Better spacing for content */
    .homework-content-container {
        margin-top: 1rem !important;
    }
    
    /* Improve button spacing */
    .btn {
        margin: 0.25rem;
        font-size: 0.9rem;
    }
    
    /* Status messages mobile */
    .text-center[id="homework-completed"] {
        font-size: 0.9rem;
        padding: 0.5rem;
        margin: 0.5rem 0;
    }
    
    /* Submission history container mobile */
    .submission-history-container {
        padding: 0.5rem;
        margin: 0.5rem 0;
    }
    
    /* Submission history button mobile - improved */
    .submission-history-container .submission-history-btn,
    .submission-history-container .btn[data-bs-target="#modal1"] {
        width: 100%;
        max-width: 100%;
        padding: 1.125rem 1.25rem;
        font-size: 1rem;
        font-weight: 700;
        border-radius: 15px;
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        border: none;
        color: white;
        box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
        min-height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
        margin: 0.5rem 0;
        transition: all 0.3s ease;
    }
    
    .submission-history-container .submission-history-btn:hover,
    .submission-history-container .submission-history-btn:active {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(40, 167, 69, 0.5);
        background: linear-gradient(135deg, #20c997 0%, #28a745 100%);
    }
    
    .submission-history-container .submission-history-btn i {
        font-size: 1.2rem;
    }
}

.audio-control-bar .audio-control-center.playback {
    background: #28a745;
}

/* Homework Approved Box - Responsive Design */
.homework-approved-box {
    position: fixed;
    bottom: 20px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 1055; /* Higher than modal backdrop (1050) but lower than modal (1055) */
    max-width: 500px;
    width: calc(100% - 2rem);
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 2rem;
    box-shadow: 0 8px 32px rgba(102, 126, 234, 0.25);
    border: 2px solid rgba(40, 167, 69, 0.3);
    pointer-events: auto; /* Ensure it's clickable */
}

/* Hide approval box when modal is open */
body.modal-open .homework-approved-box {
    display: none;
}

.approval-icon {
    font-size: 3rem;
    color: #28a745;
    margin-bottom: 1rem;
    display: block;
}

.approval-title {
    color: #2c3e50;
    font-weight: 700;
    margin-bottom: 0.5rem;
    font-size: 1.25rem;
}

.approval-message {
    color: #6c757d;
    margin-bottom: 1rem;
    font-size: 0.95rem;
    line-height: 1.5;
}

.approval-btn {
    width: 100%;
    max-width: 100%;
    padding: 0.875rem 1.5rem;
    font-size: 1rem;
    font-weight: 600;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    margin-top: 0.5rem;
}

.approval-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 16px rgba(0, 123, 255, 0.4);
}

/* Tablet and medium screens */
@media (max-width: 991px) and (min-width: 769px) {
    .homework-approved-box {
        max-width: 450px;
        padding: 1.75rem;
    }
    
    .approval-icon {
        font-size: 2.75rem;
    }
    
    .approval-title {
        font-size: 1.2rem;
    }
    
    .approval-message {
        font-size: 0.95rem;
    }
    
    .approval-btn {
        padding: 1rem 1.5rem;
        font-size: 1rem;
    }
}

.audio-control-bar .audio-control-center.playback:hover {
    background: #218838;
    transform: scale(1.02);
    box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
}

/* Upload Confirmation Modal Styles */
#uploadConfirmationModal .modal-content {
    border-radius: 20px;
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
    border: none;
    overflow: hidden;
}

#uploadConfirmationModal .modal-header {
    background: linear-gradient(135deg, #28a745 0%, #218838 100%);
    color: white;
    border-bottom: none;
    border-radius: 20px 20px 0 0;
    padding: 1.5rem 2rem;
}

#uploadConfirmationModal .modal-header .modal-title {
    font-weight: 600;
    font-size: 1.25rem;
    color: white;
    margin: 0;
}

#uploadConfirmationModal .modal-header .btn-close {
    filter: invert(1) grayscale(100%) brightness(200%);
    opacity: 0.9;
    transition: opacity 0.2s ease;
}

#uploadConfirmationModal .modal-header .btn-close:hover {
    opacity: 1;
    transform: scale(1.1);
}

#uploadConfirmationModal .modal-body {
    padding: 2.5rem 2rem;
    background: #ffffff;
}

#uploadConfirmationModal .modal-body p {
    font-size: 1.1rem;
    color: #333;
    font-weight: 500;
}

#uploadConfirmationModal .audio-player-container {
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    border-radius: 12px;
    padding: 1.5rem;
    border: 2px solid #e0e6ed;
    box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.05);
}

#uploadConfirmationModal .recording-info {
    font-size: 0.95rem;
    color: #6c757d;
    font-weight: 500;
}

#uploadConfirmationModal .recording-info .text-success {
    color: #28a745 !important;
}

#uploadConfirmationModal .modal-footer {
    border-top: 1px solid #e9ecef;
    padding: 1.5rem 2rem;
    background: #f8f9fa;
    border-radius: 0 0 20px 20px;
}

#uploadConfirmationModal .btn {
    min-width: 140px;
    margin: 0 0.5rem;
    padding: 0.75rem 1.5rem;
    font-weight: 600;
    border-radius: 10px;
    transition: all 0.3s ease;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
}

#uploadConfirmationModal .btn-primary {
    background: linear-gradient(135deg, #28a745 0%, #218838 100%);
    border: none;
    color: white;
}

#uploadConfirmationModal .btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(40, 167, 69, 0.4);
}

#uploadConfirmationModal .btn-secondary {
    background: #6c757d;
    border: none;
    color: white;
}

#uploadConfirmationModal .btn-secondary:hover {
    background: #5a6268;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(108, 117, 125, 0.3);
}

.audio-control-bar .audio-control-play {
    background: none;
    border: none;
    color: white;
    cursor: pointer;
    font-size: 22px;
    padding: 6px;
    border-radius: 6px;
    transition: background 0.2s ease;
    pointer-events: none; /* Prevent the inner button from interfering with parent clicks */
    display: flex;
    align-items: center;
    justify-content: center;
}

.audio-control-bar .audio-control-play i {
    color: white;
    display: block;
}

.audio-control-bar .audio-control-play:hover {
    background: rgba(255, 255, 255, 0.2);
}

.audio-control-bar .audio-control-separator {
    width: 1px;
    height: 20px;
    background: rgba(255, 255, 255, 0.5);
}

.audio-control-bar .audio-control-timer {
    color: white;
    font-size: 18px;
    font-weight: 600;
    font-family: 'Courier New', monospace;
    text-shadow: 0 1px 2px rgba(0,0,0,0.3);
    min-width: 50px;
    text-align: center;
}

/* Ensure icon is always visible */
.audio-control-bar #audioControlIcon {
    color: white;
    display: inline-block;
    font-size: 22px;
}

/* Ensure the play button (user_button_8) is always visible */
.audio-control-bar #user_button_8 {
    display: flex;
    align-items: center;
    justify-content: center;
    visibility: visible;
    opacity: 1;
}

.fab-menu-item {
    display: flex;
    align-items: center;
    padding: 12px 16px;
    border-radius: 8px;
    cursor: pointer;
    transition: background-color 0.2s ease;
    margin-bottom: 5px;
    border: none;
    background: none;
    width: 100%;
    text-align: left;
    font-size: 14px;
    color: #333;
}

.fab-menu-item:hover {
    background-color: #f8f9fa;
}

.fab-menu-item:last-child {
    margin-bottom: 0;
}

.fab-menu-item i {
    margin-right: 12px;
    width: 20px;
    text-align: center;
}

.fab-menu-item.recording {
    color: #dc3545;
}

.fab-menu-item.disabled {
    color: #6c757d;
    cursor: not-allowed;
}

.fab-menu-item.disabled:hover {
    background-color: transparent;
}

/* Make top_title smaller */
body .top_title {
    background: #e9f1fa;
    height: 80px;
    padding: 10px 0;
}

/* Make the blue background div smaller */
body > div[style*="background: #e9f1fa"] {
    height: 80px;
    padding: 10px 0;
}

/* Responsive design for smaller screens */
@media (max-width: 768px) {
    .homework-content-card .mushaf-container {
        max-width: 95%;
        margin: 15px auto;
        padding: 15px;
    }
    
    .homework-content-card .mushaf-content {
        padding: 20px 15px 30px;
    }
    
    .homework-content-card .mushaf-text-area {
        padding: 20px 15px;
        min-height: 300px;
        line-height: 2.8;
    }
    
    .homework-content-card .mushaf-ayah {
        padding: 8px 10px;
        margin: 0 3px 12px;
        word-spacing: 0.12em;
        letter-spacing: 0.04em;
        font-size: 20px;
        display: block;
        text-align: center;
    }
    
    .homework-content-card .page-title {
        font-size: 20px;
        margin-bottom: 20px;
    }
    
    .homework-content-card .mushaf-header {
        padding: 25px 20px 20px;
    }
    
    /* Better spacing for ayah range containers */
    .homework-content-card .ayah-range-container {
        width: 100%;
        max-width: 100%;
        margin-bottom: 20px;
        padding: 15px;
        border-radius: 12px;
    }
    
    .homework-content-card .range-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 15px;
    }
    
    .homework-content-card .ayah-verse {
        margin-bottom: 15px;
        padding: 15px;
        border-radius: 8px;
        font-size: 18px;
        line-height: 2.8;
    }
    
    /* Improve button spacing and touch targets */
    .homework-content-card .range-header button {
        margin: 5px 3px;
        padding: 10px 15px;
        font-size: 13px;
        min-height: 40px;
        min-width: 40px;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
    }
    
    /* Better touch targets for zoom buttons */
    .homework-content-card button[onclick*="zoom"] {
        min-height: 50px;
        min-width: 50px;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
        padding: 12px;
        border-radius: 12px;
        background: #6c757d;
        color: white;
        border: none;
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 5px;
        transition: all 0.2s ease;
    }
    
    .homework-content-card button[onclick*="zoom"]:active {
        transform: scale(0.95);
        box-shadow: 0 1px 4px rgba(0,0,0,0.1);
    }
    
    .homework-content-card button[onclick*="zoom"] i {
        font-size: 20px;
    }
    
    .homework-content-card #zoomLevel,
    .homework-content-card #zoomLevelAyah {
        font-size: 16px;
        font-weight: 600;
        color: #6c757d;
        min-width: 60px;
        text-align: center;
        padding: 8px;
        background: #f8f9fa;
        border-radius: 8px;
        margin: 0 10px;
    }
    
    /* Better spacing for zoom controls */
    .homework-content-card .range-header > div:last-child {
        margin-top: 10px;
    }
    
    /* Mobile-first styles for Mushaf view */
    .homework-content-card .mushaf-text-area {
        direction: rtl;
        text-align: justify;
        padding: 15px 10px;
        font-family: "Amiri Quran", serif;
        font-size: 22px;
        line-height: 2;
        color: #1a1a1a;
        position: relative;
        width: 100%;
        box-sizing: border-box;
        overflow-wrap: break-word;
    }

    .homework-content-card .mushaf-ayah {
        display: inline-block;
        padding: 0 2px;
        position: relative;
        font-size: 22px;
        line-height: 2;
    }

    .homework-content-card .ayah-logo-inline {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        margin: 0 2px;
        vertical-align: middle;
        position: relative;
    }

    /* Mobile-first container styles */
    .homework-content-card .mushaf-container {
        width: 100%;
        max-width: 100%;
        margin: 0 auto;
        box-sizing: border-box;
        overflow: hidden;
        padding: 10px;
    }
    
    /* Responsive adjustments */
    @media screen and (max-width: 768px) {
        /* Mushaf view adjustments for tablets */
        .homework-content-card .mushaf-text-area {
            padding: 10px 5px;
            font-size: 20px;
            line-height: 1.8;
        }
        
        .homework-content-card .mushaf-ayah {
            font-size: 20px;
            padding: 0 1px;
        }
        
        .homework-content-card .ayah-logo-inline {
            width: 20px;
            height: 20px;
            margin: 0 1px;
        }
        
        /* Page number and controls */
        .homework-content-card .mushaf-header {
            padding: 10px 5px;
            font-size: 14px;
        }
        
        .homework-content-card .page-controls {
            padding: 5px;
        }
        
        .homework-content-card .mushaf-container {
            padding: 5px;
            margin: 0;
            border-radius: 0;
        }
        
        .homework-content-card .ayah-verse {
            padding: 10px 5px;
            margin: 5px 0;
        }
        
        /* Adjust font sizes for mobile */
        .homework-content-card .amiri-quran-regular,
        .homework-content-card .quran-font-adjustable,
        .homework-content-card .mushaf-ayah,
        .homework-content-card .ayah-verse {
            font-size: 22px;
            line-height: 1.8;
        }
        
        /* Better touch targets */
        .homework-content-card button {
            min-width: 44px;
            min-height: 44px;
        }
    }
    
    /* Small phones */
    @media screen and (max-width: 375px) {
        /* Mushaf view adjustments for small phones */
        .homework-content-card .mushaf-text-area {
            padding: 8px 2px;
            font-size: 18px;
            line-height: 1.6;
        }
        
        .homework-content-card .mushaf-ayah {
            font-size: 18px;
            padding: 0;
        }
        
        .homework-content-card .ayah-logo-inline {
            width: 18px;
            height: 18px;
            margin: 0 1px;
        }
        
        /* Minimize decorative elements */
        .homework-content-card .mushaf-border-decoration {
            display: none;
        }
        
        /* Compact header */
        .homework-content-card .mushaf-header {
            padding: 5px;
            font-size: 12px;
        }
        
        .homework-content-card .mushaf-container {
            padding: 2px;
        }
        
        .homework-content-card .amiri-quran-regular,
        .homework-content-card .quran-font-adjustable,
        .homework-content-card .mushaf-ayah,
        .homework-content-card .ayah-verse {
            font-size: 20px;
        }
    }

    .homework-content-card .single-verse-container {
        width: 100%;
        box-sizing: border-box;
        overflow: hidden;
        padding: 15px;
        margin-bottom: 15px;
    }

    /* Arabic text container styles */
    .homework-content-card .verse-text {
        width: match-parent;
        overflow: hidden;
        box-sizing: border-box;
        background-color: white;
    }

    /* Ensure Arabic text elements can grow but containers stay fixed */
    .homework-content-card .amiri-quran-regular,
    .homework-content-card .quran-font-adjustable,
    .homework-content-card .mushaf-ayah,
    .homework-content-card .ayah-verse {
        width: 100%;
        max-width: 100%;
        overflow-wrap: break-word;
        word-break: keep-all;
        box-sizing: border-box;
        display: block;
    }
    
    /* More spacing between multiple ayahs */
    .homework-content-card .multiple-ayahs-container {
        margin-top: 20px;
    }
    
    /* Improve overall spacing */
    .homework-content-card .container-fluid {
        padding: 10px;
    }
    
    /* Better spacing for action buttons */
    .homework-content-card .action-buttons {
        margin: 15px 0;
        padding: 10px;
    }
    
    /* Improve text readability */
    .homework-content-card .homework_text {
        font-size: 18px;
        line-height: 2.5;
        padding: 12px;
    }
    
    /* Make audio timer box smaller on mobile */
    .audio-control-bar #studentHomeworkRecorderTimer {
        font-size: 12px;
        padding: 3px 6px;
        margin: 3px;
        border-radius: 3px;
    }
    
    /* Make top_title even smaller on mobile */
    .top_title {
        height: 60px;
        padding: 5px 0;
    }
    
    /* Make the blue background div smaller on mobile */
    body > div[style*="background: #e9f1fa"] {
        height: 60px;
        padding: 5px 0;
    }
    
    
    /* Audio Control Bar Mobile */
    .audio-control-bar {
        bottom: 10px;
        left: 10px;
        right: 10px;
        transform: none;
        min-width: auto;
        max-width: none;
        padding: 10px 14px;
        gap: 12px;
    }
    
    .audio-control-btn {
        width: 44px;
        height: 44px;
        font-size: 18px;
    }
    
    .audio-control-center {
        padding: 10px 16px;
        gap: 12px;
    }
    
    .audio-control-play {
        font-size: 20px;
    }
    
    .audio-control-timer {
        font-size: 16px;
    }
    
    /* Modern homework container mobile */
    .modern-homework-container {
        padding: 0.75rem;
    }
    
    .homework-header-card {
        padding: 1rem 0.75rem;
        border-radius: 12px;
        margin-bottom: 1rem;
    }
    
    .homework-title {
        font-size: 1.5rem;
    }
    
    .homework-title i {
        display: block;
        margin-bottom: 0.5rem;
        margin-right: 0 !important;
    }
    
    .homework-meta-grid {
        grid-template-columns: 1fr;
        gap: 0.5rem;
    }
    
    .meta-badge {
        padding: 0.5rem 0.75rem;
        font-size: 0.85rem;
    }
    
    .homework-content-card {
        padding: 0.75rem;
        border-radius: 12px;
        margin-bottom: 1rem;
    }
    
    /* Mushaf container mobile */
    .homework-content-card .mushaf-main-container {
        margin-top: 0;
        margin-bottom: 0;
    }
    
    .homework-content-card .mushaf-container {
        padding: 10px;
    }
    
    .homework-content-card .mushaf-text-area {
        padding: 15px 10px;
        min-height: 300px;
    }
    
    /* Zoom controls mobile */
    .homework-content-card .zoom-controls {
        right: 5px;
        top: 5px;
    }
    
    .homework-content-card .zoom-btn {
        width: 35px;
        height: 35px;
        font-size: 14px;
    }
    
    /* Approved message mobile */
    @media (max-width: 768px) {
        .homework-approved-box {
            bottom: 10px;
            left: 10px;
            right: 10px;
            transform: none;
            max-width: none;
            width: calc(100% - 20px);
            padding: 1.5rem 1rem;
            padding-bottom: calc(1.5rem + env(safe-area-inset-bottom, 20px));
            border-radius: 15px;
        }
        
        .homework-approved-box .approval-icon {
            font-size: 2.5rem;
            margin-bottom: 0.75rem;
        }
        
        .homework-approved-box .approval-title {
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }
        
        .homework-approved-box .approval-message {
            font-size: 0.9rem;
            margin-bottom: 1rem;
            line-height: 1.4;
        }
        
        /* Submission history button inside approval box - mobile */
        .homework-approved-box .approval-btn {
            width: 100%;
            max-width: 100%;
            padding: 1rem 1.25rem;
            font-size: 0.95rem;
            min-height: 48px;
            margin-top: 0.5rem;
        }
    }
    
    /* Remove old selectors - using new class-based approach */
}

@media (max-width: 480px) {
    .homework-title {
        font-size: 1.1rem;
    }
    
    .meta-badge {
        font-size: 0.8rem;
        padding: 0.4rem 0.6rem;
    }
    
    .meta-badge strong {
        display: block;
        margin-bottom: 0.25rem;
    }
    
    .mushaf-text-area {
        font-size: 18px !important;
        line-height: 2.2 !important;
        padding: 0.75rem 0.5rem !important;
    }
    
    /* Smaller controls for small screens */
    .range-header select,
    .range-header button {
        font-size: 0.8rem;
        padding: 0.4rem 0.6rem;
        min-height: 36px;
    }
    
    /* Ayah containers more compact */
    .ayah-range-container {
        width: match-parent;
        max-width: 100%;
        padding: 0.75rem;
        margin-bottom: 0.75rem;
    }
    
    /* Intention reminder smaller */
    .col[style*="text-align: center"] > div {
        padding: 0.75rem;
        font-size: 0.85rem;
        margin: 0.25rem 0;
    }
    
    /* Audio control bar adjustments */
    .audio-control-bar {
        bottom: 5px;
        left: 5px;
        right: 5px;
        padding: 0.5rem;
    }
    
    .audio-control-center {
        width: 45px;
        height: 45px;
    }
    
    /* Submission history container small screens */
    .submission-history-container {
        padding: 0.4rem;
        margin: 0.4rem 0;
    }
    
    /* Submission history button mobile optimized - small screens */
    .submission-history-container .submission-history-btn,
    .submission-history-container .btn[data-bs-target="#modal1"] {
        width: 100%;
        max-width: 100%;
        padding: 1.25rem 1rem;
        font-size: 0.95rem;
        font-weight: 700;
        border-radius: 15px;
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        border: none;
        color: white;
        box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
        min-height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.6rem;
        margin: 0.4rem 0;
        transition: all 0.3s ease;
    }
    
    /* Submission history button inside approval box - small screens */
    .homework-approved-box .approval-btn {
        padding: 1.125rem 1rem;
        font-size: 0.95rem;
        min-height: 56px;
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        border: none;
    }
    
    .homework-approved-box {
        padding: 1.25rem 0.875rem;
        padding-bottom: calc(1.25rem + env(safe-area-inset-bottom, 20px));
        border-radius: 12px;
    }
    
    .homework-approved-box .approval-icon {
        font-size: 2rem;
        margin-bottom: 0.5rem;
    }
    
    .homework-approved-box .approval-title {
        font-size: 1rem;
        margin-bottom: 0.4rem;
    }
    
    .homework-approved-box .approval-message {
        font-size: 0.85rem;
        margin-bottom: 0.875rem;
        line-height: 1.3;
    }
}

/* Very small screens (iPhone SE and similar) */
@media (max-width: 375px) {
    .homework-approved-box {
        padding: 1rem 0.75rem;
        padding-bottom: calc(1rem + env(safe-area-inset-bottom, 20px));
        border-radius: 10px;
    }
    
    .homework-approved-box .approval-icon {
        font-size: 1.75rem;
        margin-bottom: 0.5rem;
    }
    
    .homework-approved-box .approval-title {
        font-size: 0.95rem;
        margin-bottom: 0.35rem;
    }
    
    .homework-approved-box .approval-message {
        font-size: 0.8rem;
        margin-bottom: 0.75rem;
    }
    
    .homework-approved-box .approval-btn {
        padding: 1rem 0.875rem;
        font-size: 0.85rem;
        min-height: 48px;
    }
}

/* Landscape orientation on mobile */
@media (max-width: 768px) and (orientation: landscape) {
    .homework-approved-box {
        bottom: 5px;
        padding: 1rem;
        padding-bottom: calc(1rem + env(safe-area-inset-bottom, 10px));
    }
    
    .homework-approved-box .approval-icon {
        font-size: 2rem;
        margin-bottom: 0.5rem;
    }
    
    .homework-approved-box .approval-title {
        font-size: 1rem;
        margin-bottom: 0.35rem;
    }
    
    .homework-approved-box .approval-message {
        font-size: 0.85rem;
        margin-bottom: 0.75rem;
    }
    
    .homework-approved-box .approval-btn {
        padding: 0.875rem 1rem;
        font-size: 0.9rem;
        min-height: 44px;
    }
    
    .submission-history-container .submission-history-btn:hover,
    .submission-history-container .submission-history-btn:active {
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(0, 123, 255, 0.4);
    }
    
    .submission-history-container .submission-history-btn i {
        font-size: 0.95rem;
    }
    
    /* Homework content card more compact */
    .homework-content-card {
        padding: 0.75rem;
        margin: 0.25rem;
        border-radius: 8px;
    }
}

/* Larger screens - more spacious layout */
@media (min-width: 1200px) {
    .homework-content-card .mushaf-container {
        max-width: 100%;
    }
    
    .homework-content-card .mushaf-text-area {
        padding: 50px 40px;
        min-height: 500px;
        line-height: 3.8;
    }
    
    /* Custom slider styling */
    .homework-content-card #mushafFontSlider::-webkit-slider-thumb {
        -webkit-appearance: none;
        appearance: none;
        width: 18px;
        height: 18px;
        border-radius: 50%; 
        background: #d4af37;
        cursor: pointer;
        border: 2px solid #fff;
        box-shadow: 0 2px 6px rgba(0,0,0,0.2);
    }
    
    .homework-content-card #mushafFontSlider::-moz-range-thumb {
        width: 18px;
        height: 18px;
        border-radius: 50%;
        background: #d4af37;
        cursor: pointer;
        border: 2px solid #fff;
        box-shadow: 0 2px 6px rgba(0,0,0,0.2);
    }
    
    .homework-content-card .mushaf-ayah {
        padding: 8px 12px;
        margin: 0 5px;
    }
}


</style>
