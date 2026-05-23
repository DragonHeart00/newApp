/**
 * view_homework legacy audio + page playback + ayah highlight bundle.
 *
 * Contains:
 *   - playAudio / playAudioButton (submission history audio buttons)
 *   - testAudioUrl / testSimpleAudio / testPlayQuranAudio / testDirectAudio (debug helpers)
 *   - playQuranAudio (per-ayah toggle playback, used by older entry points)
 *   - removeAllAyahHighlights / highlightAyah / highlightMushafAyah
 *   - playWholePage (sequential page playback) and currentPagePlayback controller
 *
 * Globals exposed (intentional, to keep parity with the original inline script):
 *   currentAudiox, currentButton, currentQuranAudio, currentPlayingUrl,
 *   currentPagePlayback, isPlayingPage.
 */

        // Function to play student handin audio
function playAudio(button) {
    var audioSrc1 = button.getAttribute('data-audio');
    var audio1 = new Audio(audioSrc1);
    audio1.play();
}



var currentAudiox = null;
var currentButton = null;

function playAudioButton(button) {
    var audioSrc1 = button.getAttribute('data-audio');

    if (button.getAttribute('data-playing') === 'true') {
        if (currentAudiox) {
            currentAudiox.pause();
            currentAudiox.currentTime = 0;
        }
        button.setAttribute('data-playing', 'false');
        button.innerHTML = '<i class="fas fa-play"></i><span class="hidden-text"> Afspil </span>';
    } else {
        if (currentAudiox) {
            currentAudiox.pause();
            currentAudiox.currentTime = 0;
            if (currentButton) {
                currentButton.setAttribute('data-playing', 'false');
                currentButton.innerHTML = '<i class="fas fa-play"></i><span class="hidden-text"> Afspil </span>';
            }
        }
        currentAudiox = new Audio(audioSrc1);
        currentAudiox.play();
        button.setAttribute('data-playing', 'true');
        button.innerHTML = '<i class="fas fa-stop"></i><span class="hidden-text"> Stop </span>';
        currentButton = button;

        currentAudiox.addEventListener('ended', function() {
            button.setAttribute('data-playing', 'false');
            button.innerHTML = '<i class="fas fa-play"></i><span class="hidden-text"> Afspil </span>';
        });
    }
}

// Global variable for current Quran audio
var currentQuranAudio = null;
var currentPlayingUrl = null;

// Test function to debug audio issues
function testAudioUrl(url) {
    console.log('Testing audio URL:', url);
    var testAudio = new Audio(url);
    
    testAudio.addEventListener('loadstart', function() {
        console.log('Audio loading started');
    });
    
    testAudio.addEventListener('canplaythrough', function() {
        console.log('Audio can play through - ready to play');
    });
    
    testAudio.addEventListener('error', function(e) {
        console.log('Audio error:', e);
        console.log('Error code:', testAudio.error ? testAudio.error.code : 'Unknown');
    });
    
    testAudio.addEventListener('loadeddata', function() {
        console.log('Audio data loaded');
    });
    
    testAudio.addEventListener('loadedmetadata', function() {
        console.log('Audio metadata loaded');
    });
    
    testAudio.load();
    
    return testAudio;
}

// Simple test function to verify audio works
function testSimpleAudio() {
    console.log('Testing simple audio playback...');
    var testUrl = 'https://verses.quran.com/AbdulBaset/Murattal/mp3/002001.mp3';
    var audio = new Audio(testUrl);
    
    audio.addEventListener('canplaythrough', function() {
        console.log('Audio ready, attempting to play...');
        audio.play().then(function() {
            console.log('SUCCESS: Audio played successfully!');
        }).catch(function(error) {
            console.log('ERROR: Could not play audio:', error);
        });
    });
    
    audio.addEventListener('error', function(e) {
        console.log('ERROR: Audio failed to load:', e);
    });
    
    audio.load();
}

// Test function for the actual playQuranAudio function
function testPlayQuranAudio() {
    console.log('Testing playQuranAudio function...');
    var testUrl = 'https://verses.quran.com/AbdulBaset/Murattal/mp3/002001.mp3';
    playQuranAudio(testUrl);
}

// Ultra simple test - just create and play audio directly
function testDirectAudio() {
    console.log('Testing direct audio creation and play...');
    var audio = new Audio('https://verses.quran.com/AbdulBaset/Murattal/mp3/002001.mp3');
    audio.play().then(function() {
        console.log('SUCCESS: Direct audio play worked!');
    }).catch(function(error) {
        console.log('ERROR: Direct audio play failed:', error);
    });
}

// Function to play Quran audio for individual ayahs with toggle behavior
function playQuranAudio(audioUrl) {
    if (!audioUrl) {
        console.log('No audio URL provided');
        return;
    }
    
    console.log('Attempting to play audio:', audioUrl);
    
    // Stop any page playback first
    if (currentPagePlayback && currentPagePlayback.isPlaying) {
        currentPagePlayback.stop();
    }
    
    // Stop and remove all audio elements created by playQuranAudioNew
    document.querySelectorAll('audio').forEach(function(otherAudio) {
        if(otherAudio.id && otherAudio.id.startsWith('quranAudio_')) {
            otherAudio.pause();
            otherAudio.currentTime = 0;
            otherAudio.remove();
        }
    });
    
    // If clicking the same ayah that's currently playing, stop it (toggle off)
    if (currentQuranAudio && currentPlayingUrl === audioUrl && !currentQuranAudio.paused) {
        console.log('Stopping currently playing audio (same ayah - toggle off)');
        currentQuranAudio.pause();
        currentQuranAudio.currentTime = 0;
        currentQuranAudio = null;
        currentPlayingUrl = null;
        // Remove any highlights
        removeAllAyahHighlights();
        return;
    }
    
    // Stop any currently playing audio (different ayah)
    if (currentQuranAudio) {
        console.log('Stopping previous audio (different ayah)');
        currentQuranAudio.pause();
        currentQuranAudio.currentTime = 0;
        currentQuranAudio = null;
        currentPlayingUrl = null;
        // Remove any highlights
        removeAllAyahHighlights();
    }
    
    // Create a fresh audio object for the new audio
    currentQuranAudio = new Audio();
    currentPlayingUrl = audioUrl;
    
    // Set up event listeners
    currentQuranAudio.addEventListener('loadstart', function() {
        console.log('Audio loading started:', audioUrl);
    });
    
    currentQuranAudio.addEventListener('loadeddata', function() {
        console.log('Audio data loaded:', audioUrl);
    });
    
    currentQuranAudio.addEventListener('canplaythrough', function() {
        console.log('Audio ready to play:', audioUrl);
    });
    
    currentQuranAudio.addEventListener('error', function(e) {
        console.log('Audio loading error:', e);
        console.log('Audio error code:', currentQuranAudio.error ? currentQuranAudio.error.code : 'Unknown');
        var errorText = 'Audio loading fejl: ';
        if (currentQuranAudio && currentQuranAudio.error) {
            switch(currentQuranAudio.error.code) {
                case 1: errorText += 'Download afbrudt'; break;
                case 2: errorText += 'Netværks fejl'; break;
                case 3: errorText += 'Audio dekoding fejl'; break;
                case 4: errorText += 'Audio format ikke understøttet'; break;
                default: errorText += 'Ukendt fejl (' + currentQuranAudio.error.code + ')';
            }
        }
        alert(errorText + '\nURL: ' + audioUrl);
        currentQuranAudio = null;
        currentPlayingUrl = null;
        removeAllAyahHighlights();
    });
    
    currentQuranAudio.addEventListener('ended', function() {
        console.log('Audio ended');
        removeAllAyahHighlights();
        currentQuranAudio = null;
        currentPlayingUrl = null;
    });
    
    // Set source
    currentQuranAudio.src = audioUrl;
    
    // Add a small delay to ensure the audio is ready
    setTimeout(function() {
        if (currentQuranAudio && currentQuranAudio.src === audioUrl) {
            console.log('Attempting to play after delay...');
            
            // Try to play
            var playPromise = currentQuranAudio.play();
            
            if (playPromise !== undefined) {
                playPromise.then(function() {
                    console.log('Audio started playing successfully');
                }).catch(function(error) {
                    console.log('Error playing audio:', error);
                    console.log('Audio URL:', audioUrl);
                    console.log('Error details:', error.name, error.message);
                    
                    // More user-friendly error handling
                    var errorMessage = 'Audio fejl: ';
                    if (error.name === 'NotSupportedError') {
                        errorMessage += 'Audio format ikke understøttet';
                    } else if (error.name === 'NotAllowedError') {
                        errorMessage += 'Autoplay blokeret - prøv igen';
                    } else if (error.name === 'AbortError') {
                        errorMessage += 'Afspilning afbrudt - prøv igen';
                    } else {
                        errorMessage += error.message || 'Ukendt fejl';
                    }
                    
                    alert(errorMessage + '\nURL: ' + audioUrl);
                    currentQuranAudio = null;
                    currentPlayingUrl = null;
                });
            }
        }
    }, 100); // 100ms delay
}

// Function to remove all ayah highlights
function removeAllAyahHighlights() {
    // Remove highlights from regular ayahs
    var allAyahs = document.querySelectorAll('.ayah-verse');
    allAyahs.forEach(function(ayah) {
        ayah.style.background = '#fafafa';
        ayah.style.border = 'none';
        ayah.style.boxShadow = 'none';
    });
    
    // Remove highlights from Mushaf ayahs
    var mushafAyahs = document.querySelectorAll('.mushaf-ayah');
    mushafAyahs.forEach(function(ayah) {
        ayah.style.background = 'transparent';
        ayah.style.border = 'none';
        ayah.style.boxShadow = 'none';
        ayah.style.animation = 'none';
    });
    
    // Remove highlights from all homework text content
    var allHomeworkText = document.querySelectorAll('.homework_text');
    allHomeworkText.forEach(function(text) {
        // Only reset if it has been highlighted (has background color)
        if (text.style.background && text.style.background !== 'transparent' && text.style.background !== '') {
            text.style.background = 'transparent';
            text.style.border = 'none';
            text.style.boxShadow = 'none';
            text.style.borderRadius = '';
            text.style.padding = '';
        }
    });
}

// Function to highlight the currently playing ayah or content
function highlightAyah(element) {
    // Remove previous highlights from all homework content
    removeAllAyahHighlights();
    
    // Determine the correct background color based on element type
    var backgroundColor = '#e8f5e8';
    var borderColor = '#28a745';
    
    // If it's in a range container, use different colors
    if (element.closest('.ayah-range-container')) {
        backgroundColor = '#e8f5e8';
        borderColor = '#28a745';
    }
    // If it's regular homework content (not Quran), use blue theme
    else if (!element.getAttribute('data-ayah')) {
        backgroundColor = '#e3f2fd';
        borderColor = '#2196f3';
    }
    
    // Apply highlight
    element.style.background = backgroundColor;
    element.style.border = '2px solid ' + borderColor;
    element.style.borderRadius = '4px';
    element.style.padding = '8px';
    element.style.boxShadow = '0 2px 8px rgba(0,0,0,0.1)';
    
    // Remove highlight when audio ends (handled by playQuranAudio function)
    // Or remove after 5 seconds as fallback
    setTimeout(function() {
        if (element.style.background === backgroundColor) {
            element.style.background = element.classList.contains('ayah-verse') ? '#fafafa' : 'transparent';
            element.style.border = 'none';
            element.style.boxShadow = 'none';
        }
    }, 5000);
}

// Special highlight function for Mushaf-style ayahs
function highlightMushafAyah(element) {
    // Remove previous highlights from all mushaf ayahs
    var allMushafAyahs = document.querySelectorAll('.mushaf-ayah');
    allMushafAyahs.forEach(function(ayah) {
        ayah.style.background = 'transparent';
        ayah.style.boxShadow = 'none';
        ayah.style.transform = 'scale(1)';
        ayah.style.border = 'none';
    });
    
    // Highlight current ayah with golden glow effect
    element.style.background = 'linear-gradient(145deg, rgba(212,175,55,0.25), rgba(212,175,55,0.15))';
    element.style.boxShadow = '0 0 15px rgba(212,175,55,0.6), inset 0 1px 3px rgba(255,255,255,0.3)';
    element.style.transform = 'scale(1.05)';
    element.style.border = 'none';
    element.style.borderRadius = '6px';
    
    // Add a subtle pulse effect
    element.style.animation = 'mushafPulse 2s ease-in-out';
    
    // Remove highlight after 4 seconds for mushaf style
    setTimeout(function() {
        element.style.background = 'transparent';
        element.style.boxShadow = 'none';
        element.style.transform = 'scale(1)';
        element.style.border = 'none';
        element.style.animation = 'none';
    }, 4000);
}

// Global variables for page playback
let currentPagePlayback = null;
let isPlayingPage = false;

// Function to play a whole page sequentially
function playWholePage(pages) {
    // Stop any current page playback
    if (currentPagePlayback) {
        currentPagePlayback.stop();
    }
    
    // Stop any individual ayah playback
    if (currentQuranAudio) {
        currentQuranAudio.pause();
        currentQuranAudio.currentTime = 0;
        currentQuranAudio = null;
        currentPlayingUrl = null;
        removeAllAyahHighlights();
    }
    
    // Get all ayahs from all pages
    let allAyahs = [];
    pages.forEach(function(pageNum) {
        // Get all page-ayah elements for this page
        const pageElements = document.querySelectorAll(`[data-ayah]:not([data-ayah=""])`)
        pageElements.forEach(function(element) {
            const ayahKey = element.getAttribute('data-ayah');
            const audioUrl = element.getAttribute('data-audio');
            if (ayahKey && audioUrl) {
                allAyahs.push({
                    key: ayahKey,
                    url: audioUrl,
                    element: element
                });
            }
        });
    });
    
    if (allAyahs.length === 0) {
        alert('Ingen ayahs fundet at afspille');
        return;
    }
    
    // Create playback controller
    currentPagePlayback = {
        ayahs: allAyahs,
        currentIndex: 0,
        audio: null,
        isPlaying: false,
        
        play: function() {
            if (this.currentIndex >= this.ayahs.length) {
                this.stop();
                return;
            }
            
            const currentAyah = this.ayahs[this.currentIndex];
            this.isPlaying = true;
            
            // Highlight current ayah
            if (currentAyah.element.classList.contains('mushaf-ayah')) {
                highlightMushafAyah(currentAyah.element);
            } else {
                highlightAyah(currentAyah.element);
            }
            
            // Create and play audio
            this.audio = new Audio(currentAyah.url);
            
            this.audio.onended = () => {
                this.currentIndex++;
                this.play(); // Play next ayah
            };
            
            this.audio.onerror = () => {
                console.log('Error playing audio for ayah:', currentAyah.key);
                this.currentIndex++;
                this.play(); // Skip to next ayah
            };
            
            this.audio.play().catch(error => {
                console.log('Audio play error:', error);
                this.currentIndex++;
                this.play(); // Skip to next ayah
            });
        },
        
        stop: function() {
            this.isPlaying = false;
            if (this.audio) {
                this.audio.pause();
                this.audio = null;
            }
            
            // Remove all highlights
            document.querySelectorAll('.page-ayah, .mushaf-ayah').forEach(function(element) {
                element.style.background = 'transparent';
                element.style.border = 'none';
                element.style.transform = 'scale(1)';
            });
            
            currentPagePlayback = null;
        }
    };
    
    // Start playback
    currentPagePlayback.play();
    
    // Update button text
    const playButton = event.target;
    playButton.innerHTML = '<i class="fas fa-stop me-2"></i>Stop Afspilning';
    playButton.onclick = function() {
        currentPagePlayback.stop();
        playButton.innerHTML = '<i class="fas fa-play me-2"></i>Afspil Hele Side';
        playButton.onclick = function() { playWholePage(pages); };
    };
}
