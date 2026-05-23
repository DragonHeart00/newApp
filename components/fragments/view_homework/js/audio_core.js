/**
 * view_homework audio core bundle.
 *
 * Combined module containing the main interactive logic for the homework view:
 *   - Font size slider handling
 *   - playQuranAudioNew / playMushafAyahAudio (per-ayah toggle playback)
 *   - playLetterAudio (Excel/letter cards)
 *   - updateQari / getUpdatedAudioUrl (qari switching)
 *   - toggleAyahPlayback (highlight + audio)
 *   - applyFilters / setDateFilter / clearFilters / updateVisibleCount
 *   - zoomIn / zoomOut / applyZoom / resetZoom / testZoom
 *   - handleModalViewport
 *   - testFAB
 *   - initializeAudioControlBar + DOMContentLoaded UI bindings
 *
 * Globals exposed (intentional, to keep parity with the original inline script):
 *   currentPlayingAudio, currentPlayingUrl, currentPlayingAyahElement,
 *   audioPlaybackInProgress, currentZoomLevel.
 *
 * Note: This module currently bundles many concerns. Split into qari.js,
 * audio_playback.js, letter_audio.js, filters.js, zoom.js, audio_control_bar.js
 * in a follow-up pass. The plan-level test checklist must pass before splitting.
 */

/**
 * koranLogAudioFailure(url, mediaError)
 * Diagnostic helper used by <audio> error handlers. Logs MediaError code +
 * message and -- for serve_mp3.php URLs -- pulls the X-Audio-Sniff header so
 * we can see what the server actually decided the file is. Pure debug; never
 * blocks playback paths.
 */
function koranLogAudioFailure(url, mediaError) {
    try {
        var code = mediaError && typeof mediaError.code !== 'undefined' ? mediaError.code : '?';
        var message = mediaError && mediaError.message ? mediaError.message : '';
        console.error('[audio] decode/load failure', { url: url, code: code, message: message });
        if (typeof url === 'string' && url.indexOf('serve_mp3.php') !== -1 && typeof fetch === 'function') {
            fetch(url, { method: 'HEAD', credentials: 'same-origin' })
                .then(function (resp) {
                    var sniff = resp.headers.get('X-Audio-Sniff');
                    var ct = resp.headers.get('Content-Type');
                    var len = resp.headers.get('Content-Length');
                    console.error('[audio] server diagnostics', {
                        url: url,
                        status: resp.status,
                        contentType: ct,
                        contentLength: len,
                        xAudioSniff: sniff
                    });
                })
                .catch(function (err) {
                    console.error('[audio] HEAD probe failed', err);
                });
        }
    } catch (e) {
        // Diagnostics must never throw.
    }
}

// Font size slider - only if element exists
var fontSizeSlider = document.getElementById('fontSizeSlider');
if (fontSizeSlider) {
    fontSizeSlider.addEventListener('input', function() {
    var fontSize = this.value + 'px'; // Get the slider value and append 'px' to make it valid for CSS
    
    // Update regular Quran text elements
    var elements = document.getElementsByClassName('amiri-quran-regular'); 
    for(var i = 0; i < elements.length; i++) {
        elements[i].style.fontSize = fontSize; 
    }
    
    // Update Mushaf ayahs with proportional adjustments
    var mushafElements = document.getElementsByClassName('quran-font-adjustable');
    for(var i = 0; i < mushafElements.length; i++) {
        mushafElements[i].style.fontSize = fontSize;
        
        // Adjust spacing based on font size for better visual appearance
        var fontSizeNum = parseInt(this.value);
        if (fontSizeNum < 20) {
            mushafElements[i].style.padding = '3px 6px';
            mushafElements[i].style.margin = '0 2px';
            mushafElements[i].style.wordSpacing = '0.1em';
            mushafElements[i].style.letterSpacing = '0.02em';
        } else if (fontSizeNum < 30) {
            mushafElements[i].style.padding = '5px 8px';
            mushafElements[i].style.margin = '0 3px';
            mushafElements[i].style.wordSpacing = '0.12em';
            mushafElements[i].style.letterSpacing = '0.03em';
        } else {
            mushafElements[i].style.padding = '7px 12px';
            mushafElements[i].style.margin = '0 4px';
            mushafElements[i].style.wordSpacing = '0.15em';
            mushafElements[i].style.letterSpacing = '0.05em';
        }
    }
    
    // Adjust Mushaf container line-height based on font size
    var mushafTextAreas = document.getElementsByClassName('mushaf-text-area');
    for(var i = 0; i < mushafTextAreas.length; i++) {
        var lineHeightRatio = Math.max(2.5, 3.0 + (fontSizeNum - 24) * 0.05);
        mushafTextAreas[i].style.lineHeight = lineHeightRatio;
    }
});
}

// Font slider removed

// Zoom functionality
// Function to play audio with new audio element each time
// Global variable to track currently playing audio
var currentPlayingAudio = null;
var currentPlayingUrl = null;
var audioPlaybackInProgress = false; // Guard against rapid clicks

/**
 * Play Quran ayah audio. Toggle same URL while playing to stop.
 * @returns {'stopped'|'ignored'|'started'|'noop'} stopped = user stopped playback; ignored = debounced; started = play initiated
 */
function playQuranAudioNew(audioUrl) {
    if (!audioUrl) {
        console.log('No audio URL provided');
        return 'noop';
    }

    console.log('Toggle audio:', audioUrl);

    // Toggle off FIRST so stop clicks are never swallowed by debounce
    if (currentPlayingAudio && currentPlayingUrl === audioUrl && !currentPlayingAudio.paused) {
        console.log('⏸️ Pausing currently playing audio');
        currentPlayingAudio.pause();
        currentPlayingAudio.currentTime = 0;
        currentPlayingAudio.remove();
        currentPlayingAudio = null;
        currentPlayingUrl = null;
        audioPlaybackInProgress = false;
        if (typeof removeAllAyahHighlights === 'function') {
            removeAllAyahHighlights();
        }
        if (currentPlayingAyahElement) {
            currentPlayingAyahElement.style.background = 'white';
            currentPlayingAyahElement.style.borderLeft = 'none';
            currentPlayingAyahElement = null;
        }
        return 'stopped';
    }

    if (audioPlaybackInProgress) {
        console.log('⚠️ Audio playback already in progress, ignoring click');
        return 'ignored';
    }

    audioPlaybackInProgress = true;

    // 🎙️ AUTO-PAUSE RECORDING if active
    if (typeof mediaRecorder !== 'undefined' && mediaRecorder && mediaRecorder.state === 'recording') {
        console.log('🎙️ Auto-pausing recording to play ayah...');
        mediaRecorder.pause();
        recordingState = 'paused';
        stopRecordingTimer();
        
        // Update UI
        const recordBtn = document.getElementById('user_button_6');
        const pauseBtn = document.getElementById('user_button_7');
        const playBtn = document.getElementById('user_button_8');
        const deleteBtn = document.getElementById('user_button_9');
        const submitBtn = document.getElementById('user_button_10');
        
        if (recordBtn) recordBtn.disabled = false; // Enable Resume
        if (pauseBtn) pauseBtn.disabled = true;
        if (playBtn) playBtn.disabled = true;
        if (deleteBtn) deleteBtn.disabled = false;
        if (submitBtn) submitBtn.disabled = false;
        
        if (statusMessage) {
            statusMessage.textContent = '⏸️ Optagelse sat på pause - Tryk "Optag" for at fortsætte';
            statusMessage.style.color = 'orange';
        }
        
        // Update audio control bar UI
        if (typeof updateAudioControlBarUI === 'function') {
            updateAudioControlBarUI();
        }
    }


    // STOP ALL other audio playback first
    // Stop global currentQuranAudio if it exists
    if (typeof currentQuranAudio !== 'undefined' && currentQuranAudio) {
        currentQuranAudio.pause();
        currentQuranAudio.currentTime = 0;
        currentQuranAudio = null;
    }
    

    // Stop page playback if active
    if (typeof currentPagePlayback !== 'undefined' && currentPagePlayback && currentPagePlayback.isPlaying) {
        currentPagePlayback.stop();
    }
    
    // Stop and remove all audio elements (but NOT the blob player audio)
    document.querySelectorAll('audio').forEach(function(otherAudio) {
        // Skip the blob player audio element (created from recording)
        if (otherAudio.src && otherAudio.src.startsWith('blob:')) {
            console.log('⚠️ Skipping blob audio (recording playback)');
            return; // Don't touch the recording blob
        }
        
        otherAudio.pause();
        otherAudio.currentTime = 0;
        if(otherAudio.id && otherAudio.id.startsWith('quranAudio_')) {
            otherAudio.remove();
        }
    });

    // Remove old currentPlayingAudio if it exists
    if (currentPlayingAudio) {
        currentPlayingAudio.pause();
        currentPlayingAudio.currentTime = 0;
        currentPlayingAudio.remove();
        currentPlayingAudio = null;
    }

    // NOW: Create and play new audio
    console.log('▶️ Playing audio:', audioUrl);
    
    // Generate unique ID for this audio instance
    var audioId = 'quranAudio_' + Date.now();
    
    // Create new audio element
    var audioElement = document.createElement('audio');
    audioElement.id = audioId;

    // Add to document
    document.body.appendChild(audioElement);

    // Set up new audio
    audioElement.src = audioUrl;
    
    // Store as current playing audio
    currentPlayingAudio = audioElement;
    currentPlayingUrl = audioUrl;
    
    // Add event listeners
    
    audioElement.addEventListener('ended', function() {
        console.log('🔚 Audio ended');
        audioElement.remove();
        if (currentPlayingAudio === audioElement) {
            currentPlayingAudio = null;
            currentPlayingUrl = null;
        }
        // Clear visual state
        if (currentPlayingAyahElement) {
            currentPlayingAyahElement.style.background = 'white';
            currentPlayingAyahElement.style.borderLeft = 'none';
            currentPlayingAyahElement = null;
        }
        if (typeof removeAllAyahHighlights === 'function') {
            removeAllAyahHighlights();
        }
    });
    
    audioElement.addEventListener('error', function(e) {
        var me = e && e.target && e.target.error;
        koranLogAudioFailure(audioUrl, me);
        audioElement.remove();
        if (currentPlayingAudio === audioElement) {
            currentPlayingAudio = null;
            currentPlayingUrl = null;
        }
        // Clear visual state
        if (currentPlayingAyahElement) {
            currentPlayingAyahElement.style.background = 'white';
            currentPlayingAyahElement.style.borderLeft = 'none';
            currentPlayingAyahElement = null;
        }
        if (typeof removeAllAyahHighlights === 'function') {
            removeAllAyahHighlights();
        }
    });
    
    // Play the audio
    var playPromise = audioElement.play();

    if (playPromise !== undefined) {
        playPromise.then(() => {
            // Audio started playing successfully
            console.log('✅ Audio playing successfully');
            // Reset guard after a short delay to allow for proper playback start
            setTimeout(() => {
                audioPlaybackInProgress = false;
            }, 300);
        }).catch(error => {
            // AbortError: play() interrupted by pause/remove/new play — normal, do not treat as failure
            if (error && error.name === 'AbortError') {
                audioPlaybackInProgress = false;
                return;
            }
            console.log('ERROR: Direct audio play failed:', error);
            audioElement.remove();
            if (currentPlayingAudio === audioElement) {
                currentPlayingAudio = null;
                currentPlayingUrl = null;
            }
            audioPlaybackInProgress = false;
            if (typeof removeAllAyahHighlights === 'function') {
                removeAllAyahHighlights();
            }
        });
    } else {
        // Fallback for browsers that don't return a promise
        setTimeout(() => {
            audioPlaybackInProgress = false;
        }, 300);
    }
    return 'started';
}

/** Mushaf inline ayah: play/stop via playQuranAudioNew; highlight only when starting playback */
function playMushafAyahAudio(el) {
    if (!el || !el.getAttribute) return;
    var audioUrl = el.getAttribute('data-audio');
    if (!audioUrl) return;
    var r = playQuranAudioNew(audioUrl);
    if (r === 'started' && typeof highlightMushafAyah === 'function') {
        highlightMushafAyah(el);
    }
}

// Letter Audio Playback Function (for Excel uploaded content)
var currentPlayingLetter = null;

function playLetterAudio(audioUrl, letterElement) {
    console.log('🔤 Playing letter audio:', audioUrl);
    
    // Auto-pause recording if active
    if (typeof mediaRecorder !== 'undefined' && mediaRecorder && mediaRecorder.state === 'recording') {
        console.log('🎙️ Auto-pausing recording to play letter...');
        mediaRecorder.pause();
        recordingState = 'paused';
        stopRecordingTimer();
        
        // Update UI
        const recordBtn = document.getElementById('user_button_6');
        const pauseBtn = document.getElementById('user_button_7');
        const playBtn = document.getElementById('user_button_8');
        const deleteBtn = document.getElementById('user_button_9');
        const submitBtn = document.getElementById('user_button_10');
        
        if (recordBtn) recordBtn.disabled = false;
        if (pauseBtn) pauseBtn.disabled = true;
        if (playBtn) playBtn.disabled = true;
        if (deleteBtn) deleteBtn.disabled = false;
        if (submitBtn) submitBtn.disabled = false;
        
        const statusMessage = document.getElementById('statusMessage');
        if (statusMessage) {
            statusMessage.textContent = '⏸️ Optagelse sat på pause - Tryk "Optag" for at fortsætte';
            statusMessage.style.color = 'orange';
        }
    }
    
    // Stop all non-blob <audio> (same idea as playQuranAudioNew) so nothing pauses the new clip
    document.querySelectorAll('audio').forEach(function (otherAudio) {
        if (otherAudio.src && otherAudio.src.indexOf('blob:') === 0) {
            return;
        }
        otherAudio.pause();
        otherAudio.currentTime = 0;
        if (otherAudio.id && (otherAudio.id.indexOf('quranAudio_') === 0 || otherAudio.id.indexOf('letterAudio_') === 0)) {
            otherAudio.remove();
        }
    });
    currentPlayingAudio = null;
    currentPlayingUrl = null;
    
    // Clear previous letter highlight
    if (currentPlayingLetter) {
        currentPlayingLetter.classList.remove('playing');
        currentPlayingLetter.style.background = 'linear-gradient(135deg, #ffffff, #f8f9fa)';
        currentPlayingLetter.style.borderColor = '#e9ecef';
        currentPlayingLetter.style.transform = 'translateY(0)';
        currentPlayingLetter.style.boxShadow = '0 2px 4px rgba(0,0,0,0.05)';
    }
    
    // Highlight current letter
    letterElement.classList.add('playing');
    letterElement.style.background = 'linear-gradient(135deg, #d4edda, #c3e6cb)';
    letterElement.style.borderColor = '#28a745';
    letterElement.style.transform = 'translateY(-5px)';
    letterElement.style.boxShadow = '0 8px 16px rgba(40,167,69,0.3)';
    currentPlayingLetter = letterElement;
    
    // Create and play audio
    var audioElement = document.createElement('audio');
    audioElement.id = 'letterAudio_' + Date.now();
    document.body.appendChild(audioElement);
    audioElement.src = audioUrl;
    
    currentPlayingAudio = audioElement;
    currentPlayingUrl = audioUrl;
    
    // Event listeners
    audioElement.addEventListener('ended', function() {
        console.log('🔚 Letter audio ended');
        audioElement.remove();
        if (currentPlayingAudio === audioElement) {
            currentPlayingAudio = null;
            currentPlayingUrl = null;
        }
        
        // Clear letter highlight
        if (currentPlayingLetter) {
            currentPlayingLetter.classList.remove('playing');
            currentPlayingLetter.style.background = 'linear-gradient(135deg, #ffffff, #f8f9fa)';
            currentPlayingLetter.style.borderColor = '#e9ecef';
            currentPlayingLetter.style.transform = 'translateY(0)';
            currentPlayingLetter.style.boxShadow = '0 2px 4px rgba(0,0,0,0.05)';
            currentPlayingLetter = null;
        }
    });
    
    audioElement.addEventListener('error', function (e) {
        var me = e.target && e.target.error;
        // MediaError codes: 1=aborted, 2=network, 3=decode, 4=format not supported
        koranLogAudioFailure(audioUrl, me);
        alert('Kunne ikke afspille lydfil: ' + audioUrl + '\n\nSjek at filen findes i: uploads/lektie/[organisation]/[course]/[content_id]/');
        audioElement.remove();
        if (currentPlayingAudio === audioElement) {
            currentPlayingAudio = null;
            currentPlayingUrl = null;
        }
        
        // Clear letter highlight on error
        if (currentPlayingLetter) {
            currentPlayingLetter.classList.remove('playing');
            currentPlayingLetter.style.background = 'linear-gradient(135deg, #ffffff, #f8f9fa)';
            currentPlayingLetter.style.borderColor = '#e9ecef';
            currentPlayingLetter.style.transform = 'translateY(0)';
            currentPlayingLetter.style.boxShadow = '0 2px 4px rgba(0,0,0,0.05)';
            currentPlayingLetter = null;
        }
    });
    
    // Play after src is set (Chrome: load failure first fires error, then play() may reject)
    var playPromise = audioElement.play();
    if (playPromise !== undefined) {
        playPromise.then(() => {
            console.log('✅ Letter audio playing successfully');
        }).catch((error) => {
            if (error && error.name === 'AbortError') {
                return;
            }
            console.error('❌ Play failed:', error);
            alert('Kunne ikke afspille lydfil.\n\nMulige årsager:\n1. Filen findes ikke\n2. Forkert filnavn\n3. Browser blokkerede afspilning\n\nURL: ' + audioUrl);
        });
    }
}

// Store the original recitation ID
var originalRecitationId = window.HW.recitationId;
var currentRecitationId = originalRecitationId;

// Function to update Qari selection
function updateQari(qariId) {
    currentRecitationId = parseInt(qariId);
    console.log('🎙️ Updating qari to ID:', qariId);
    
    // FIRST: Stop and clear ALL currently playing audio
    console.log('🛑 Stopping all audio for qari change...');
    
    // Reset audio playback guard
    audioPlaybackInProgress = false;
    
    // Stop and clear currentPlayingAudio (from playQuranAudioNew)
    if (typeof currentPlayingAudio !== 'undefined' && currentPlayingAudio) {
        currentPlayingAudio.pause();
        currentPlayingAudio.remove();
        currentPlayingAudio = null;
        currentPlayingUrl = null;
        console.log('✅ Cleared currentPlayingAudio');
    }
    
    // Stop and clear currentQuranAudio (legacy)
    if (typeof currentQuranAudio !== 'undefined' && currentQuranAudio) {
        currentQuranAudio.pause();
        currentQuranAudio.currentTime = 0;
        currentQuranAudio = null;
        console.log('✅ Cleared currentQuranAudio');
    }
    
    // Stop page playback if active
    if (typeof currentPagePlayback !== 'undefined' && currentPagePlayback && currentPagePlayback.isPlaying) {
        currentPagePlayback.stop();
        console.log('✅ Stopped page playback');
    }
    
    // Remove all quran audio elements from DOM
    document.querySelectorAll('audio[id^="quranAudio"]').forEach(function(audio) {
        audio.pause();
        audio.remove();
        console.log('🗑️ Removed audio element:', audio.id);
    });
    
    // Clear visual playing state
    if (typeof currentPlayingAyahElement !== 'undefined' && currentPlayingAyahElement) {
        currentPlayingAyahElement.style.background = 'white';
        currentPlayingAyahElement.style.borderLeft = 'none';
        currentPlayingAyahElement = null;
        console.log('✅ Cleared ayah highlight');
    }
    
    // Remove all ayah highlights
    document.querySelectorAll('.ayah-verse, .mushaf-ayah').forEach(function(el) {
        el.style.background = 'white';
        el.style.borderLeft = 'none';
    });
    
    // Update all audio sources and click handlers
    var updatedCount = 0;
    document.querySelectorAll('[data-audio]').forEach(function(element) {
        var ayah = element.getAttribute('data-ayah');
        if (!ayah) {
            console.warn('⚠️ Element missing data-ayah attribute:', element);
            return;
        }
        
        var newUrl = getUpdatedAudioUrl(ayah, currentRecitationId);
        
        // Update data-audio attribute
        element.setAttribute('data-audio', newUrl);
        
        // Inner .ayah-verse inside .single-verse-container: URL only. Clicks must hit the container
        // (otherwise span onclick plays and bubbling runs toggleAyahPlayback → immediate stop).
        if (element.closest('.single-verse-container') && !element.classList.contains('single-verse-container')) {
            element.onclick = null;
            updatedCount++;
            return;
        }
        
        // Update onclick handler - IMPORTANT: Read URL from data-audio attribute dynamically
        if(element.classList.contains('single-verse-container')) {
        element.onclick = function() {
                toggleAyahPlayback(this);
            };
        } else {
            element.onclick = function() {
                var audioUrl = this.getAttribute('data-audio');
                console.log('▶️ Playing audio for ayah', ayah, ':', audioUrl);
                var r = playQuranAudioNew(audioUrl);
                if (r === 'started') {
                    if (this.classList.contains('ayah-verse')) {
                        highlightAyah(this);
                    } else if (this.classList.contains('mushaf-ayah')) {
                        highlightMushafAyah(this);
                    }
                }
            };
        }
        updatedCount++;
    });
    
    console.log('✅ Qari update complete for ID:', qariId, '- Updated', updatedCount, 'ayahs');
}

// Function to get updated audio URL
function getUpdatedAudioUrl(ayah, qariId) {
    // Split ayah into surah and verse
    var parts = ayah.split(':');
    var surah = parts[0].padStart(3, '0'); // Pad surah to 3 digits
    var verse = parts[1].padStart(3, '0'); // Pad verse to 3 digits
    
    // Check if qari uses mirrors.quranicaudio.com (IDs: 6, 11, 12)
    if (qariId == 6 || qariId == 11 || qariId == 12) {
        var qariFolder = '';
        switch(parseInt(qariId)) {
            case 6: qariFolder = 'Husary_64kbps'; break;
            case 11: qariFolder = 'Mohammad_al_Tablaway_128kbps'; break;
            case 12: qariFolder = 'Husary_Muallim_128kbps'; break;
        }
        // Format: https://mirrors.quranicaudio.com/everyayah/{folder}/{surah}{verse}.mp3
        return 'https://mirrors.quranicaudio.com/everyayah/' + qariFolder + '/' + surah + verse + '.mp3';
    } else {
        // Use verses.quran.com for other reciters - EXACT MATCH TO recitations_content.php
        var qariPath = '';
        switch(parseInt(qariId)) {
            case 1: qariPath = 'AbdulBaset/Mujawwad/mp3/'; break;  // Abdul Basit Mujawwad
            case 2: qariPath = 'AbdulBaset/Murattal/mp3/'; break;  // Abdul Basit Murattal
            case 3: qariPath = 'Sudais/mp3/'; break;               // Abdur-Rahman as-Sudais
            case 4: qariPath = 'Shatri/mp3/'; break;               // Abu Bakr al-Shatri
            case 5: qariPath = 'Rifai/mp3/'; break;                // Hani ar-Rifai
            case 7: qariPath = 'Alafasy/mp3/'; break;              // Mishari Rashid al-`Afasy
            case 8: qariPath = 'Minshawi/Mujawwad/mp3/'; break;    // Mohamed Siddiq al-Minshawi Mujawwad
            case 9: qariPath = 'Minshawi/Murattal/mp3/'; break;    // Mohamed Siddiq al-Minshawi Murattal
            case 10: qariPath = 'Shuraim/mp3/'; break;             // Sa`ud ash-Shuraym
            default: qariPath = 'AbdulBaset/Murattal/mp3/'; // Default
        }
        // Format: https://verses.quran.com/{path}{filename}
        return 'https://verses.quran.com/' + qariPath + surah + verse + '.mp3';
    }
}

// Toggle ayah playback with visual feedback
var currentPlayingAyahElement = null;

function toggleAyahPlayback(ayahElement) {
    var audioUrl = ayahElement.getAttribute('data-audio');
    
    // Check if this is the currently playing ayah
    var wasPlaying = (currentPlayingAyahElement === ayahElement);
    
    // Remove playing state from all ayahs
    document.querySelectorAll('.single-verse-container').forEach(function(el) {
        el.style.background = 'white';
        el.style.borderLeft = 'none';
    });
    
    // If it was playing, stop it
    if (wasPlaying) {
        currentPlayingAyahElement = null;
    } else {
        // Mark this ayah as playing
        currentPlayingAyahElement = ayahElement;
        ayahElement.style.background = '#f0f9ff';
        ayahElement.style.borderLeft = '4px solid #0ea5e9';
    }
    
    var r = playQuranAudioNew(audioUrl);
    if (r === 'started') {
        highlightAyah(ayahElement);
    }
}

// Filter functionality
function applyFilters() {
    var dateFrom = document.getElementById('dateFrom').value;
    var dateTo = document.getElementById('dateTo').value;
    var status = document.getElementById('statusFilter').value;
    var student = document.getElementById('studentFilter').value;
    var chapter = document.getElementById('chapterFilter').value;
    
    // Get all homework items
    var homeworkItems = document.querySelectorAll('.single-verse-container');
    
    homeworkItems.forEach(function(item) {
        var showItem = true;
        
        // Date filter
        if (dateFrom || dateTo) {
            var itemDate = item.getAttribute('data-date');
            if (dateFrom && itemDate < dateFrom) showItem = false;
            if (dateTo && itemDate > dateTo) showItem = false;
        }
        
        // Status filter
        if (status !== 'all') {
            var itemStatus = item.getAttribute('data-status');
            if (itemStatus !== status) showItem = false;
        }
        
        // Student filter
        if (student !== 'all') {
            var itemStudent = item.getAttribute('data-student');
            if (itemStudent !== student) showItem = false;
        }
        
        // Chapter filter
        if (chapter !== 'all') {
            var itemChapter = item.getAttribute('data-chapter');
            if (itemChapter !== chapter) showItem = false;
        }
        
        // Show/hide item
        item.style.display = showItem ? 'block' : 'none';
    });
    
    // Update counter
    updateVisibleCount();
}

function setDateFilter(period) {
    var now = new Date();
    // Get today in local timezone (not UTC)
    var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    var dateFrom = document.getElementById('dateFrom');
    var dateTo = document.getElementById('dateTo');
    
    // Format dates as YYYY-MM-DD using local timezone (not UTC)
    function formatDateLocal(date) {
        var year = date.getFullYear();
        var month = String(date.getMonth() + 1).padStart(2, '0');
        var day = String(date.getDate()).padStart(2, '0');
        return year + '-' + month + '-' + day;
    }
    
    switch(period) {
        case 'today':
            dateFrom.value = formatDateLocal(today);
            dateTo.value = formatDateLocal(today);
            break;
            
        case 'week':
            // Get Monday of current week (Monday = 1, Sunday = 0)
            var dayOfWeek = today.getDay(); // 0 = Sunday, 1 = Monday, ..., 6 = Saturday
            // Calculate days to subtract to get to Monday
            // If today is Sunday (0), subtract 6 days to get to Monday
            // Otherwise subtract (dayOfWeek - 1) days
            var daysToMonday = dayOfWeek === 0 ? 6 : dayOfWeek - 1;
            var weekStart = new Date(today);
            weekStart.setDate(today.getDate() - daysToMonday);
            
            // End is Sunday (6 days after Monday)
            var weekEnd = new Date(weekStart);
            weekEnd.setDate(weekStart.getDate() + 6);
            
            dateFrom.value = formatDateLocal(weekStart);
            dateTo.value = formatDateLocal(weekEnd);
            break;
            
        case 'month':
            var monthStart = new Date(today.getFullYear(), today.getMonth(), 1);
            var monthEnd = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            dateFrom.value = formatDateLocal(monthStart);
            dateTo.value = formatDateLocal(monthEnd);
            break;
    }
    
    applyFilters();
}

function clearFilters() {
    document.getElementById('dateFrom').value = '';
    document.getElementById('dateTo').value = '';
    document.getElementById('statusFilter').value = 'all';
    document.getElementById('studentFilter').value = 'all';
    document.getElementById('chapterFilter').value = 'all';
    applyFilters();
}

function updateVisibleCount() {
    var total = document.querySelectorAll('.single-verse-container').length;
    var visible = document.querySelectorAll('.single-verse-container[style="display: block;"]').length;
    var countElement = document.getElementById('homeworkCount');
    if (countElement) {
        countElement.textContent = `Viser ${visible} af ${total} lektier`;
    }
}

// Initialize filters on page load
document.addEventListener('DOMContentLoaded', function() {
    // Add data attributes to homework items
    var homeworkItems = document.querySelectorAll('.single-verse-container');
    homeworkItems.forEach(function(item) {
        var date = item.querySelector('.date-info')?.textContent;
        var status = item.querySelector('.status-info')?.textContent;
        var student = item.querySelector('.student-info')?.textContent;
        var chapter = item.querySelector('.chapter-info')?.textContent;
        
        if (date) item.setAttribute('data-date', date);
        if (status) item.setAttribute('data-status', status);
        if (student) item.setAttribute('data-student', student);
        if (chapter) item.setAttribute('data-chapter', chapter);
    });
    
    // Add homework counter
    var filterSection = document.querySelector('.filter-section');
    if (filterSection) {
        var countDiv = document.createElement('div');
        countDiv.id = 'homeworkCount';
        countDiv.style.textAlign = 'right';
        countDiv.style.color = '#6c757d';
        countDiv.style.fontSize = '14px';
        filterSection.appendChild(countDiv);
        updateVisibleCount();
    }
});

var currentZoomLevel = 100; // Default zoom level

// Ensure currentZoomLevel is properly initialized
if (typeof currentZoomLevel === 'undefined') {
    currentZoomLevel = 100;
    console.log('Initialized currentZoomLevel to 100');
}

function zoomIn() {
    console.log('Zoom In clicked');
    
    // Ensure currentZoomLevel is a number
    if (typeof currentZoomLevel !== 'number' || isNaN(currentZoomLevel)) {
        currentZoomLevel = 100;
        console.log('Reset currentZoomLevel to 200');
    }
    
    if (currentZoomLevel < 400) { // Allow up to 400% zoom
        currentZoomLevel += 20; // Increase by 20% each time
        console.log('Zooming in to:', currentZoomLevel + '%');
        applyZoom();
        
        // Debug info
        var elements = document.querySelectorAll('.amiri-quran-regular, .quran-font-adjustable, .mushaf-ayah, .ayah-verse');
        console.log('Found Arabic elements:', elements.length);
        elements.forEach((el, i) => {
            console.log('Element', i, 'font size:', el.style.fontSize);
        });
    } else {
        console.log('Already at maximum zoom level');
    }
}

function zoomOut() {
    console.log('Zoom Out clicked, current level:', currentZoomLevel);
    
    // Ensure currentZoomLevel is a number
    if (typeof currentZoomLevel !== 'number' || isNaN(currentZoomLevel)) {
        currentZoomLevel = 100;
        console.log('Reset currentZoomLevel to 200');
    }
    
    if (currentZoomLevel > 100) { // Allow down to 100% zoom
        currentZoomLevel -= 20; // Decrease by 20% each time
        console.log('New zoom level:', currentZoomLevel);
        applyZoom();
    } else {
        console.log('Already at minimum zoom level');
    }
}

function applyZoom() {
    console.log('Applying zoom level:', currentZoomLevel + '%');
    
    // Update zoom level display
    var zoomDisplay = document.getElementById('zoomLevel');
    if (zoomDisplay) {
        zoomDisplay.textContent = currentZoomLevel + '%';
    }
    
    // Update ayah zoom level display
    var ayahZoomDisplay = document.getElementById('zoomLevelAyah');
    if (ayahZoomDisplay) {
        ayahZoomDisplay.textContent = currentZoomLevel + '%';
    }
    
    // Calculate new font size based on zoom level
    var baseFontSize = 28; // Base font size in pixels
    var newFontSize = (baseFontSize * currentZoomLevel / 100) + 'px';
    
    // Update font size ONLY for Quran verse text elements
    // Target only specific Quran text classes, not all Arabic text on the page
    var arabicElements = document.querySelectorAll('.amiri-quran-regular, .quran-font-adjustable, .mushaf-ayah, .ayah-verse');
    console.log('Found Quran verse elements:', arabicElements.length);
    
    arabicElements.forEach(function(element) {
        // Force update the font size
        element.style.setProperty('font-size', newFontSize, 'important');
        element.style.setProperty('transition', 'font-size 0.3s ease', 'important');
        
        // Debug info
        console.log('Setting font size to:', newFontSize, 'for element:', element.className);
    });
    
    // DO NOT update other Arabic text elements - only Quran verses should zoom
}

// Reset zoom function
function resetZoom() {
    currentZoomLevel = 100; // Reset to our default 200%
    applyZoom();
}

// Test function for debugging
function testZoom() {
    console.log('Testing zoom functionality...');
    console.log('Current zoom level:', currentZoomLevel);
    
    // Test zoom in
    console.log('Testing zoom in...');
    zoomIn();
    
    // Wait a bit then test zoom out
    setTimeout(function() {
        console.log('Testing zoom out...');
        zoomOut();
    }, 1000);
}

// Make test function available globally
window.testZoom = testZoom;

// Handle mobile modal viewport issues and approval box
function handleModalViewport() {
    const vh = window.innerHeight * 0.01;
    document.documentElement.style.setProperty('--vh', `${vh}px`);
    
    // Update modal heights on mobile
    if (window.innerWidth <= 768) {
        const modals = document.querySelectorAll('.modal-dialog');
        modals.forEach(modal => {
            const availableHeight = window.innerHeight - 16; // 1rem margin
            modal.style.maxHeight = `${availableHeight}px`;
        });
        
        const modalBodies = document.querySelectorAll('.modal-body');
        modalBodies.forEach(body => {
            const availableHeight = window.innerHeight - 200; // header + footer space
            body.style.maxHeight = `${availableHeight}px`;
        });
        
        // Update approval box position for mobile
        const approvalBox = document.querySelector('.homework-approved-box');
        if (approvalBox) {
            // Ensure proper bottom spacing with safe area
            const safeAreaBottom = parseInt(getComputedStyle(document.documentElement).getPropertyValue('--safe-area-inset-bottom')) || 20;
            approvalBox.style.bottom = `${Math.max(10, safeAreaBottom)}px`;
            
            // Adjust for landscape orientation
            if (window.innerHeight < window.innerWidth) {
                approvalBox.style.bottom = '5px';
            }
        }
    }
}

// Call on modal show and viewport changes
document.addEventListener('DOMContentLoaded', function() {
    handleModalViewport();
    
    // Handle Bootstrap modal events
    const modal1 = document.getElementById('modal1');
    if (modal1) {
        modal1.addEventListener('shown.bs.modal', handleModalViewport);
    }
    
    window.addEventListener('resize', handleModalViewport);
    window.addEventListener('orientationchange', () => {
        setTimeout(handleModalViewport, 100);
    });
});

// Test FAB function
function testFAB() {
    console.log('Testing FAB...');
    const fabMain = document.getElementById('fabMain');
    const fabMenu = document.getElementById('fabMenu');
    
    if (fabMain) {
        console.log('FAB main button found, clicking...');
        fabMain.click();
    } else {
        console.log('FAB main button NOT found!');
    }
    
    if (fabMenu) {
        console.log('FAB menu found, classes:', fabMenu.className);
    } else {
        console.log('FAB menu NOT found!');
    }
}

window.testFAB = testFAB;

// Initialize zoom when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log('Page loaded, initializing zoom...');
    
    // Ensure currentZoomLevel is properly initialized
    if (typeof currentZoomLevel === 'undefined' || currentZoomLevel === null) {
        currentZoomLevel = 100;
        console.log('Initialized currentZoomLevel to 100');
    }
    
    console.log('Current zoom level at initialization:', currentZoomLevel);
    
    // Test if zoom functions are available
    console.log('zoomIn function available:', typeof zoomIn);
    console.log('zoomOut function available:', typeof zoomOut);
    console.log('applyZoom function available:', typeof applyZoom);
    
    // Test if zoom buttons exist
    var zoomButtons = document.querySelectorAll('button[onclick*="zoom"]');
    console.log('Found zoom buttons:', zoomButtons.length);
    
    // Add click event listeners as backup
    zoomButtons.forEach(function(button, index) {
        console.log('Button', index, 'onclick:', button.getAttribute('onclick'));
        button.addEventListener('click', function(e) {
            console.log('Button clicked via event listener');
            var onclick = button.getAttribute('onclick');
            if (onclick) {
                eval(onclick);
            }
        });
    });
    
    // Initialize Audio Control Bar functionality
    initializeAudioControlBar();
    
    applyZoom();
});

// Audio Control Bar functionality
function initializeAudioControlBar() {
    console.log('Initializing Audio Control Bar...');
    
    const audioControlBar = document.getElementById('audioControlBar');
    const audioControlCenter = document.getElementById('audioControlCenter');
    const audioControlIcon = document.getElementById('audioControlIcon');
    const audioControlSeparator = document.getElementById('audioControlSeparator');
    const audioTimer = document.getElementById('studentHomeworkRecorderTimer');
    const deleteBtn = document.getElementById('user_button_9');
    const submitBtn = document.getElementById('user_button_10');
    const mainActionBtn = document.getElementById('audioControlCenter');
    
    console.log('Audio Control Bar elements:', { 
        audioControlBar: !!audioControlBar, 
        audioControlCenter: !!audioControlCenter,
        audioControlIcon: !!audioControlIcon,
        mainActionBtn: !!mainActionBtn 
    });
    
    if (!audioControlBar || !mainActionBtn) {
        console.log('Audio Control Bar or main action button not found!');
        return;
    }
    
    // Main action button click handler - simplified and more user-friendly
    console.log('Adding click event listener to main action button');
    mainActionBtn.addEventListener('click', function(e) {
        console.log('=== MAIN ACTION BUTTON CLICKED ===');
        e.stopPropagation();

        if (Date.now() < (window.koranRecorderBarInputUnblockAt || 0)) {
            return;
        }

        if (typeof koranAcquireRecorderMainBarThrottle === 'function' && !koranAcquireRecorderMainBarThrottle()) {
            return;
        }

        const pauseBtn = document.getElementById('user_button_7');
        const recordBtn = document.getElementById('user_button_6');
        const playBtn = document.getElementById('user_button_8');
        
        // User-friendly logic:
        // 1. If recording, pause it
        // 2. If paused, stop it (finalize) - more intuitive than resume
        // 3. If has completed recording, play it
        // 4. Otherwise, start new recording
        if (pauseBtn && !pauseBtn.disabled) {
            // Currently recording - pause it
            console.log('Pausing recording...');
            pauseBtn.click();
        } 
        else if (recordingState === 'paused' && recordBtn && !recordBtn.disabled) {
            // Recording is paused - resume it (microphone icon means resume)
            console.log('Resuming paused recording...');
            recordBtn.click();
        }
        else if (audioBlob && playBtn && !playBtn.disabled) {
            // Has completed recording - play it
            console.log('Playing recording...');
            playBtn.click();
        }
        else if (typeof submittedPlaybackActive !== 'undefined' && submittedPlaybackActive && submittedPlaybackUrl && playBtn && !playBtn.disabled) {
            console.log('Playing submitted recording from server...');
            playBtn.click();
        }
        else if (recordBtn && !recordBtn.disabled) {
            // Start new recording
            console.log('Starting new recording...');
            recordBtn.click();
        } 
        else {
            // Fallback: try to start recording
            console.log('Attempting to start recording...');
            if (recordBtn) {
                recordBtn.click();
            }
        }
        console.log('=== END MAIN ACTION BUTTON CLICK ===');
    });
    
    // Update audio control bar UI based on recording state
    window.updateAudioControlBarUI = function() {
        const recordingBtn = document.getElementById('user_button_6');
        const pauseBtn = document.getElementById('user_button_7');
        const playBtn = document.getElementById('user_button_8');
        let iconEl = document.getElementById('audioControlIcon');
        if (playBtn && !iconEl) {
            playBtn.innerHTML = '<i class="fa-solid fa-microphone" id="audioControlIcon"></i>';
            iconEl = document.getElementById('audioControlIcon');
        }

        console.log('Updating Audio Control Bar UI...');
        console.log('Button states:', {
            recordingBtn: !!recordingBtn,
            recordingDisabled: recordingBtn?.disabled,
            pauseBtn: !!pauseBtn,
            pauseDisabled: pauseBtn?.disabled,
            playBtn: !!playBtn,
            playDisabled: playBtn?.disabled,
            audioBlob: !!audioBlob,
            recordingState: recordingState
        });

        console.log('Icon before update:', iconEl ? iconEl.className : 'ICON NOT FOUND!');
        
        // Check if currently recording
        if (pauseBtn && !pauseBtn.disabled) {
            // Currently recording - show red with pause icon (to pause)
            audioControlCenter.classList.add('recording');
            audioControlCenter.classList.remove('paused');
            audioControlCenter.classList.remove('recording-paused');
            audioControlCenter.classList.remove('playback');
            if (iconEl) {
                iconEl.className = 'fa-solid fa-pause';
            }
            if (audioControlSeparator) audioControlSeparator.style.display = 'block';
            if (audioTimer) audioTimer.style.display = 'block';
            if (deleteBtn) {
                deleteBtn.style.display = 'flex';
                deleteBtn.disabled = true; // Disable delete during recording
            }
            if (submitBtn) {
                submitBtn.style.display = 'flex';
                submitBtn.disabled = true; // Keep submit disabled during recording
            }
            console.log('UI: Recording state (red, pause icon)');
        } 
        // Check if recording is paused (but not stopped)
        else if (recordingState === 'paused') {
            // Recording is paused - show orange with microphone icon (to resume)
            audioControlCenter.classList.remove('recording');
            audioControlCenter.classList.remove('paused');
            audioControlCenter.classList.add('recording-paused');
            audioControlCenter.classList.remove('playback');
            if (iconEl) {
                iconEl.className = 'fa-solid fa-microphone';
            }
            if (audioControlSeparator) audioControlSeparator.style.display = 'block';
            if (audioTimer) audioTimer.style.display = 'block';
            if (deleteBtn) {
                deleteBtn.style.display = 'flex';
                deleteBtn.disabled = false; // Enable delete when paused
            }
            if (submitBtn) {
                submitBtn.style.display = 'flex';
                submitBtn.disabled = false; // Enable submit when paused - will finalize on upload
            }
            console.log('UI: Recording paused state (orange, microphone icon to resume, upload enabled)');
        }
        // Check if we have a completed recording (audioBlob exists)
        else if (audioBlob && playBtn) {
            // Has completed recording - show ready state with play button enabled
            audioControlCenter.classList.remove('recording');
            audioControlCenter.classList.remove('recording-paused');
            audioControlCenter.classList.add('paused');
            audioControlCenter.classList.remove('playback');
            if (iconEl) {
                iconEl.className = 'fa-solid fa-microphone';
            }
            if (audioControlSeparator) audioControlSeparator.style.display = 'block';
            if (audioTimer) audioTimer.style.display = 'block';
            if (deleteBtn) {
                deleteBtn.style.display = 'flex';
                deleteBtn.disabled = false; // Enable delete
            }
            if (submitBtn) {
                submitBtn.style.display = 'flex';
                // Enable submit if audioBlob exists and we're not recording
                submitBtn.disabled = !audioBlob || (pauseBtn && !pauseBtn.disabled);
            }
            console.log('UI: Recording ready state (blue, microphone icon, green submit enabled)');
        }
        // Afleveret (ikke godkendt): kun afspilning fra server
        else if (typeof submittedPlaybackActive !== 'undefined' && submittedPlaybackActive && submittedPlaybackUrl && playBtn) {
            audioControlCenter.classList.remove('recording');
            audioControlCenter.classList.remove('paused');
            audioControlCenter.classList.remove('recording-paused');
            audioControlCenter.classList.add('playback');
            if (iconEl) {
                iconEl.className = 'fa-solid fa-volume-high';
            }
            if (audioControlSeparator) audioControlSeparator.style.display = 'block';
            if (audioTimer) audioTimer.style.display = 'block';
            if (deleteBtn) deleteBtn.style.display = 'none';
            if (submitBtn) submitBtn.style.display = 'none';
            console.log('UI: Submitted playback (server URL)');
        }
        // Check if after submit (playback mode)
        else if (playBtn && !playBtn.disabled && submitBtn && submitBtn.disabled && audioBlob) {
            // Has recording and can play (after submit) - show green with speaker icon
            audioControlCenter.classList.remove('recording');
            audioControlCenter.classList.remove('paused');
            audioControlCenter.classList.remove('recording-paused');
            audioControlCenter.classList.add('playback');
            if (iconEl) {
                iconEl.className = 'fa-solid fa-volume-high';
            }
            if (audioControlSeparator) audioControlSeparator.style.display = 'block';
            if (audioTimer) audioTimer.style.display = 'block';
            if (deleteBtn) deleteBtn.style.display = 'flex';
            if (submitBtn) submitBtn.style.display = 'none'; // Hide submit after sent
            console.log('UI: Playback state (green, speaker icon)');
        } 
        // Default state - no recording
        else {
            // Default state - show blue with microphone icon
            audioControlCenter.classList.remove('recording');
            audioControlCenter.classList.remove('paused');
            audioControlCenter.classList.remove('recording-paused');
            audioControlCenter.classList.remove('playback');
            if (iconEl) {
                iconEl.className = 'fa-solid fa-microphone';
            }
            if (audioControlSeparator) audioControlSeparator.style.display = 'none';
            if (audioTimer) audioTimer.style.display = 'none';
            if (deleteBtn) deleteBtn.style.display = 'none';
            if (submitBtn) submitBtn.style.display = 'none';
            console.log('UI: Default state (blue, microphone icon)');
        }
    };
    
    // Update audio control bar when button states change
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
                console.log('Button state changed');
                updateAudioControlBarUI();
            }
        });
    });
    
    // Observe button state changes
    const buttons = ['user_button_6', 'user_button_7', 'user_button_8', 'user_button_9', 'user_button_10'];
    buttons.forEach(function(buttonId) {
        const button = document.getElementById(buttonId);
        if (button) {
            observer.observe(button, { attributes: true, attributeFilter: ['class'] });
            console.log('Observing button:', buttonId);
        } else {
            console.log('Button not found:', buttonId);
        }
    });
    
    // Initial UI update
    console.log('About to call updateAudioControlBarUI for the first time...');
    var _aciInit = document.getElementById('audioControlIcon');
    console.log('audioControlIcon element exists?', !!_aciInit);
    if (_aciInit) {
        console.log('audioControlIcon current className:', _aciInit.className);
        console.log('audioControlIcon innerHTML:', _aciInit.innerHTML);
    }
    updateAudioControlBarUI();
    console.log('Audio Control Bar initialized successfully');
    _aciInit = document.getElementById('audioControlIcon');
    if (_aciInit) {
        console.log('audioControlIcon after update:', _aciInit.className);
    }
    
    // Test function to verify click works
    window.testAudioControlClick = function() {
        console.log('Testing audio control click...');
        mainActionBtn.click();
    };
    
    // Add a simple test click handler
    mainActionBtn.addEventListener('mousedown', function() {
        console.log('Mouse down on audio control button');
    });
    
    mainActionBtn.addEventListener('mouseup', function() {
        console.log('Mouse up on audio control button');
    });
}

// Keyboard shortcuts for zoom
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey) {
        if (e.key === '+' || e.key === '=') {
            e.preventDefault();
            zoomIn();
        } else if (e.key === '-') {
            e.preventDefault();
            zoomOut();
        } else if (e.key === '0') {
            e.preventDefault();
            resetZoom();
        }
    }
});
