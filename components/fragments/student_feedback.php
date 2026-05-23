<?php
require_once('config.php');

// Check if user is logged in
if (!isset($_SESSION['userid'])) {
    header('Location: login.php');
    exit;
}

// Check if user is a student
if (is_admin()) {
    header('Location: index.php?page=index');
    exit;
}

$student_id = $_SESSION['userid'];

// Get specific feedback ID if provided
$highlight_feedback_id = isset($_GET['feedback_id']) ? intval($_GET['feedback_id']) : null;

// Get all feedback for this student
$feedback = get_student_feedback($student_id);

// Get homework data for each feedback
$homework_data = [];

foreach ($feedback as &$fb) {
    $homework = get_homework($fb['homework_id']);
    if ($homework) {
        $homework_data[$fb['homework_id']] = $homework;
    }
    
    // Convert status to passed/not_passed for backward compatibility
    // Status: 0 = Afventer, 1 = Afvist, 2 = Godkendt
    $fb_status = intval($fb['status'] ?? 0);
    
    if ($fb_status == 2) {
        // Godkendt
        $fb['passed'] = 1;
        $fb['not_passed'] = 0;
    } elseif ($fb_status == 1) {
        // Afvist
        $fb['passed'] = 0;
        $fb['not_passed'] = 1;
    } else {
        // Afventer - check homework_student_response for actual status
        if (isset($fb['homework_response_id'])) {
            $response = $db->where('id', $fb['homework_response_id'])->getOne('homework_student_response', 'passed, not_passed');
            if ($response) {
                $fb['passed'] = intval($response['passed'] ?? 0);
                $fb['not_passed'] = intval($response['not_passed'] ?? 0);
            } else {
                $fb['passed'] = 0;
                $fb['not_passed'] = 0;
            }
        } else {
            $fb['passed'] = 0;
            $fb['not_passed'] = 0;
        }
    }
}
unset($fb); // Break reference

// Sort feedback by date (newest first)
usort($feedback, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});
?>

<style>
/* Modern Container Styling */
.modern-container {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
    padding: 2rem 0;
}

/* Header Styling */
.modern-header {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    text-align: center;
}

/* Feedback Cards */
.feedback-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.feedback-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
}

.feedback-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #667eea, #764ba2, #f093fb, #f5576c);
    border-radius: 20px 20px 0 0;
}

/* New feedback indicator */
.feedback-card.new-feedback::before {
    background: linear-gradient(90deg, #ff6b6b, #ff8e8e, #ffa8a8);
    animation: pulse 2s infinite;
}

.feedback-card.new-feedback {
    border: 2px solid #ff6b6b;
    box-shadow: 0 8px 32px rgba(255, 107, 107, 0.3);
}

/* Highlighted feedback (when coming from specific link) */
.feedback-card.highlighted-feedback {
    border: 3px solid #28a745;
    box-shadow: 0 12px 40px rgba(40, 167, 69, 0.4);
    animation: highlightPulse 2s ease-in-out;
}

.feedback-card.highlighted-feedback::before {
    background: linear-gradient(90deg, #28a745, #34ce57, #5dd878);
    height: 6px;
}

@keyframes highlightPulse {
    0%, 100% {
        box-shadow: 0 12px 40px rgba(40, 167, 69, 0.4);
    }
    50% {
        box-shadow: 0 12px 50px rgba(40, 167, 69, 0.6);
    }
}

.new-feedback-badge {
    position: absolute;
    top: 1rem;
    right: 1rem;
    background: linear-gradient(135deg, #ff6b6b, #ff5252);
    color: white;
    padding: 0.3rem 0.8rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 600;
    box-shadow: 0 4px 15px rgba(255, 107, 107, 0.4);
    animation: bounce 1s infinite;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.7; }
    100% { opacity: 1; }
}

@keyframes bounce {
    0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
    40% { transform: translateY(-5px); }
    60% { transform: translateY(-3px); }
}

/* Card Header */
.card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1.5rem;
}

.card-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #2c3e50;
    margin: 0;
    flex: 1;
}

.feedback-date {
    color: #6c757d;
    font-size: 0.9rem;
    font-weight: 500;
}

/* Feedback Content */
.feedback-content {
    margin-bottom: 1.5rem;
}

.feedback-text {
    font-size: 1.1rem;
    line-height: 1.6;
    color: #555;
    margin-bottom: 1rem;
    background: #f8f9fa;
    padding: 1rem;
    border-radius: 10px;
    border-left: 4px solid #667eea;
}

/* Audio Player */
.audio-player {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 1rem;
    margin-bottom: 1rem;
}

.clickable-audio {
    cursor: pointer;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.clickable-audio:hover {
    background: #e9ecef;
    border-color: #667eea;
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.2);
}

.clickable-audio.playing {
    background: linear-gradient(135deg, #e3f2fd, #bbdefb);
    border-color: #2196f3;
    box-shadow: 0 4px 15px rgba(33, 150, 243, 0.3);
}

.audio-status {
    color: #667eea;
    font-weight: 600;
    margin-left: 0.5rem;
}

.clickable-audio.playing .audio-status {
    color: #2196f3;
}

.audio-player audio {
    width: 100%;
    border-radius: 5px;
}

/* Image Feedback */
.image-feedback {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 1rem;
    margin-bottom: 1rem;
}

.image-container {
    position: relative;
    display: inline-block;
    cursor: pointer;
    border-radius: 8px;
    overflow: hidden;
    transition: all 0.3s ease;
}

.image-container:hover {
    transform: scale(1.02);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.feedback-image {
    max-width: 200px;
    max-height: 150px;
    width: 100%;
    height: auto;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.image-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.7);
    color: white;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: all 0.3s ease;
    border-radius: 8px;
}

.image-container:hover .image-overlay {
    opacity: 1;
}

.image-overlay i {
    font-size: 2rem;
    margin-bottom: 0.5rem;
}

.image-overlay span {
    font-size: 0.9rem;
    font-weight: 600;
}

/* Homework Info */
.homework-info {
    background: linear-gradient(135deg, #e3f2fd, #bbdefb);
    border-radius: 10px;
    padding: 1rem;
    margin-bottom: 1rem;
    border-left: 4px solid #2196f3;
}

.homework-name {
    font-weight: 600;
    color: #1976d2;
    margin-bottom: 0.5rem;
}

.homework-deadline {
    color: #666;
    font-size: 0.9rem;
}

/* Status Badges */
.status-badge {
    display: inline-block;
    padding: 0.4rem 0.8rem;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    margin-right: 0.5rem;
    margin-bottom: 0.5rem;
}

.status-approved {
    background: linear-gradient(135deg, #4caf50, #45a049);
    color: white;
}

.status-rejected {
    background: linear-gradient(135deg, #f44336, #d32f2f);
    color: white;
}

.status-pending {
    background: linear-gradient(135deg, #ff9800, #f57c00);
    color: white;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    background: rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.empty-state-icon {
    font-size: 4rem;
    margin-bottom: 1rem;
    opacity: 0.5;
}

.empty-state-title {
    font-size: 2rem;
    font-weight: 700;
    color: #34495e;
    margin-bottom: 1rem;
}

.empty-state-text {
    font-size: 1.1rem;
    color: #6c757d;
}

/* Responsive Design */
@media (max-width: 768px) {
    .modern-container {
        padding: 1rem 0;
    }
    
    .modern-header {
        padding: 1.5rem;
    }
    
    .feedback-card {
        padding: 1.5rem;
    }
    
    .card-title {
        font-size: 1.3rem;
    }
    
    .new-feedback-badge {
        top: 0.5rem;
        right: 0.5rem;
        font-size: 0.7rem;
        padding: 0.2rem 0.6rem;
    }
}
</style>

<div class="modern-container">
    <!-- Header Section -->
    <div class="modern-header fade-in">
        <h1 style="font-weight: 700; color: #2c3e50; font-size: 2.5rem; margin-bottom: 1rem;">
            <i class="fas fa-star me-3" style="color: #ffc107;"></i>
            Feedback
        </h1>
        <p style="color: #6c757d; font-size: 1.1rem; margin: 0;">
            <i class="fas fa-user me-2"></i>
            Se feedback fra dine lærere og forbedre dig
        </p>
        <div style="color: #28a745; font-size: 0.9rem; margin-top: 0.5rem;">
            <i class="fas fa-sort-amount-down me-2"></i>
            Sorteret efter nyeste feedback først
        </div>
    </div>

    <!-- Feedback List -->
    <div class="container">
        <?php if (empty($feedback)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">💬</div>
                <h3 class="empty-state-title">Ingen feedback endnu!</h3>
                <p class="empty-state-text">Din lærer har endnu ikke givet feedback på dine afleveringer.</p>
            </div>
        <?php else: ?>
            <?php foreach ($feedback as $index => $fb): ?>
                <?php 
                $homework = $homework_data[$fb['homework_id']] ?? null;
                $is_new = $fb['is_new'] ?? false;
                $is_highlighted = ($highlight_feedback_id && $fb['id'] == $highlight_feedback_id);
                
                // Get status from feedback (already updated in loop above if needed)
                $fb_passed = intval($fb['passed'] ?? 0);
                $fb_not_passed = intval($fb['not_passed'] ?? 0);
                ?>
                <div class="feedback-card fade-in <?php echo $is_new ? 'new-feedback' : ''; ?> <?php echo $is_highlighted ? 'highlighted-feedback' : ''; ?>" 
                     id="feedback-<?php echo $fb['id']; ?>"
                     style="animation-delay: <?php echo $index * 0.1; ?>s;">
                    
                    <?php if ($is_new): ?>
                        <div class="new-feedback-badge">
                            <i class="fas fa-bell me-1"></i>Ny Feedback
                        </div>
                    <?php endif; ?>
                    
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-comment-dots me-2"></i>
                            Feedback
                        </h3>
                        <div class="feedback-date">
                            <i class="fas fa-clock me-1"></i>
                            <?php echo date('d. M Y, H:i', strtotime($fb['created_at'])); ?>
                        </div>
                    </div>

                    <?php if ($homework): ?>
                        <div class="homework-info">
                            <div class="homework-name">
                                <i class="fas fa-book me-2"></i>
                                <?php echo htmlspecialchars($homework['homework_name']); ?>
                            </div>
                            <div class="homework-deadline">
                                <i class="fas fa-calendar me-1"></i>
                                Deadline: <?php echo date('d. M Y, H:i', strtotime($homework['deadline'])); ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="feedback-content">
                        <?php if (!empty($fb['feedback_text'])): ?>
                            <div class="feedback-text">
                                <i class="fas fa-quote-left me-2" style="color: #667eea;"></i>
                                <?php echo nl2br(htmlspecialchars($fb['feedback_text'])); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($fb['picture_file'])): 
                            $picture_path = get_assignment_path($fb['picture_file'], $fb['organisation_id'], $fb['course_id'], 'feedback', $fb['homework_response_id']);
                        ?>
                            <div class="image-feedback">
                                <i class="fas fa-image me-2" style="color: #28a745;"></i>
                                <strong>Billedfeedback:</strong>
                                <div class="image-container" onclick="openImageModal(this)">
                                    <img src="<?php echo $picture_path; ?>" 
                                         alt="Feedback billede" 
                                         class="feedback-image clickable-image">
                                    <div class="image-overlay">
                                        <i class="fas fa-search-plus"></i>
                                        <span>Klik for at forstørre</span>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($fb['audio_file'])): 
                            $feedback_audio_path = koran_assignment_audio_url_for_feedback_id((int) $fb['id']);
                        ?>
                            <div class="audio-player clickable-audio" onclick="toggleAudio(this)">
                                <i class="fas fa-volume-up me-2"></i>
                                <strong>Lydfeedback:</strong>
                                <span class="audio-status">Klik for at afspille</span>
                                <audio controls style="margin-top: 0.5rem; display: none;">
                                    <source src="<?php echo htmlspecialchars($feedback_audio_path, ENT_QUOTES, 'UTF-8'); ?>" type="audio/mpeg">
                                    Din browser understøtter ikke lydafspilning.
                                </audio>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="status-badges">
                        <?php if ($fb_passed == 1): ?>
                            <span class="status-badge status-approved">
                                <i class="fas fa-check me-1"></i>Godkendt
                            </span>
                        <?php elseif ($fb_not_passed == 1): ?>
                            <span class="status-badge status-rejected">
                                <i class="fas fa-times me-1"></i>Afvist
                            </span>
                        <?php else: ?>
                            <span class="status-badge status-pending">
                                <i class="fas fa-clock me-1"></i>Afventer
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Image Modal -->
<div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="imageModalLabel">Feedback Billede</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <img id="modalImage" src="" alt="Feedback billede" class="img-fluid" style="max-height: 70vh; border-radius: 8px;">
            </div>
        </div>
    </div>
</div>

<script>
// Mark feedback as read when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Mark all feedback as read
    fetch('ajax/mark_feedback_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            student_id: <?php echo $student_id; ?>
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            console.log('Feedback marked as read');
        }
    })
    .catch(error => {
        console.error('Error marking feedback as read:', error);
    });

    // Add animation to cards
    const cards = document.querySelectorAll('.feedback-card');
    cards.forEach((card, index) => {
        card.style.animationDelay = `${index * 0.1}s`;
    });
});

// Audio player functionality
function toggleAudio(element) {
    const audio = element.querySelector('audio');
    const status = element.querySelector('.audio-status');
    const icon = element.querySelector('i');
    
    if (audio.paused) {
        // Stop all other audio players
        document.querySelectorAll('audio').forEach(a => {
            if (a !== audio) {
                a.pause();
                a.currentTime = 0;
                const otherElement = a.closest('.clickable-audio');
                if (otherElement) {
                    otherElement.classList.remove('playing');
                    const otherStatus = otherElement.querySelector('.audio-status');
                    const otherIcon = otherElement.querySelector('i');
                    if (otherStatus) otherStatus.textContent = 'Klik for at afspille';
                    if (otherIcon) otherIcon.className = 'fas fa-volume-up me-2';
                }
            }
        });
        
        // Play current audio
        audio.play();
        element.classList.add('playing');
        status.textContent = 'Afspiller...';
        icon.className = 'fas fa-volume-up me-2 fa-pulse';
        
        // Update status when playing
        audio.addEventListener('playing', function() {
            status.textContent = 'Afspiller...';
            icon.className = 'fas fa-volume-up me-2 fa-pulse';
        });
        
        // Update status when paused
        audio.addEventListener('pause', function() {
            element.classList.remove('playing');
            status.textContent = 'Klik for at afspille';
            icon.className = 'fas fa-volume-up me-2';
        });
        
        // Update status when ended
        audio.addEventListener('ended', function() {
            element.classList.remove('playing');
            status.textContent = 'Klik for at afspille';
            icon.className = 'fas fa-volume-up me-2';
        });
        
    } else {
        // Pause current audio
        audio.pause();
        element.classList.remove('playing');
        status.textContent = 'Klik for at afspille';
        icon.className = 'fas fa-volume-up me-2';
    }
}

// Image modal functionality
function openImageModal(element) {
    const img = element.querySelector('.feedback-image');
    const modalImage = document.getElementById('modalImage');
    const imageModal = new bootstrap.Modal(document.getElementById('imageModal'));
    
    modalImage.src = img.src;
    imageModal.show();
}

// Scroll to highlighted feedback if feedback_id is provided
<?php if ($highlight_feedback_id): ?>
document.addEventListener('DOMContentLoaded', function() {
    const highlightedFeedback = document.getElementById('feedback-<?php echo $highlight_feedback_id; ?>');
    if (highlightedFeedback) {
        // Small delay to ensure page is fully loaded
        setTimeout(function() {
            highlightedFeedback.scrollIntoView({ 
                behavior: 'smooth', 
                block: 'center' 
            });
            
            // Add extra highlight flash
            highlightedFeedback.style.transition = 'all 0.3s ease';
            setTimeout(function() {
                highlightedFeedback.style.transform = 'scale(1.02)';
                setTimeout(function() {
                    highlightedFeedback.style.transform = 'scale(1)';
                }, 200);
            }, 100);
        }, 300);
    }
});
<?php endif; ?>
</script>
