/**
 * view_homework student recording UI bindings.
 *
 * Wires up the recording control buttons (user_button_6/7/8/9/10/11) to the
 * MediaRecorder pipeline defined in recording_core.js. Includes:
 *   - Pause/Resume/Play/Submit/Delete handlers
 *   - stopRecording
 *   - waitForRecordingBlobAfterStop (post-stop finalize wait for iOS)
 *   - showUploadConfirmationModal, buildModalRecordingStatsLine
 *   - getAssignmentAudioExtensionFromBlob, getBlobDurationSeconds
 *   - koranAppendHomeworkClientTelemetry (upload telemetry)
 *
 * Loaded only for students (the parent <?php if(is_student()) ?> wrapper).
 */

// Variables are defined in the second script tag above

const statusMessage = document.getElementById('status_message');
const recordingTimer = document.getElementById('studentHomeworkRecorderTimer');

// Disable buttons initially - only if elements exist
if (document.getElementById('user_button_7')) document.getElementById('user_button_7').disabled = true; // Pause
if (document.getElementById('user_button_8')) document.getElementById('user_button_8').disabled = true; // Play
if (document.getElementById('user_button_9')) document.getElementById('user_button_9').disabled = true; // Delete
if (document.getElementById('user_button_10')) document.getElementById('user_button_10').disabled = true; // Submit

/** Max ms to wait for MediaRecorder.onstop → finalizeRecording() after stop() (iOS can exceed hundreds of ms). */
var KORAN_WAIT_RECORDING_BLOB_MS = 30000;

/**
 * Resolve when audioBlob exists after stopRecording(), or recorder is inactive without blob (failure), or timeout.
 * @returns {Promise<boolean>} true if audioBlob is set
 */
function waitForRecordingBlobAfterStop(maxMs) {
    maxMs = maxMs != null ? maxMs : KORAN_WAIT_RECORDING_BLOB_MS;
    var deadline = Date.now() + maxMs;
    return new Promise(function(resolve) {
        function tick() {
            if (typeof audioBlob !== 'undefined' && audioBlob) {
                resolve(true);
                return;
            }
            var mr = typeof mediaRecorder !== 'undefined' ? mediaRecorder : null;
            if (mr && mr.state === 'inactive') {
                resolve(!!(typeof audioBlob !== 'undefined' && audioBlob));
                return;
            }
            if (!mr && !(typeof audioBlob !== 'undefined' && audioBlob)) {
                resolve(false);
                return;
            }
            if (Date.now() >= deadline) {
                resolve(!!(typeof audioBlob !== 'undefined' && audioBlob));
                return;
            }
            setTimeout(tick, 50);
        }
        tick();
    });
}

function formatBlobSizeForUi(bytes) {
    if (bytes == null || !isFinite(bytes) || bytes <= 0) {
        return '';
    }
    if (bytes < 1048576) {
        return (bytes / 1024).toFixed(1) + ' KB';
    }
    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
}

function formatDurationLineFromSeconds(sec) {
    if (!isFinite(sec) || sec <= 0) {
        return 'Varighed: kunne ikke læses automatisk';
    }
    var m = Math.floor(sec / 60);
    var s = Math.round(sec % 60);
    if (m > 0) {
        return 'Ca. ' + m + ' min ' + s + ' sek';
    }
    return 'Ca. ' + s + ' sek';
}

/** Human-readable duration + file size for upload modal (blob may be preview or final). */
function buildModalRecordingStatsLine(blob) {
    if (!blob) {
        return Promise.resolve('');
    }
    var sizePart = formatBlobSizeForUi(blob.size);
    return getBlobDurationSeconds(blob).then(function(durSec) {
        var durLine = formatDurationLineFromSeconds(durSec);
        return durLine + (sizePart ? ' · ' + sizePart : '');
    });
}

function applyStopRecordingUiAfterFinalize() {
    var recordBtn = document.getElementById('user_button_6');
    var pauseBtn = document.getElementById('user_button_7');
    var playBtn = document.getElementById('user_button_8');
    var deleteBtn = document.getElementById('user_button_9');
    var submitBtn = document.getElementById('user_button_10');

    if (recordBtn) recordBtn.disabled = false;
    if (pauseBtn) pauseBtn.disabled = true;
    if (playBtn && audioBlob) playBtn.disabled = false;
    if (deleteBtn) deleteBtn.disabled = false;
    if (submitBtn && audioBlob) {
        submitBtn.disabled = false;
        submitBtn.style.display = 'flex';
    }

    if (statusMessage) {
        if (audioBlob) {
            statusMessage.textContent = 'Optagelse færdig - klar til upload';
            statusMessage.style.color = 'green';
        } else {
            statusMessage.textContent = 'Optagelsen kunne ikke gemmes — prøv at optage igen';
            statusMessage.style.color = '#c00';
        }
    }

    if (typeof updateAudioControlBarUI === 'function') {
        updateAudioControlBarUI();
    }
    if (typeof syncStudentRecorderTimerDisplay === 'function') {
        syncStudentRecorderTimerDisplay();
    }
}

/** true mens upload-modal er åben / lige efter luk — undgår at optage-knap modtager samme tryk som X (mobil). */
function koranRecorderBarShielded() {
    return Date.now() < (window.koranRecorderBarInputUnblockAt || 0);
}

// Pause/Resume button - only if element exists
var userButton7 = document.getElementById('user_button_7');
if (userButton7) {
    userButton7.addEventListener('click', () => {
    console.log('Pause/Resume button clicked directly');
    if (koranRecorderBarShielded()) {
        return;
    }
    if (typeof koranAcquireRecorderUiThrottle === 'function' && !koranAcquireRecorderUiThrottle()) {
        return;
    }
    if (mediaRecorder && mediaRecorder.state === 'recording') {
        console.log('Pausing recording...');
        mediaRecorder.pause();
        recordingState = 'paused';
        stopRecordingTimer();
        
        document.getElementById('user_button_6').disabled = false; // Record (Resume)
        document.getElementById('user_button_7').disabled = true;  // Pause
        document.getElementById('user_button_8').disabled = true;  // Play
        document.getElementById('user_button_9').disabled = false; // Delete
        document.getElementById('user_button_10').disabled = false; // Submit - enable when paused
        
        statusMessage.textContent = 'Optagelse sat på pause - klar til upload';
        statusMessage.style.color = 'orange';
        
        // Update audio control bar UI
        if (typeof updateAudioControlBarUI === 'function') {
            updateAudioControlBarUI();
        }
    } else if (mediaRecorder && mediaRecorder.state === 'paused') {
        console.log('Resuming recording...');
        mediaRecorder.resume();
        recordingState = 'recording';
        recordingStartTime = Date.now();
        recordingTimerInterval = setInterval(updateRecordingTimer, 1000);
        
        document.getElementById('user_button_6').disabled = true;  // Record
        document.getElementById('user_button_7').disabled = false; // Pause
        document.getElementById('user_button_8').disabled = true;  // Play
        document.getElementById('user_button_9').disabled = true;  // Delete
        document.getElementById('user_button_10').disabled = true; // Submit
        
        statusMessage.textContent = 'Optager...';
        statusMessage.style.color = 'red';
        
        // Update audio control bar UI
        if (typeof updateAudioControlBarUI === 'function') {
            updateAudioControlBarUI();
        }
    }
});
}

// Add stop functionality (can be triggered by delete button when paused)
function stopRecording() {
    if (mediaRecorder && (mediaRecorder.state === 'recording' || mediaRecorder.state === 'paused')) {
        console.log('Stopping recording completely...');
        // Safari/WebKit: stop() kan afkorte lyd fra paused state; encoder får først korrekt luk,
        // hvis recorder kort resumes før stop.
        try {
            if (mediaRecorder.state === 'paused' && typeof mediaRecorder.resume === 'function') {
                mediaRecorder.resume();
            }
        } catch (eResume) {
            console.warn('resume before stop failed', eResume);
        }
        try {
            if (typeof mediaRecorder.requestData === 'function') {
                mediaRecorder.requestData();
            }
        } catch (e) {
            console.warn('requestData before stop failed', e);
        }
        mediaRecorder.stop();
        recordingState = 'stopped';
        stopRecordingTimer();

        waitForRecordingBlobAfterStop(KORAN_WAIT_RECORDING_BLOB_MS).then(function() {
            applyStopRecordingUiAfterFinalize();
        });
    }
}

// Record button - only if element exists
var userButton6 = document.getElementById('user_button_6');
console.log('Record button found:', !!userButton6);
if (userButton6) {
    console.log('Adding event listener to record button');
    userButton6.addEventListener('click', async () => {
    console.log('Record button clicked directly');
    if (typeof submittedPlaybackActive !== 'undefined' && submittedPlaybackActive) {
        return;
    }
    if (koranRecorderBarShielded()) {
        return;
    }
    if (typeof koranAcquireRecorderUiThrottle === 'function' && !koranAcquireRecorderUiThrottle()) {
        return;
    }
    try {
        // 🔇 STOP ALL AYAH AUDIO when starting/resuming recording
        console.log('🔇 Stopping all ayah audio before recording...');
        if (currentPlayingAudio) {
            currentPlayingAudio.pause();
            currentPlayingAudio.remove();
            currentPlayingAudio = null;
            currentPlayingUrl = null;
        }
        if (typeof currentQuranAudio !== 'undefined' && currentQuranAudio) {
            currentQuranAudio.pause();
            currentQuranAudio.currentTime = 0;
            currentQuranAudio = null;
        }
        // Remove all quran audio elements
        document.querySelectorAll('audio[id^="quranAudio_"]').forEach(function(audio) {
            audio.pause();
            audio.remove();
        });
        
        // Check if we're resuming a paused recording
        if (mediaRecorder && mediaRecorder.state === 'paused') {
            console.log('Resuming paused recording...');
            mediaRecorder.resume();
            recordingState = 'recording';
            recordingStartTime = Date.now();
            recordingTimerInterval = setInterval(updateRecordingTimer, 1000);
        } else {
            if (typeof koranTryBeginRecorderPipeline === 'function' && !koranTryBeginRecorderPipeline()) {
                return;
            }
            try {
                // Start new recording
                if (!mediaRecorder || recordingState === 'stopped') {
                    console.log('Initializing media stream...');
                    await initializeMediaStream();
                    console.log('Media stream initialized');
                }
                if (!mediaRecorder) {
                    throw new Error('MediaRecorder ikke klar');
                }
                audioChunks = []; // Clear previous recording only for new recordings
                var timesliceMs = (typeof koranIsSafari !== 'undefined' && koranIsSafari) || (typeof koranIsIOS !== 'undefined' && koranIsIOS) ? 250 : 1000;
                mediaRecorder.start(timesliceMs); // Hyppigere klip på Safari/iOS (mindre risiko for afkortede filer)
                recordingState = 'recording';
                recordingStartTime = Date.now();
                recordingTimerInterval = setInterval(updateRecordingTimer, 1000);
            } finally {
                if (typeof koranEndRecorderPipeline === 'function') {
                    koranEndRecorderPipeline();
                }
            }
        }
        
        document.getElementById('user_button_6').disabled = true;  // Record
        document.getElementById('user_button_7').disabled = false; // Pause
        document.getElementById('user_button_8').disabled = true;  // Play
        document.getElementById('user_button_9').disabled = true;  // Delete - disabled during recording
        document.getElementById('user_button_10').disabled = true; // Submit - disabled during recording
        
        statusMessage.textContent = 'Optager...';
        statusMessage.style.color = 'red';
        
        // Update audio control bar UI
        if (typeof updateAudioControlBarUI === 'function') {
            updateAudioControlBarUI();
        }
    } catch (err) {
        console.error('Error with recording:', err);
        alert('Der opstod en fejl ved optagelse. Prøv igen.');
    }
});
}

// Play button - handle audio playback
var userButton8 = document.getElementById('user_button_8');
if (userButton8) {
    userButton8.addEventListener('click', function(e) {
        e.stopPropagation();

        if (koranRecorderBarShielded()) {
            return;
        }

        if (mediaRecorder && mediaRecorder.state === 'paused' && !audioBlob && !(typeof submittedPlaybackActive !== 'undefined' && submittedPlaybackActive)) {
            var r6Resume = document.getElementById('user_button_6');
            if (r6Resume) {
                r6Resume.click();
            }
            return;
        }
        
        // 🔇 STOP ALL AYAH AUDIO when playing recording
        if (currentPlayingAudio) {
            currentPlayingAudio.pause();
            currentPlayingAudio.remove();
            currentPlayingAudio = null;
            currentPlayingUrl = null;
        }
        if (typeof currentQuranAudio !== 'undefined' && currentQuranAudio) {
            currentQuranAudio.pause();
            currentQuranAudio.currentTime = 0;
            currentQuranAudio = null;
        }
        // Remove all quran audio elements
        document.querySelectorAll('audio[id^="quranAudio_"]').forEach(function(audio) {
            audio.pause();
            audio.remove();
        });
        
        if (audioBlob && audioUrl) {
            if (audio && !audio.paused) {
                audio.pause();
                audio.currentTime = 0;
                setPlayControlIconClass('fa-solid fa-microphone');
            } else {
                if (!audio) {
                    audio = new Audio(audioUrl);
                }
                audio.play();
                setPlayControlIconClass('fa-solid fa-volume-high');

                audio.onended = function() {
                    setPlayControlIconClass('fa-solid fa-microphone');
                };
            }
        } else if (typeof submittedPlaybackActive !== 'undefined' && submittedPlaybackActive && submittedPlaybackUrl) {
            if (audio && !audio.paused) {
                audio.pause();
                audio.currentTime = 0;
                setPlayControlIconClass('fa-solid fa-volume-high');
            } else {
                if (audio) {
                    audio.pause();
                }
                audio = new Audio(submittedPlaybackUrl);
                audio.play();
                setPlayControlIconClass('fa-solid fa-volume-high');

                audio.onended = function() {
                    setPlayControlIconClass('fa-solid fa-volume-high');
                };
            }
        }
    });
}

// Delete button - only if element exists
var userButton9 = document.getElementById('user_button_9');
if (userButton9) {
    userButton9.addEventListener('click', () => {
        // Show confirmation dialog
        if (koranRecorderBarShielded()) {
            return;
        }
        if (confirm('Er du sikker på, at du vil slette optagelsen? Denne handling kan ikke fortrydes.')) {
    pausedForUploadModal = false;
    uploadModalUserChoseUpload = false;
    if (mediaRecorder) {
        if (mediaRecorder.state !== 'inactive') {
            discardRecordingOnNextStop = true;
            mediaRecorder.stop();
        } else if (mediaStream) {
            mediaStream.getTracks().forEach(function(track) { track.stop(); });
            mediaStream = null;
        }
        mediaRecorder = null;
        recordingState = 'inactive';
        audioChunks = [];
        audioBlob = null;
        audioUrl = null;
        clearInterval(recordingTimerInterval);
        totalRecordingTime = 0;
                recordingTimer.textContent = '00:00';
        
        document.getElementById('user_button_6').disabled = false;  // Record
        document.getElementById('user_button_7').disabled = true;   // Stop
        document.getElementById('user_button_8').disabled = true;   // Play
        document.getElementById('user_button_9').disabled = true;   // Delete
        document.getElementById('user_button_10').disabled = true;  // Submit
        
        statusMessage.textContent = 'Indspilning slettet';
        statusMessage.style.color = 'black';
                updateAudioControlBarUI();
            }
        }
    });
}

// Submit button - only if element exists
var userButton10 = document.getElementById('user_button_10');
if (userButton10) {
    userButton10.addEventListener('click', function() {
        if (koranRecorderBarShielded()) {
            return;
        }
        if (typeof submittedPlaybackActive !== 'undefined' && submittedPlaybackActive) {
            return;
        }

        if (audioBlob && audioUrl) {
            showUploadConfirmationModal();
            return;
        }

        if (mediaRecorder && mediaRecorder.state === 'recording') {
            mediaRecorder.pause();
            recordingState = 'paused';
            stopRecordingTimer();
            document.getElementById('user_button_6').disabled = false;
            document.getElementById('user_button_7').disabled = true;
            document.getElementById('user_button_8').disabled = true;
            document.getElementById('user_button_9').disabled = false;
            document.getElementById('user_button_10').disabled = false;
            if (statusMessage) {
                statusMessage.textContent = 'Optagelse sat på pause — gennemse upload eller luk for at fortsætte';
                statusMessage.style.color = 'orange';
            }
            if (typeof updateAudioControlBarUI === 'function') {
                updateAudioControlBarUI();
            }
        }

        if (mediaRecorder && mediaRecorder.state === 'paused' && !audioBlob) {
            if (!audioChunks || audioChunks.length === 0) {
                alert('Optag lidt lyd før du uploader.');
                return;
            }
            showUploadConfirmationModal();
            return;
        }

        alert('Lav venligst en optagelse inden at du forsøger at uploade.');
    });
}

// Function to show upload confirmation modal
function showUploadConfirmationModal() {
    revokeModalAudioPreviewUrl();
    let blobForModal = null;
    let infoText = 'Optagelse klar til upload';

    if (audioBlob && audioUrl) {
        pausedForUploadModal = false;
        blobForModal = audioBlob;
    } else if (mediaRecorder && mediaRecorder.state === 'paused' && !audioBlob && audioChunks && audioChunks.length > 0) {
        pausedForUploadModal = true;
        uploadModalUserChoseUpload = false;
        const previewType = (mediaRecorder.mimeType) ? mediaRecorder.mimeType : 'audio/webm';
        blobForModal = new Blob(audioChunks, { type: previewType });
        infoText = 'Optagelse er på pause — bekræft upload eller luk uden.';
    } else {
        alert('Ingen optagelse at uploade.');
        return;
    }

    const modalRecordingInfo = document.getElementById('modalRecordingInfo');
    if (modalRecordingInfo) {
        modalRecordingInfo.textContent = infoText;
        buildModalRecordingStatsLine(blobForModal).then(function(statsLine) {
            var el = document.getElementById('modalRecordingInfo');
            if (!el) {
                return;
            }
            el.textContent = statsLine ? (infoText + '\n' + statsLine) : infoText;
        });
    }

    const modalElement = document.getElementById('uploadConfirmationModal');
    var uploadModalInst = bootstrap.Modal.getInstance(modalElement);
    if (!uploadModalInst) {
        uploadModalInst = new bootstrap.Modal(modalElement);
    }
    uploadModalInst.show();
}

// Modal event handlers
document.addEventListener('DOMContentLoaded', function() {
    // Close button handler
    const modalCloseBtn = document.getElementById('modalCloseBtn');
    if (modalCloseBtn) {
        modalCloseBtn.addEventListener('click', function() {
            const modalElement = document.getElementById('uploadConfirmationModal');
            const modal = bootstrap.Modal.getInstance(modalElement);
            if (modal) {
                modal.hide();
            }
        });
    }
    
    // Start over button
    const modalStartOverBtn = document.getElementById('modalStartOverBtn');
    if (modalStartOverBtn) {
        modalStartOverBtn.addEventListener('click', function() {
            pausedForUploadModal = false;
            uploadModalUserChoseUpload = false;
            // Close modal using Bootstrap 5 API
            const modalElement = document.getElementById('uploadConfirmationModal');
            const modal = bootstrap.Modal.getInstance(modalElement);
            if (modal) {
                modal.hide();
            }
            
            // Reset recording
            var stoppedRecorderForReset = false;
            if (mediaRecorder) {
                if (mediaRecorder.state !== 'inactive') {
                    discardRecordingOnNextStop = true;
                    mediaRecorder.stop();
                    stoppedRecorderForReset = true;
                }
                mediaRecorder = null;
            }
            if (!stoppedRecorderForReset && mediaStream) {
                mediaStream.getTracks().forEach(function(track) { track.stop(); });
                mediaStream = null;
            }
            if (audioChunks) {
                audioChunks = [];
            }
            if (audioBlob) {
                audioBlob = null;
            }
            if (audioUrl) {
                URL.revokeObjectURL(audioUrl);
                audioUrl = null;
            }
            if (audio) {
                audio.pause();
                audio = null;
            }
            
            // Reset timer variables and display
            stopRecordingTimer();
            totalRecordingTime = 0;
            recordingStartTime = null;
            recordingState = 'inactive';
            
            // Reset timer display
            const recordingTimer = document.getElementById('studentHomeworkRecorderTimer');
            if (recordingTimer) {
                recordingTimer.textContent = '00:00';
            }
            
            // Reset buttons
            document.getElementById('user_button_6').disabled = false;  // Record
            document.getElementById('user_button_7').disabled = true;   // Pause
            document.getElementById('user_button_8').disabled = true;   // Play
            document.getElementById('user_button_9').disabled = true;   // Delete
            document.getElementById('user_button_10').disabled = true;  // Submit
            
            if (statusMessage) {
            statusMessage.textContent = 'Klar til optagelse';
            statusMessage.style.color = 'black';
            }
            
            if (typeof updateAudioControlBarUI === 'function') {
            updateAudioControlBarUI();
            }
        });
    }

    // Upload button in modal
    const modalUploadBtn = document.getElementById('modalUploadBtn');
    if (modalUploadBtn) {
        modalUploadBtn.addEventListener('click', function() {
            uploadModalUserChoseUpload = true;
            if (typeof pausedForUploadModal !== 'undefined' && pausedForUploadModal && !audioBlob && mediaRecorder && mediaRecorder.state === 'paused') {
                pausedForUploadModal = false;
                const modalElement = document.getElementById('uploadConfirmationModal');
                const modal = bootstrap.Modal.getInstance(modalElement);
                if (modal) {
                    modal.hide();
                }
                if (statusMessage) {
                    statusMessage.textContent = 'Vent — færdiggør optagelse…';
                    statusMessage.style.color = '#555';
                }
                modalUploadBtn.disabled = true;
                stopRecording();
                waitForRecordingBlobAfterStop(KORAN_WAIT_RECORDING_BLOB_MS).then(function() {
                    modalUploadBtn.disabled = false;
                    if (audioBlob) {
                        performUpload();
                    } else {
                        alert('Optagelsen kunne ikke færdiggøres. Prøv igen.');
                        if (statusMessage) {
                            statusMessage.textContent = 'Optagelse sat på pause — prøv upload igen om lidt';
                            statusMessage.style.color = 'orange';
                        }
                    }
                });
                return;
            }
            const modalElement = document.getElementById('uploadConfirmationModal');
            const modal = bootstrap.Modal.getInstance(modalElement);
            if (modal) {
                modal.hide();
            }
            performUpload();
        });
    }

    var uploadConfModalEl = document.getElementById('uploadConfirmationModal');
    if (uploadConfModalEl) {
        uploadConfModalEl.addEventListener('show.bs.modal', function() {
            uploadModalUserChoseUpload = false;
            window.koranRecorderBarInputUnblockAt = Number.MAX_SAFE_INTEGER;
            var barBlock = document.getElementById('audioControlBar');
            if (barBlock) {
                barBlock.style.pointerEvents = 'none';
            }
            var uploadBtnReset = document.getElementById('modalUploadBtn');
            if (uploadBtnReset) {
                uploadBtnReset.disabled = false;
            }
        });
        uploadConfModalEl.addEventListener('hidden.bs.modal', function() {
            window.koranRecorderBarInputUnblockAt = Date.now() + 650;
            revokeModalAudioPreviewUrl();
            if (typeof pausedForUploadModal !== 'undefined' && pausedForUploadModal && !uploadModalUserChoseUpload) {
                pausedForUploadModal = false;
                if (statusMessage && typeof mediaRecorder !== 'undefined' && mediaRecorder && mediaRecorder.state === 'paused' && !(typeof audioBlob !== 'undefined' && audioBlob)) {
                    statusMessage.textContent = 'Optagelse sat på pause — fortsæt med mikrofon-knappen eller upload';
                    statusMessage.style.color = 'orange';
                }
            }
            uploadModalUserChoseUpload = false;
            if (typeof updateAudioControlBarUI === 'function') {
                updateAudioControlBarUI();
            }
            if (audioBlob && audioUrl && typeof syncStudentRecorderTimerDisplay === 'function') {
                syncStudentRecorderTimerDisplay();
            }
            var barRestore = document.getElementById('audioControlBar');
            setTimeout(function() {
                window.koranRecorderBarInputUnblockAt = 0;
                if (barRestore) {
                    barRestore.style.pointerEvents = '';
                }
            }, 650);
        });
    }

    if (typeof applySubmittedPlaybackMode === 'function') {
        applySubmittedPlaybackMode();
    }
    var koranStartOverBtn = document.getElementById('koranStartOverSubmissionBtn');
    if (koranStartOverBtn) {
        koranStartOverBtn.addEventListener('click', function() {
            if (!confirm('Vil du optage en ny aflevering? Din nuværende aflevering på serveren erstattes, når du uploader den nye optagelse.')) {
                return;
            }
            if (typeof clearSubmittedPlaybackMode === 'function') {
                clearSubmittedPlaybackMode();
            }
        });
    }
});

function getAssignmentAudioExtensionFromBlob(blob) {
    if (!blob || !blob.type) {
        return 'webm';
    }
    var t = blob.type.toLowerCase();
    if (t.indexOf('webm') !== -1) return 'webm';
    if (t.indexOf('ogg') !== -1) return 'ogg';
    if (t.indexOf('mp4') !== -1 || t.indexOf('aac') !== -1) return 'm4a';
    if (t.indexOf('mpeg') !== -1 || t.indexOf('mp3') !== -1) return 'mp3';
    if (t.indexOf('wav') !== -1) return 'wav';
    return 'webm';
}

function getBlobDurationSeconds(blob) {
    return new Promise(function(resolve) {
        if (!blob || !blob.size) {
            resolve(0);
            return;
        }
        var url = URL.createObjectURL(blob);
        var audio = new Audio();
        var done = function(val) {
            try { URL.revokeObjectURL(url); } catch (e) {}
            resolve(val);
        };
        var t = setTimeout(function() { done(0); }, 8000);
        audio.addEventListener('loadedmetadata', function() {
            clearTimeout(t);
            var d = audio.duration;
            done((isFinite(d) && d > 0) ? d : 0);
        });
        audio.addEventListener('error', function() {
            clearTimeout(t);
            done(0);
        });
        audio.preload = 'metadata';
        audio.src = url;
    });
}

function koranAppendHomeworkClientTelemetry(formData, options) {
    options = options || {};
    var timerSec = options.timerSeconds != null ? Number(options.timerSeconds) : 0;
    var audioDur = options.audioDurationSeconds != null ? Number(options.audioDurationSeconds) : 0;
    if (!isFinite(timerSec)) { timerSec = 0; }
    if (!isFinite(audioDur)) { audioDur = 0; }
    formData.append('telemetry_timer_seconds', String(Math.max(0, Math.min(86400, Math.floor(timerSec)))));
    formData.append('telemetry_audio_duration_seconds', String(Math.max(0, Math.min(86400, audioDur))));
    formData.append('telemetry_ua', navigator.userAgent || '');
    formData.append('telemetry_platform', navigator.platform || '');
    var hints = null;
    if (navigator.userAgentData) {
        hints = {
            brands: navigator.userAgentData.brands || [],
            mobile: !!navigator.userAgentData.mobile,
            model: navigator.userAgentData.model || null
        };
    }
    formData.append('telemetry_client_hints', JSON.stringify(hints));
    formData.append('telemetry_screen', JSON.stringify({
        w: screen.width,
        h: screen.height,
        dpr: window.devicePixelRatio || 1
    }));
    var net = null;
    if (navigator.connection) {
        net = {
            effectiveType: navigator.connection.effectiveType || null,
            downlink: navigator.connection.downlink != null ? navigator.connection.downlink : null
        };
    }
    formData.append('telemetry_network', JSON.stringify(net));
    formData.append('telemetry_upload_source', options.source || 'manual');
}

// Function to perform the actual upload
async function performUpload() {
    // Client-side guard: prevent upload before start date
    try {
        var hwStart = new Date(window.HW.homeworkStartDate || '');
        if (!isNaN(hwStart.getTime())) {
            var nowClient = new Date();
            if (nowClient < hwStart) {
                alert('Denne lektie er endnu ikke åben for aflevering. Start: ' + hwStart.toLocaleString());
                return;
            }
        }
    } catch (e) {
        // ignore client date parsing errors; server validates as well
    }

    if (!audioBlob) {
        alert('Ingen optagelse at uploade.');
        return;
    }

    const formData = new FormData();
    const fileExtension = getAssignmentAudioExtensionFromBlob(audioBlob);
    formData.append('audioFile', audioBlob, 'recording.' + fileExtension);

    // Extract homework_id from the URL
    const urlParams = new URLSearchParams(window.location.search);
    const homework_id = urlParams.get('id');

    // Append homework_id to formData
    formData.append('homework_id', homework_id);

    var audioDurationSec = 0;
    try {
        audioDurationSec = await getBlobDurationSeconds(audioBlob);
    } catch (e) {
        audioDurationSec = 0;
    }

    var timerSec = typeof totalRecordingTime === 'number' ? Math.floor(totalRecordingTime) : 0;
    if (audioDurationSec > 3 && audioDurationSec < 7200 && audioDurationSec <= timerSec - 8 && timerSec >= 15) {
        try {
            if (!window.confirm(
                'Det ser ud til, at lydfilen er meget kortere (' +
                audioDurationSec +
                ' sek.) end din optager-timer (' +
                timerSec +
                ' sek.). Det kan betyde, at mobilen eller browseren har afkortet optagelsen.\n\n' +
                'Anbefaling: lyt til optagelse efter upload, før du lukker siden.\n\n' +
                'Vil du uploade alligevel?'
            )) {
                document.getElementById('user_button_10').innerHTML = '<i class="fa-solid fa-check"></i>';
                document.getElementById('user_button_10').disabled = false;
                return;
            }
        } catch (e2) {
            // confirm blocked / throws — fortsæt upload
        }
    }
    koranAppendHomeworkClientTelemetry(formData, {
        source: 'recording',
        timerSeconds: Math.floor(typeof totalRecordingTime === 'number' ? totalRecordingTime : 0),
        audioDurationSeconds: audioDurationSec
    });

    // Show loading animation on the submit button
    document.getElementById('user_button_10').innerHTML = '<i class="fa fa-spinner fa-spin"></i> Uploading...';
    document.getElementById('user_button_10').disabled = true;

    // Use Fetch API to upload the file
    fetch('ajax/upload_assignment.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        console.log('Success:', result);
        
        if (result.status === 'success') {
            // Calculate points and redirect to student homework with celebration
            const homeworkDeadline = window.HW.homeworkDeadline || '';
            const now = new Date();
            const deadlineDate = new Date(homeworkDeadline);
            const timeDiff = now - deadlineDate;
            const hoursLate = timeDiff / (1000 * 60 * 60);
            
            let points = 0;
            let type = 'danger';
            
            if (hoursLate <= 0) {
                points = 10;
                type = 'success';
            } else if (hoursLate <= 4) {
                points = 7;
                type = 'warning';
            } else if (hoursLate <= 48) {
                points = 4;
                type = 'warning';
            } else {
                points = 0;
                type = 'danger';
            }
            
            // Store celebration data in sessionStorage for next page
            sessionStorage.setItem('celebrationData', JSON.stringify({
                points: points,
                type: type,
                homeworkId: homework_id,
                timestamp: Date.now()
            }));
            
            // Redirect to student homework page
            window.location.href = 'index.php?page=student_homework';
        } else {
            // Show error message
            alert('Fejl: ' + result.message);
            document.getElementById('user_button_10').disabled = false;
            document.getElementById('user_button_10').innerHTML = 'Upload';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        document.getElementById('user_button_10').disabled = false;
        document.getElementById('user_button_10').innerHTML = 'Upload';
        alert('Upload fejlede: ' + error.message);
    });
}
