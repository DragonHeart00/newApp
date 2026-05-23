/**
 * view_homework recording core helpers (loaded for everyone).
 *
 * Defines the shared recording state/variables (mediaRecorder, mediaStream,
 * audioChunks, audioBlob, audioUrl, recordingState, isPaused, koranIsIOS,
 * submittedPlaybackActive, submittedPlaybackUrl, modalAudioPreviewUrl,
 * pausedForUploadModal, uploadModalUserChoseUpload, discardRecordingOnNextStop)
 * plus throttle helpers (koranAcquireRecorderUiThrottle,
 * koranTryBeginRecorderPipeline / koranEndRecorderPipeline,
 * koranAcquireRecorderMainBarThrottle, koranRecorderBarInputUnblockAt), support helpers (revokeModalAudioPreviewUrl, setPlayControlIconClass,
 * applySubmittedPlaybackMode, clearSubmittedPlaybackMode), the recording
 * pipeline functions (initializeMediaStream, finalizeRecording,
 * getSupportedMimeType, updateRecordingTimer, syncStudentRecorderTimerDisplay,
 * stopRecordingTimer, formatTime, updateTimerDisplay) and the keyboard
 * shortcut DOMContentLoaded bindings.
 *
 * These are referenced by audio_core.js (which guards usage with typeof checks)
 * so they must load before student-only recording.js.
 */

//start homework content js

// Audio recording variables and functions
let mediaRecorder;
let mediaStream;
let audioChunks = [];
let audioBlob;
let audioUrl;
let audio;
let recordingTimerInterval;
let recordingStartTime;
let totalRecordingTime = 0; // in seconds
let recordingState = 'inactive';
let isPaused = false;
// Renamed with koran-prefix because RecordRTC.js (loaded right after this file
// for students) declares its own `var koranIsFirefox` etc. and `let` + later `var`
// for the same identifier in script-scope is a SyntaxError in Chrome.
let koranIsIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
let koranIsChrome = /Chrome/.test(navigator.userAgent) && /Google Inc/.test(navigator.vendor);
let koranIsFirefox = /Firefox/.test(navigator.userAgent);
let koranIsSafari = /Safari/.test(navigator.userAgent) && !/Chrome/.test(navigator.userAgent);
let submittedPlaybackActive = false;
let submittedPlaybackUrl = null;
/** Beholdes kun til revoke noop; ingen modal-afspiller i upload-bekræftelse (undgår utilsigtet lyd dér). */
let modalAudioPreviewUrl = null;
/** True når upload-modal er åbnet under pause uden endelig blob — ved X genoptages optagelsen. */
let pausedForUploadModal = false;
let uploadModalUserChoseUpload = false;
/** Når true, kasserer finalizeRecording blob (fx "Start forfra" under pause). */
let discardRecordingOnNextStop = false;

/** Ignorer gentagne tryk på pause/optag for hurtigt (fx mobil dobbelttryk). */
const KORAN_RECORDER_UI_THROTTLE_MS = 520;

/**
 * @returns {boolean} false = ignorer klik (for tidligt efter sidste handling)
 */
window.koranAcquireRecorderUiThrottle = function(customMs) {
    var ms = customMs != null ? customMs : KORAN_RECORDER_UI_THROTTLE_MS;
    var st = window.__koranRecorderUiThrottle = window.__koranRecorderUiThrottle || { until: 0, pipelineBusy: false };
    var now = Date.now();
    if (now < st.until) {
        return false;
    }
    st.until = now + ms;
    return true;
};

/** Serielt async optage-start (getUserMedia) — blokér overlap mens første kald kører. */
window.koranTryBeginRecorderPipeline = function() {
    var st = window.__koranRecorderUiThrottle = window.__koranRecorderUiThrottle || { until: 0, pipelineBusy: false };
    if (st.pipelineBusy) {
        return false;
    }
    st.pipelineBusy = true;
    return true;
};

window.koranEndRecorderPipeline = function() {
    var st = window.__koranRecorderUiThrottle = window.__koranRecorderUiThrottle || { until: 0, pipelineBusy: false };
    st.pipelineBusy = false;
};

/** Separat kort throttle på den store midterknap — stopper pause→genoptag på ét dobbelttryk. */
const KORAN_RECORDER_MAINBAR_THROTTLE_MS = 450;

window.koranAcquireRecorderMainBarThrottle = function(customMs) {
    var ms = customMs != null ? customMs : KORAN_RECORDER_MAINBAR_THROTTLE_MS;
    var st = window.__koranRecorderMainBarThrottle = window.__koranRecorderMainBarThrottle || { until: 0 };
    var now = Date.now();
    if (now < st.until) {
        return false;
    }
    st.until = now + ms;
    return true;
};

/** Recorder-bar clicks ignored until this time (epoch ms); MAX_SAFE_INTEGER while upload-modal guards interaction. */
window.koranRecorderBarInputUnblockAt = 0;

function revokeModalAudioPreviewUrl() {
    if (modalAudioPreviewUrl) {
        URL.revokeObjectURL(modalAudioPreviewUrl);
        modalAudioPreviewUrl = null;
    }
}

function setPlayControlIconClass(className) {
    const btn = document.getElementById('user_button_8');
    if (!btn) return;
    let icon = document.getElementById('audioControlIcon');
    if (!icon) {
        btn.innerHTML = '<i class="fa-solid fa-microphone" id="audioControlIcon"></i>';
        icon = document.getElementById('audioControlIcon');
    }
    if (icon) icon.className = className;
}

function applySubmittedPlaybackMode() {
    if (!window.koranHomeworkSubmission || window.koranHomeworkSubmission.mode !== 'submitted' || !window.koranHomeworkSubmission.audioUrl) {
        return;
    }
    submittedPlaybackActive = true;
    submittedPlaybackUrl = window.koranHomeworkSubmission.audioUrl;
    var r6 = document.getElementById('user_button_6');
    var r7 = document.getElementById('user_button_7');
    var r8 = document.getElementById('user_button_8');
    var r9 = document.getElementById('user_button_9');
    var r10 = document.getElementById('user_button_10');
    if (r6) r6.disabled = true;
    if (r7) r7.disabled = true;
    if (r8) {
        r8.disabled = false;
    }
    if (r9) {
        r9.style.display = 'none';
        r9.disabled = true;
    }
    if (r10) {
        r10.style.display = 'none';
        r10.disabled = true;
    }
    if (typeof updateAudioControlBarUI === 'function') {
        updateAudioControlBarUI();
    }
    var sm = document.getElementById('status_message');
    if (sm) {
        sm.textContent = 'Afspil din aflevering eller optag en ny nedenfor';
        sm.style.color = '#2c5530';
    }
}

function clearSubmittedPlaybackMode() {
    submittedPlaybackActive = false;
    submittedPlaybackUrl = null;
    if (window.koranHomeworkSubmission) {
        window.koranHomeworkSubmission.mode = 'none';
    }
    if (audio) {
        audio.pause();
        audio = null;
    }
    var r6 = document.getElementById('user_button_6');
    var r7 = document.getElementById('user_button_7');
    var r8 = document.getElementById('user_button_8');
    var r9 = document.getElementById('user_button_9');
    var r10 = document.getElementById('user_button_10');
    if (r6) r6.disabled = false;
    if (r7) r7.disabled = true;
    if (r8) {
        r8.disabled = true;
        r8.innerHTML = '<i class="fa-solid fa-microphone"></i>';
    }
    if (r9) {
        r9.style.display = 'none';
        r9.disabled = true;
    }
    if (r10) {
        r10.style.display = 'none';
        r10.disabled = true;
    }
    var wrap = document.getElementById('koranStartOverSubmissionWrap');
    if (wrap) {
        wrap.style.display = 'none';
    }
    var sm = document.getElementById('status_message');
    if (sm) {
        sm.textContent = 'Klar til ny optagelse';
        sm.style.color = 'black';
    }
    if (typeof updateAudioControlBarUI === 'function') {
        updateAudioControlBarUI();
    }
}

// Audio recording functions
async function initializeMediaStream() {
    console.log('initializeMediaStream called');

    // Debug information for Chrome issues
    if (koranIsChrome) {
        console.log('Chrome browser detected - version:', navigator.userAgent.match(/Chrome\/([0-9]+)/)[1]);
        console.log('Protocol:', location.protocol);
        console.log('Host:', location.hostname);

        if (location.protocol !== 'https:' && location.hostname !== 'localhost') {
            alert('ADVARSEL: Chrome kræver HTTPS for mikrofonoptagelse. Kontakt administratoren hvis problemet fortsætter.');
        }

        // Check if site is trusted
        if (navigator.permissions) {
            try {
                const permission = await navigator.permissions.query({name: 'microphone'});
                console.log('Microphone permission state:', permission.state);
                if (permission.state === 'denied') {
                    alert('Mikrofon er blokeret. Klik på låse-ikonet ved URL\'en og tillad mikrofon.');
                    return;
                }
            } catch (e) {
                console.log('Could not check microphone permissions:', e);
            }
        }
    }

    try {
        // Browser-specific audio constraints
        let audioConstraints = {
            echoCancellation: true,
            noiseSuppression: true,
            autoGainControl: true
        };

        if (koranIsChrome) {
            audioConstraints = {
                ...audioConstraints,
                sampleRate: { ideal: 44100, min: 16000, max: 48000 },
                channelCount: { exact: 1 },
                latency: { ideal: 0.01 }
            };
        } else if (koranIsFirefox) {
            audioConstraints = {
                ...audioConstraints,
                sampleRate: 44100,
                channelCount: 1
            };
        } else if (koranIsSafari || koranIsIOS) {
            audioConstraints = {
                echoCancellation: true,
                noiseSuppression: false, // Sometimes problematic on iOS
                autoGainControl: true,
                sampleRate: 44100,
                channelCount: 1
            };
        }

        const constraints = { audio: audioConstraints };
        console.log('Using audio constraints:', constraints);

        mediaStream = await navigator.mediaDevices.getUserMedia(constraints);
        const mimeType = await getSupportedMimeType();

        // Browser-optimized MediaRecorder options
        let options = {
            mimeType: mimeType
        };

        if (koranIsChrome) {
            options.audioBitsPerSecond = 128000;
            if (mimeType.includes('opus')) {
                options.audioBitsPerSecond = 64000; // Opus is more efficient
            }
        } else if (koranIsFirefox) {
            options.audioBitsPerSecond = 96000;
        } else if (koranIsSafari || koranIsIOS) {
            // Safari often needs simpler options
            options.audioBitsPerSecond = 64000;
        }

        console.log('Using MediaRecorder options:', options);

        try {
            mediaRecorder = new MediaRecorder(mediaStream, options);
            console.log('MediaRecorder created with full options');
        } catch (e) {
            console.warn('Failed to create MediaRecorder with options, trying with mime type only', e);
            try {
                mediaRecorder = new MediaRecorder(mediaStream, { mimeType: mimeType });
                console.log('MediaRecorder created with mime type only');
            } catch (e2) {
                console.warn('Failed to create MediaRecorder with mime type, trying without options', e2);
                mediaRecorder = new MediaRecorder(mediaStream);
                console.log('MediaRecorder created with default options');
            }
        }

        mediaRecorder.ondataavailable = (event) => {
            if (event.data.size > 0) {
                audioChunks.push(event.data);
            }
        };

        mediaRecorder.onstop = () => {
            finalizeRecording();
            // Stop tracks only after the recorder has closed — stopping the mic immediately
            // after stop() can truncate the encoded file on several browsers (Safari/Chrome).
            if (mediaStream) {
                mediaStream.getTracks().forEach(function(track) { track.stop(); });
                mediaStream = null;
            }
        };

        mediaRecorder.onerror = (event) => {
            console.error('MediaRecorder error:', event.error);
            let errorMessage = 'Der opstod en fejl med optagelsen. ';

            if (koranIsChrome) {
                errorMessage += 'I Chrome: Prøv at genindlæse siden (Ctrl+F5) eller genstart browseren. Tjek også at mikrofon ikke bruges af andre programmer.';
            } else if (koranIsFirefox) {
                errorMessage += 'I Firefox: Prøv at genindlæse siden eller tjek mikrofon-tilladelser.';
            } else {
                errorMessage += 'Prøv at genindlæse siden eller brug Chrome browseren.';
            }

            alert(errorMessage);
        };

        console.log('MediaRecorder initialized successfully');

        // Chrome-specific optimizations
        if (koranIsChrome) {
            if (mediaRecorder.stream && mediaRecorder.stream.getAudioTracks().length > 0) {
                const audioTrack = mediaRecorder.stream.getAudioTracks()[0];
                if (audioTrack.getConstraints) {
                    console.log('Audio track constraints:', audioTrack.getConstraints());
                }
            }

            // Show helpful tip for first-time Chrome users
            const hasSeenChromeTip = localStorage.getItem('koranrejsen_chrome_tip_shown');
            if (!hasSeenChromeTip) {
                setTimeout(() => {
                    if (confirm('CHROME TIP: Hvis optagelsen ikke virker, prøv at:\n1. Genindlæse siden (F5)\n2. Tillad mikrofon i adresselinjen\n3. Luk andre programmer der bruger mikrofonen\n\nVil du ikke se dette tip igen?')) {
                        localStorage.setItem('koranrejsen_chrome_tip_shown', 'true');
                    }
                }, 2000);
            }
        }
    } catch (err) {
        console.error('Error initializing media stream:', err);
        let errorMessage = 'Der opstod en fejl ved adgang til mikrofonen. ';

        if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
            if (koranIsChrome) {
                errorMessage += 'I Chrome: Klik på låse-ikonet til venstre for URL\'en og tillad mikrofon. Genindlæs siden derefter.';
            } else if (koranIsFirefox) {
                errorMessage += 'I Firefox: Klik på mikrofon-ikonet i adresselinjen og vælg "Tillad".';
            } else if (koranIsSafari || koranIsIOS) {
                errorMessage += 'I Safari: Gå til Indstillinger > Safari > Mikrofon og tillad adgang for denne side.';
            } else {
                errorMessage += 'Tillad venligst mikrofon-adgang i din browser og genindlæs siden.';
            }
        } else if (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError') {
            errorMessage += 'Ingen mikrofon blev fundet. Kontroller at en mikrofon er tilsluttet.';
        } else if (err.name === 'NotReadableError' || err.name === 'TrackStartError') {
            errorMessage += 'Mikrofonen er i brug af et andet program. Luk andre programmer og prøv igen.';
        } else if (err.name === 'OverconstrainedError' || err.name === 'ConstraintNotSatisfiedError') {
            errorMessage += 'Mikrofonindstillingerne kan ikke opfyldes. Prøv at genindlæse siden.';
        } else if (err.name === 'NotSupportedError') {
            if (location.protocol !== 'https:' && location.hostname !== 'localhost') {
                errorMessage += 'Mikrofon kræver HTTPS forbindelse. Kontakt administratoren.';
            } else {
                errorMessage += 'Din browser understøtter ikke lydoptagelse. Prøv Chrome, Firefox eller Safari.';
            }
        } else {
            if (koranIsChrome) {
                errorMessage += 'Prøv at genindlæse siden eller genstart Chrome browseren.';
            } else {
                errorMessage += 'Prøv at genindlæse siden eller brug en anden browser.';
            }
        }

        alert(errorMessage);
    }
}

function finalizeRecording() {
    if (typeof discardRecordingOnNextStop !== 'undefined' && discardRecordingOnNextStop) {
        discardRecordingOnNextStop = false;
        audioChunks = [];
        return;
    }
    if (audioChunks.length > 0) {
        const mimeType = (mediaRecorder && mediaRecorder.mimeType) ? mediaRecorder.mimeType : 'audio/webm';
        audioBlob = new Blob(audioChunks, { type: mimeType });
        audioUrl = URL.createObjectURL(audioBlob);
        audio = new Audio(audioUrl);
        
        // Enable play and submit buttons
        const playButton = document.getElementById('user_button_8');
        const submitButton = document.getElementById('user_button_10');
        if (playButton) {
            playButton.disabled = false;
        }
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.style.display = 'flex';
        }
        
        // Update UI to reflect ready state
        if (typeof updateAudioControlBarUI === 'function') {
            updateAudioControlBarUI();
        }
        syncStudentRecorderTimerDisplay();

        console.log('Recording finalized, audioBlob created, buttons enabled');
    }
}

function getSupportedMimeType() {
    // Chrome-optimized mime type priorities
    const chromeTypes = [
        'audio/webm;codecs=opus',
        'audio/webm',
        'audio/mp4'
    ];

    const firefoxTypes = [
        'audio/webm;codecs=opus',
        'audio/ogg;codecs=opus',
        'audio/webm'
    ];

    const safariTypes = [
        'audio/mp4',
        'audio/aac',
        'audio/webm'
    ];

    let types = chromeTypes; // Default to Chrome types

    if (koranIsFirefox) {
        types = firefoxTypes;
    } else if (koranIsSafari || koranIsIOS) {
        types = safariTypes;
    }

    console.log('Testing mime types for browser:', koranIsChrome ? 'Chrome' : koranIsFirefox ? 'Firefox' : koranIsSafari ? 'Safari' : 'Unknown');

    for (const type of types) {
        if (MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported(type)) {
            console.log('Selected mime type:', type);
            return type;
        }
    }

    // Fallback - try all types
    const allTypes = [...chromeTypes, ...firefoxTypes, ...safariTypes, 'audio/wav'];
    for (const type of allTypes) {
        if (MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported(type)) {
            console.log('Fallback mime type:', type);
            return type;
        }
    }

    console.log('Using default fallback: audio/webm');
    return 'audio/webm'; // Final fallback
}

function updateRecordingTimer() {
    if (!recordingStartTime) {
        return;
    }
    const elapsedTime = Math.floor((Date.now() - recordingStartTime) / 1000);
    const totalElapsedTime = totalRecordingTime + elapsedTime;
    const minutes = Math.floor(totalElapsedTime / 60);
    const seconds = totalElapsedTime % 60;
    const recordingTimer = document.getElementById('studentHomeworkRecorderTimer');
    if (recordingTimer) {
        recordingTimer.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
    }
}

function syncStudentRecorderTimerDisplay() {
    var el = document.getElementById('studentHomeworkRecorderTimer');
    if (!el || typeof totalRecordingTime !== 'number') {
        return;
    }
    var sec = Math.max(0, Math.floor(totalRecordingTime));
    var minutes = Math.floor(sec / 60);
    var seconds = sec % 60;
    el.textContent = minutes.toString().padStart(2, '0') + ':' + seconds.toString().padStart(2, '0');
}

function stopRecordingTimer() {
    clearInterval(recordingTimerInterval);
    recordingTimerInterval = undefined;
    if (recordingStartTime) {
        totalRecordingTime += Math.floor((Date.now() - recordingStartTime) / 1000);
        recordingStartTime = null;
    }
}

// Declare currentAudio at the top level of your script to ensure it's globally accessible
var currentAudio = null;

// Function to format time in seconds to MM:SS
function formatTime(time) {
    var minutes = Math.floor(time / 60);
    var seconds = Math.floor(time % 60);
    return minutes.toString().padStart(2, '0') + ":" + seconds.toString().padStart(2, '0');
}

// Function to update the visual timer display
function updateTimerDisplay() {
    // Check if currentAudio is defined to avoid ReferenceError
    if (currentAudio && !isNaN(currentAudio.duration)) {
        var playedTime = currentAudio.currentTime;
        var ayahTimerEl = document.getElementById('ayahPlayerAudioTimer');
        if (ayahTimerEl) {
            ayahTimerEl.textContent = formatTime(playedTime);
        }
    }
}


document.addEventListener('DOMContentLoaded', function() {
    // Note: Verse click handling is now done via inline onclick handlers
    // in the PHP-generated HTML to avoid duplicate event handling
    // The playQuranAudio function already includes toggle functionality

    // Function to change playback speed
    function changeSpeed(speed) {
        if (currentQuranAudio) currentQuranAudio.playbackRate = speed;
        if (currentAudio) currentAudio.playbackRate = speed;
    }

    // Function to pause the audio
    function pauseAudio() {
        if (currentQuranAudio && !currentQuranAudio.paused) currentQuranAudio.pause();
        if (currentAudio && !currentAudio.paused) currentAudio.pause();
    }

    // Function to stop the audio (pause + reset currentTime)
    function stopAudio() {
        // Stop Quran audio
        if (currentQuranAudio) {
            currentQuranAudio.pause();
            currentQuranAudio.currentTime = 0;
            currentQuranAudio = null;
            currentPlayingUrl = null;
            removeAllAyahHighlights();
        }
        // Stop old audio system
        if (currentAudio) {
            currentAudio.pause();
            currentAudio.currentTime = 0;
        }
        // Stop page playback
        if (currentPagePlayback && currentPagePlayback.isPlaying) {
            currentPagePlayback.stop();
        }
    }

    // Example: Add event listeners or UI controls to call these functions
    // This part depends on how you want to trigger these controls (e.g., buttons, keyboard shortcuts)
    // Keyboard shortcuts
    document.addEventListener('keydown', function(event) {
        switch(event.key) {
            case 's': // Stop
                stopAudio();
                break;
            case 'p': // Pause
                pauseAudio();
                break;
            case '1': // Speed down
                changeSpeed(0.5);
                break;
            case '2': // Normal speed
                changeSpeed(1);
                break;
        }
    });

    // UI Controls - Only add listeners if elements exist
    var btnPause = document.getElementById('btnPause');
    if (btnPause) btnPause.addEventListener('click', pauseAudio);
    
    var btnStop = document.getElementById('btnStop');
    if (btnStop) btnStop.addEventListener('click', stopAudio);
    
    var btnSpeedDown = document.getElementById('btnSpeedDown');
    if (btnSpeedDown) btnSpeedDown.addEventListener('click', function() { changeSpeed(0.5); });
    
    var btnNormalSpeed = document.getElementById('btnNormalSpeed');
    if (btnNormalSpeed) btnNormalSpeed.addEventListener('click', function() { changeSpeed(1); });
    
    var btnPlay = document.getElementById('btnPlay');
    if (btnPlay) btnPlay.addEventListener('click', function() {
        if (currentQuranAudio && currentQuranAudio.paused) {
            currentQuranAudio.play();
        } else if (currentAudio && currentAudio.paused) {
            currentAudio.play();
        }
    });



    
}); // end homework content js




