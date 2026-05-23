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
$lessons = isset($_SESSION['course']) && $_SESSION['course'] ? get_lessons($_SESSION['course']) : [];
?>

<style>
/* Modern Container Styling */
.modern-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 2rem;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    min-height: 100vh;
}

/* Header Section */
.header-section {
    background: linear-gradient(135deg, #e9f1fa 0%, #d1e7f7 100%);
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.header-title {
    font-size: 2.5rem;
    font-weight: 700;
    color: #2c3e50;
    text-align: center;
    margin-bottom: 0.5rem;
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
}

.header-subtitle {
    font-size: 1.2rem;
    color: #6c757d;
    text-align: center;
    font-weight: 400;
}


/* Lesson Cards */
.lesson-cards {
    display: grid;
    gap: 1.5rem;
}

.lesson-card {
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
    border-radius: 20px;
    padding: 2rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.lesson-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #007bff, #28a745, #ffc107, #dc3545);
}

.lesson-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
}

.lesson-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #2c3e50;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.lesson-title::before {
    content: '📚';
    font-size: 1.2rem;
}

.lesson-description {
    color: #6c757d;
    font-size: 1rem;
    margin-bottom: 1.5rem;
    line-height: 1.6;
}

.lesson-meta {
    display: flex;
    gap: 1rem;
    align-items: center;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
}

.lesson-date {
    color: #6c757d;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.lesson-date::before {
    content: '📅';
    font-size: 0.8rem;
}

.lesson-type {
    color: #6c757d;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.lesson-type::before {
    content: '📖';
    font-size: 0.8rem;
}

.lesson-actions {
    display: flex;
    gap: 1rem;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
}

.view-button {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    border: none;
    border-radius: 30px;
    padding: 0.75rem 2rem;
    font-size: 1rem;
    font-weight: 600;
    color: white;
    text-decoration: none;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
    flex: 1;
    text-align: center;
    min-width: 200px;
}

.view-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 123, 255, 0.4);
    color: white;
    text-decoration: none;
}

/* Status Badges */
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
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
    font-size: 1.5rem;
    font-weight: 600;
    color: #6c757d;
    margin-bottom: 0.5rem;
}

.empty-state-text {
    color: #adb5bd;
    font-size: 1rem;
}

/* Responsive Design */
@media (max-width: 768px) {
    .modern-container {
        padding: 1rem;
    }
    
    .header-title {
        font-size: 2rem;
    }
    
    .nav-buttons {
        grid-template-columns: 1fr;
    }
    
    .lesson-actions {
        flex-direction: column;
        align-items: stretch;
    }
    
    .view-button {
        min-width: auto;
    }
}

/* Animation */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.lesson-card {
    animation: fadeInUp 0.6s ease-out;
}

.lesson-card:nth-child(2) {
    animation-delay: 0.1s;
}

.lesson-card:nth-child(3) {
    animation-delay: 0.2s;
}

.lesson-card:nth-child(4) {
    animation-delay: 0.3s;
}
</style>

<div class="modern-container">
    <!-- Header Section -->
    <div class="header-section">
        <h1 class="header-title">Mine Lektioner</h1>
        <p class="header-subtitle">Oversigt over dine lektioner</p>
    </div>


    <!-- Lesson Cards -->
    <div class="lesson-cards">
        <?php if (empty($lessons)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📚</div>
                <h3 class="empty-state-title">Ingen lektioner endnu!</h3>
                <p class="empty-state-text">Din lærer har endnu ikke oprettet nogen lektioner for dit hold.</p>
            </div>
        <?php else: ?>
            <?php foreach ($lessons as $lesson): ?>
                <div class="lesson-card">
                    <div class="lesson-title">
                        <?php echo htmlspecialchars($lesson['lesson_name']); ?>
                    </div>
                    <div class="lesson-description">
                        <?php echo htmlspecialchars($lesson['lesson_description']); ?>
                    </div>
                    <div class="lesson-meta">
                        <div class="lesson-date">
                            Oprettet: <?php echo date('d. M Y', strtotime($lesson['created_at'])); ?>
                        </div>
                        <div class="lesson-type">
                            Lektion
                        </div>
                    </div>
                    <div class="lesson-actions">
                        <div class="status-badge">
                            📖 Tilgængelig
                        </div>
                        <a href="index.php?page=lesson&id=<?php echo $lesson['id']; ?>" class="view-button">
                            Se Lektion
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
// Add smooth scrolling and enhanced interactions
document.addEventListener('DOMContentLoaded', function() {
    // Add hover effects to cards
    const cards = document.querySelectorAll('.lesson-card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });

    // Add click animation to buttons
    const buttons = document.querySelectorAll('.view-button');
    buttons.forEach(button => {
        button.addEventListener('click', function(e) {
            // Create ripple effect
            const ripple = document.createElement('span');
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            ripple.classList.add('ripple');
            
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });
});

// Add ripple effect CSS
const style = document.createElement('style');
style.textContent = `
    .view-button {
        position: relative;
        overflow: hidden;
    }
    
    .ripple {
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.6);
        transform: scale(0);
        animation: ripple 0.6s linear;
        pointer-events: none;
    }
    
    @keyframes ripple {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);
</script>
