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
$homeworks = get_homeworks();
$student_responses = get_student_responses();
if (!is_array($student_responses)) {
    $student_responses = [];
}
$student_feedbacks = get_student_feedback($student_id);
if (!is_array($student_feedbacks)) {
    $student_feedbacks = [];
}

// Sort homeworks by priority and deadline
usort($homeworks, function($a, $b) use ($student_responses) {
    $now = time();
    $a_deadline = strtotime($a['deadline']);
    $b_deadline = strtotime($b['deadline']);
    $a_start = strtotime($a['start_date']);
    $b_start = strtotime($b['start_date']);
    
    // Check if homework is upcoming (not started yet)
    $a_upcoming = $a_start > $now;
    $b_upcoming = $b_start > $now;
    
    // Check if homework is submitted
    $a_submitted = false;
    $b_submitted = false;
    foreach ($student_responses as $response) {
        if ($response['homework_id'] == $a['id']) {
            $a_submitted = true;
            break;
        }
    }
    foreach ($student_responses as $response) {
        if ($response['homework_id'] == $b['id']) {
            $b_submitted = true;
            break;
        }
    }
    
    // Priority order:
    // 1. Upcoming (not started) - by start date
    // 2. Not submitted (active/overdue) - by deadline
    // 3. Submitted - by deadline
    
    if ($a_upcoming && !$b_upcoming) return -1;
    if (!$a_upcoming && $b_upcoming) return 1;
    if ($a_upcoming && $b_upcoming) {
        return $a_start - $b_start; // Upcoming by start date
    }
    
    if (!$a_submitted && $b_submitted) return -1;
    if ($a_submitted && !$b_submitted) return 1;
    
    // Both same category, sort by deadline
    return $a_deadline - $b_deadline;
});
?>

<style>
/* Include theme colors */
@import url('../assets/css/theme-colors.css');
@import url('../assets/css/celebration-modal.css');

/* Modern Container Styling - Student Theme */
.modern-container {
    background: var(--student-bg-main);
    min-height: 100vh;
    padding: 0;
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

/* Filter Tabs */
.filter-tabs {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 1rem;
    margin-bottom: 2rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.tab-buttons {
    display: flex;
    justify-content: center;
    gap: 1rem;
    flex-wrap: wrap;
}

.tab-button {
    background: transparent;
    border: 2px solid #e9ecef;
    color: #6c757d;
    padding: 0.75rem 1.5rem;
    border-radius: 25px;
    font-weight: 600;
    transition: all 0.3s ease;
    cursor: pointer;
}

.tab-button.active {
    background: linear-gradient(135deg, #007bff, #0056b3);
    border-color: #007bff;
    color: white;
    box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
}

.tab-button:hover:not(.active) {
    border-color: #007bff;
    color: #007bff;
}

/* Homework Grid */
.homework-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 2rem;
    margin-bottom: 2rem;
}

/* Homework Cards */
.homework-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 2rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.homework-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
}

.homework-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #007bff, #0056b3);
}

/* Status Indicators */
.status-indicator {
    display: inline-flex;
    align-items: center;
    padding: 0.5rem 1rem;
    border-radius: 25px;
    font-size: 0.85rem;
    font-weight: 600;
    margin-bottom: 1rem;
}

.status-pending {
    background: linear-gradient(135deg, #fff3cd, #ffeaa7);
    color: #856404;
    border: 1px solid #ffeaa7;
}

.status-active {
    background: linear-gradient(135deg, #d4edda, #c3e6cb);
    color: #155724;
    border: 1px solid #c3e6cb;
}

.status-completed {
    background: linear-gradient(135deg, #cce5ff, #b3d9ff);
    color: #004085;
    border: 1px solid #b3d9ff;
}

.status-submitted {
    background: linear-gradient(135deg, #d1ecf1, #bee5eb);
    color: #0c5460;
    border: 1px solid #bee5eb;
}

.status-rejected {
    background: linear-gradient(135deg, #f8d7da, #f5c6cb);
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.status-overdue {
    background: linear-gradient(135deg, #f8d7da, #f5c6cb);
    color: #721c24;
    border: 1px solid #f5c6cb;
}

/* Card Header */
.card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.card-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #2c3e50;
    margin: 0;
    flex: 1;
}

.card-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: linear-gradient(135deg, #007bff, #0056b3);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
    margin-left: 1rem;
}

/* Card Content */
.card-content {
    margin-bottom: 1.5rem;
}

.card-description {
    color: #6c757d;
    font-size: 1rem;
    line-height: 1.5;
    margin-bottom: 1rem;
}

.card-meta {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 1rem;
}

.meta-item {
    display: flex;
    align-items: center;
    color: #6c757d;
    font-size: 0.9rem;
}

.meta-item i {
    margin-right: 0.5rem;
    color: #007bff;
}

/* Progress Bar */
.progress-container {
    margin-bottom: 1.5rem;
}

.progress-label {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
    color: #6c757d;
}

.progress-bar {
    width: 100%;
    height: 8px;
    background: #e9ecef;
    border-radius: 4px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(135deg, #28a745, #20c997);
    border-radius: 4px;
    transition: width 0.3s ease;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.action-button {
    flex: 1;
    min-width: 120px;
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 25px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
}

.action-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0, 123, 255, 0.4);
    color: white;
    text-decoration: none;
}

.action-button.secondary {
    background: linear-gradient(135deg, #6c757d, #495057);
    box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
}

.action-button.secondary:hover {
    box-shadow: 0 6px 20px rgba(108, 117, 125, 0.4);
}

.action-button.success {
    background: linear-gradient(135deg, #28a745, #20c997);
    box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
}

.action-button.success:hover {
    box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
}

.action-button i {
    margin-right: 0.5rem;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 3rem 2rem;
    color: #6c757d;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.empty-state i {
    font-size: 4rem;
    margin-bottom: 1rem;
    opacity: 0.5;
    color: #007bff;
}

.empty-state h3 {
    margin-bottom: 0.5rem;
    color: #495057;
}

/* Responsive Design */
@media (max-width: 768px) {
    .modern-container {
        padding: 0;
    }
    
    .modern-header,
    .filter-tabs {
        padding: 1rem;
        margin-bottom: 1rem;
    }
    
    .homework-card {
        padding: 0.75rem;
        margin-bottom: 0.5rem;
    }
    
    .homework-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 0.5rem;
        padding: 0 0.5rem;
    }
    
    .tab-buttons {
        flex-direction: row;
        flex-wrap: wrap;
        justify-content: center;
    }
    
    .tab-button {
        flex: 1 1 auto;
        min-width: 80px;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .card-meta {
        grid-template-columns: 1fr;
    }
}

/* Animation Classes */
.fade-in {
    animation: fadeIn 0.6s ease-in;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.slide-in-left {
    animation: slideInLeft 0.6s ease-out;
}

@keyframes slideInLeft {
    from {
        opacity: 0;
        transform: translateX(-30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.slide-in-right {
    animation: slideInRight 0.6s ease-out;
}

@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

/* Mobile Responsive Styles */
@media (max-width: 768px) {
    .modern-container {
        padding: 0;
    }
    
    .modern-header {
        padding: 1rem 0.75rem;
        border-radius: 12px;
        margin-bottom: 1rem;
    }
    
    .modern-header h1 {
        font-size: 1.75rem !important;
    }
    
    .modern-header p {
        font-size: 0.95rem !important;
    }
    
    .filter-tabs {
        padding: 0.75rem;
        border-radius: 12px;
        margin-bottom: 1rem;
    }
    
    .tab-buttons {
        gap: 0.5rem;
    }
    
    .tab-button {
        padding: 0.5rem 1rem;
        font-size: 0.85rem;
        flex: 1 1 auto;
        min-width: 80px;
    }
    
    .homework-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 0.5rem;
        padding: 0 0.5rem;
    }
    
    .homework-card {
        padding: 0.75rem;
        border-radius: 10px;
    }
    
    .homework-card:hover {
        transform: none;
    }
    
    .card-header {
        flex-direction: column;
        align-items: center;
        gap: 0.5rem;
        text-align: center;
    }
    
    .card-title {
        font-size: 1rem;
        line-height: 1.3;
    }
    
    .card-icon {
        width: 35px;
        height: 35px;
        font-size: 1rem;
        margin-left: 0;
    }
    
    .status-indicator {
        font-size: 0.7rem;
        padding: 0.35rem 0.65rem;
        margin-bottom: 0.5rem;
    }
    
    .status-indicator i {
        font-size: 0.65rem;
        margin-right: 0.3rem;
    }
    
    .card-description {
        font-size: 0.8rem;
        line-height: 1.4;
        margin-bottom: 0.5rem;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .card-meta {
        grid-template-columns: 1fr;
        gap: 0.3rem;
    }
    
    .meta-item {
        font-size: 0.7rem;
    }
    
    .meta-item i {
        font-size: 0.65rem;
        margin-right: 0.3rem;
    }
    
    .progress-container {
        margin-bottom: 0.75rem;
    }
    
    .progress-label {
        font-size: 0.7rem;
        margin-bottom: 0.3rem;
    }
    
    .progress-bar {
        height: 5px;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 0.4rem;
    }
    
    .action-button {
        padding: 0.5rem 0.75rem;
        font-size: 0.75rem;
        min-width: auto;
    }
    
    .action-button i {
        font-size: 0.7rem;
        margin-right: 0.3rem;
    }
    
    .card-actions {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .action-btn {
        width: 100%;
        justify-content: center;
    }
    
    .progress-bar-container {
        height: 6px;
    }
}

@media (max-width: 480px) {
    .modern-header h1 {
        font-size: 1.5rem !important;
    }
    
    .tab-button {
        font-size: 0.8rem;
        padding: 0.4rem 0.8rem;
    }
    
    .homework-card {
        padding: 1rem;
    }
    
    .card-title {
        font-size: 1.1rem;
    }
    
    .status-indicator {
        font-size: 0.75rem;
        padding: 0.4rem 0.8rem;
    }
}
</style>

<div class="modern-container student-theme">
    <div class="container">
        <!-- Modern Header -->
        <div class="modern-header fade-in">
            <h1 style="font-weight: 700; color: #2c3e50; font-size: 2.5rem; margin-bottom: 1rem;">
                <i class="fas fa-clipboard-list me-3" style="color: #007bff;"></i>
                Mine Afleveringer
            </h1>
            <p style="color: #6c757d; font-size: 1.1rem; margin: 0;">
                <i class="fas fa-user me-2"></i>
                Oversigt over dine lektier og afleveringer
            </p>
            <div style="color: #28a745; font-size: 0.9rem; margin-top: 0.5rem;">
                <i class="fas fa-sort-amount-up me-2"></i>
                Sorteret: Kommende → Ikke afleverede → Afleverede (efter dato)
            </div>
        </div>

        <!-- Filter Tabs -->
        <div class="filter-tabs fade-in">
            <div class="tab-buttons">
                <button class="tab-button" onclick="filterHomework('all')">
                    <i class="fas fa-list me-2"></i>Alle
                </button>
                <button class="tab-button active" onclick="filterHomework('active')">
                    <i class="fas fa-play me-2"></i>Aktive
                </button>
                <button class="tab-button" onclick="filterHomework('completed')">
                    <i class="fas fa-check me-2"></i>Afleveret
                </button>
                <button class="tab-button" onclick="filterHomework('overdue')">
                    <i class="fas fa-exclamation-triangle me-2"></i>Overskredet
                </button>
                <button class="tab-button" onclick="filterHomework('rejected')">
                    <i class="fas fa-times-circle me-2"></i>Afvist
                </button>
            </div>
        </div>

        <!-- Homework Grid -->
        <div class="homework-grid" id="homeworkGrid">
            <?php
            $has_homework = false;
            foreach ($homeworks as $index => $homework) {
                $has_homework = true;
                
                // Check if student has submitted this homework
                $submitted = false;
                $submission = null;
                foreach ($student_responses as $response) {
                    if ($response['homework_id'] == $homework['id']) {
                        $submitted = true;
                        $submission = $response;
                        break;
                    }
                }
                
                // Determine status
                $now = time();
                $start_time = strtotime($homework['start_date']);
                $deadline_time = strtotime($homework['deadline']);
                
                $status = '';
                $status_class = '';
                $card_class = '';
                
                if ($submitted) {
                    // Check if the submission was rejected - use intval to handle both string and integer values
                    $not_passed = intval($submission['not_passed'] ?? 0);
                    $passed = intval($submission['passed'] ?? 0);
                    
                    if ($not_passed == 1) {
                        $status = 'Afvist';
                        $status_class = 'status-rejected';
                        $card_class = 'rejected';
                    } elseif ($passed == 1) {
                        $status = 'Godkendt';
                        $status_class = 'status-completed';
                        $card_class = 'completed';
                    } else {
                        $status = 'Afleveret';
                        $status_class = 'status-submitted';
                        $card_class = 'submitted';
                    }
                } elseif ($deadline_time < $now) {
                    $status = 'Overskredet';
                    $status_class = 'status-overdue';
                    $card_class = 'overdue';
                } elseif ($start_time <= $now) {
                    $status = 'Aktiv';
                    $status_class = 'status-active';
                    $card_class = 'active';
                    // Also mark as missing if not submitted and deadline is approaching
                    if (!$submitted) {
                        $card_class .= ' missing';
                    }
                } else {
                    $status = 'Kommende';
                    $status_class = 'status-pending';
                    $card_class = 'pending';
                }
                
                // Calculate progress
                $progress = $submitted ? 100 : 0;
                
                // Get feedback count
                $feedback_count = 0;
                foreach ($student_feedbacks as $feedback) {
                    if ($feedback['homework_id'] == $homework['id']) {
                        $feedback_count++;
                    }
                }
            ?>
                <div class="homework-card slide-in-left <?php echo $card_class; ?>" 
                     style="animation-delay: <?php echo $index * 0.1; ?>s; display: none;"
                     data-status="<?php echo trim($card_class); ?>"
                     data-deadline="<?php echo $homework['deadline']; ?>"
                     data-start-date="<?php echo $homework['start_date']; ?>">
                    
                    <div class="card-header">
                        <h3 class="card-title"><?php echo htmlspecialchars($homework['homework_name']); ?></h3>
                        <div class="card-icon">
                            <i class="fas fa-book"></i>
                        </div>
                    </div>
                    
                    <div class="status-indicator <?php echo $status_class; ?>">
                        <i class="fas <?php 
                            echo $submitted ? 'fa-check-circle' : 
                                ($deadline_time < $now ? 'fa-exclamation-triangle' : 
                                ($start_time <= $now ? 'fa-play-circle' : 'fa-clock')); 
                        ?> me-2"></i>
                        <?php echo $status; ?>
                    </div>
                    
                    <div class="card-content">
                        <p class="card-description">
                            <?php echo htmlspecialchars($homework['short_desc']); ?>
                        </p>
                        
                        <div class="card-meta">
                            <div class="meta-item">
                                <i class="fas fa-calendar-alt"></i>
                                <span>Start: <?php echo date('d. M Y', $start_time); ?></span>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-clock"></i>
                                <span>Deadline: <?php echo date('d. M Y', $deadline_time); ?></span>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-paper-plane"></i>
                                <span>Status: <?php echo $submitted ? 'Afleveret' : 'Ikke afleveret'; ?></span>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-comment"></i>
                                <span>Feedback: <?php echo $feedback_count; ?> gange</span>
                            </div>
                        </div>
                        
                        <div class="progress-container">
                            <div class="progress-label">
                                <span>Fremgang</span>
                                <span><?php echo $progress; ?>%</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="action-buttons">
                        <?php if ($submitted) { ?>
                            <a href="index.php?page=view_homework&id=<?php echo $homework['id']; ?>" 
                               class="action-button success">
                                <i class="fas fa-eye"></i>Se Lektie
                            </a>
                            <?php if ($feedback_count > 0) { ?>
                                <a href="student_view_homework_feedback.php?homework_id=<?php echo $homework['id']; ?>&student_id=<?php echo $student_id; ?>" 
                                   class="action-button secondary">
                                    <i class="fas fa-comment"></i>Se Feedback
                                </a>
                            <?php } ?>
                        <?php } else { ?>
                            <a href="index.php?page=view_homework&id=<?php echo $homework['id']; ?>" 
                               class="action-button">
                                <i class="fas fa-play"></i>Start Lektie
                            </a>
                        <?php } ?>
                    </div>
                </div>
            <?php } ?>
            
            <?php if (!$has_homework) { ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>Ingen lektier fundet</h3>
                    <p>Der er endnu ikke oprettet nogen lektier til dit hold.</p>
                </div>
            <?php } ?>
        </div>
    </div>
</div>

<script>
// Filter homework by status
function filterHomework(status) {
    const cards = document.querySelectorAll('.homework-card');
    const buttons = document.querySelectorAll('.tab-button');
    
    // Update button states
    buttons.forEach(button => {
        button.classList.remove('active');
        // Find the button that matches the status
        const buttonText = button.textContent.toLowerCase().trim();
        if ((status === 'all' && buttonText.includes('alle')) ||
            (status === 'active' && buttonText.includes('aktive')) ||
            (status === 'completed' && buttonText.includes('afleveret')) ||
            (status === 'overdue' && buttonText.includes('overskredet')) ||
            (status === 'rejected' && buttonText.includes('afvist'))) {
            button.classList.add('active');
        }
    });
    
    // Filter and sort cards
    const visibleCards = [];
    cards.forEach(card => {
        const cardStatus = (card.dataset.status || '').trim();
        let shouldShow = false;
        
        if (status === 'all') {
            shouldShow = true;
        } else if (status === 'active') {
            // Show active cards (active, active missing) and overdue cards
            // Check if status starts with 'active' (handles 'active' and 'active missing') or is 'overdue'
            shouldShow = cardStatus === 'active' || cardStatus.startsWith('active ') || cardStatus === 'overdue';
        } else if (status === 'completed') {
            // Show completed (approved) and submitted (pending approval) cards
            shouldShow = cardStatus === 'completed' || cardStatus === 'submitted';
        } else if (status === 'overdue') {
            shouldShow = cardStatus === 'overdue';
        } else if (status === 'rejected') {
            shouldShow = cardStatus === 'rejected';
        } else {
            // For other statuses, do exact match
            shouldShow = cardStatus === status;
        }
        
        // Always set display explicitly - hide if not matching, show if matching
        if (shouldShow) {
            card.style.display = 'block';
            card.style.animation = 'fadeIn 0.6s ease-in';
            visibleCards.push(card);
        } else {
            // Explicitly hide cards that don't match
            card.style.display = 'none';
        }
    });
    
    // Ensure ALL cards are properly hidden if they're not in visibleCards
    cards.forEach(card => {
        if (!visibleCards.includes(card)) {
            card.style.display = 'none';
        }
    });
    
    // Sort visible cards by priority and deadline
    visibleCards.sort((a, b) => {
        const now = new Date();
        const dateA = new Date(a.dataset.deadline);
        const dateB = new Date(b.dataset.deadline);
        const startA = new Date(a.dataset.startDate);
        const startB = new Date(b.dataset.startDate);
        
        // Check if homework is upcoming (not started yet)
        const aUpcoming = startA > now;
        const bUpcoming = startB > now;
        
        // Check if homework is submitted
        const aSubmitted = a.dataset.status.includes('completed') || a.dataset.status.includes('submitted') || a.dataset.status.includes('rejected');
        const bSubmitted = b.dataset.status.includes('completed') || b.dataset.status.includes('submitted') || b.dataset.status.includes('rejected');
        
        // Priority order:
        // 1. Upcoming (not started) - by start date
        // 2. Not submitted (active/overdue) - by deadline
        // 3. Submitted - by deadline
        
        if (aUpcoming && !bUpcoming) return -1;
        if (!aUpcoming && bUpcoming) return 1;
        if (aUpcoming && bUpcoming) {
            return startA - startB; // Upcoming by start date
        }
        
        if (!aSubmitted && bSubmitted) return -1;
        if (aSubmitted && !bSubmitted) return 1;
        
        // Both same category, sort by deadline
        return dateA - dateB;
    });
    
    // Reorder cards in DOM to match sorted order
    const container = document.getElementById('homeworkGrid');
    visibleCards.forEach(card => {
        container.appendChild(card);
    });
    
    // Show empty state message if no cards match the filter
    const existingEmptyState = container.querySelector('.filter-empty-state');
    if (existingEmptyState) {
        existingEmptyState.remove();
    }
    
    if (visibleCards.length === 0 && status !== 'all') {
        const emptyState = document.createElement('div');
        emptyState.className = 'empty-state filter-empty-state';
        let statusText = '';
        if (status === 'active') {
            statusText = 'aktive eller overskredne';
        } else if (status === 'completed') {
            statusText = 'afleverede';
        } else if (status === 'overdue') {
            statusText = 'overskredne';
        } else if (status === 'rejected') {
            statusText = 'afviste';
        }
        emptyState.innerHTML = `
            <i class="fas fa-inbox"></i>
            <h3>Ingen ${statusText} lektier</h3>
            <p>Der er ingen lektier der matcher dette filter.</p>
        `;
        container.appendChild(emptyState);
    }
}

// Add animation classes to cards when they come into view
document.addEventListener('DOMContentLoaded', function() {
    // Auto-select "Aktive" tab on page load FIRST
    filterHomework('active');
    
    const cards = document.querySelectorAll('.homework-card');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && entry.target.style.display !== 'none') {
                entry.target.style.animation = 'fadeIn 0.6s ease-in forwards';
            }
        });
    }, {
        threshold: 0.1
    });
    
    cards.forEach(card => {
        observer.observe(card);
    });
});

// Check for celebration data from sessionStorage (after homework submission)
document.addEventListener('DOMContentLoaded', function() {
    const celebrationData = sessionStorage.getItem('celebrationData');
    
    if (celebrationData) {
        console.log('🎉 Found celebration data!', celebrationData);
        
        const data = JSON.parse(celebrationData);
        
        // Check if data is recent (within last 10 seconds)
        const now = Date.now();
        if (now - data.timestamp < 10000) {
            // Wait a bit for page to fully load
            setTimeout(() => {
                // Hent nuværende streak fra server
                fetch('ajax/get_student_stats.php')
                    .then(response => response.json())
                    .then(statsData => {
                        console.log('📈 Student stats:', statsData);
                        
                        // Show celebration modal
                        celebrationModal.show({
                            points: data.points,
                            streak: statsData.current_streak || 0,
                            type: data.type,
                            breakdown: { base: data.points }
                        });
                        
                        // Clear sessionStorage after showing modal
                        sessionStorage.removeItem('celebrationData');
                    })
                    .catch(error => {
                        console.error('Error fetching student stats:', error);
                        
                        // Show celebration modal anyway
                        celebrationModal.show({
                            points: data.points,
                            streak: 0,
                            type: data.type,
                            breakdown: { base: data.points }
                        });
                        
                        // Clear sessionStorage after showing modal
                        sessionStorage.removeItem('celebrationData');
                    });
            }, 500);
        } else {
            // Data is too old, clear it
            sessionStorage.removeItem('celebrationData');
        }
    }
});
</script>

<script src="assets/js/celebration-modal.js"></script>
