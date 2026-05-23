<?php
require_once('config.php');

// Check admin access
if(!is_admin()){
    echo "Du har ikke adgang til denne side";    
    header('Location: index.php');
    exit;
}

$lessons = get_lessons($_SESSION['course']);
?>

<style>
/* Include theme colors */
@import url('../assets/css/theme-colors.css');

/* Modern Container Styling - Teacher Theme */
.modern-container {
    background: var(--teacher-bg-main);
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

/* Lessons Grid */
.lessons-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 2rem;
    margin-bottom: 2rem;
}

/* Lesson Cards */
.lesson-card {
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

.lesson-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
}

.lesson-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--teacher-gradient-main);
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
    background: var(--teacher-gradient-main);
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

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.action-button {
    flex: 1;
    min-width: 120px;
    background: var(--teacher-gradient-main);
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
        padding: 1rem 0;
    }
    
    .modern-header,
    .lesson-card {
        padding: 1.5rem;
        margin-bottom: 1rem;
    }
    
    .lessons-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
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
</style>

<div class="modern-container teacher-theme">
    <div class="container">
        <!-- Modern Header -->
        <div class="modern-header fade-in">
            <h1 style="font-weight: 700; color: #2c3e50; font-size: 2.5rem; margin-bottom: 1rem;">
                <i class="fas fa-book me-3" style="color: #007bff;"></i>
                Lektioner
            </h1>
            <p style="color: #6c757d; font-size: 1.1rem; margin: 0;">
                <i class="fas fa-chalkboard-teacher me-2"></i>
                Oversigt over alle lektioner
            </p>
        </div>

        <!-- Lessons Grid -->
        <div class="lessons-grid">
            <?php if (!empty($lessons)): ?>
                <?php foreach ($lessons as $index => $lesson): ?>
                    <div class="lesson-card slide-in-left" style="animation-delay: <?php echo $index * 0.1; ?>s;">
                        <div class="card-header">
                            <h3 class="card-title"><?php echo htmlspecialchars($lesson['title']); ?></h3>
                            <div class="card-icon">
                                <i class="fas fa-book"></i>
                            </div>
                        </div>
                        
                        <div class="card-content">
                            <p class="card-description">
                                <?php echo htmlspecialchars($lesson['description']); ?>
                            </p>
                            
                            <div class="card-meta">
                                <div class="meta-item">
                                    <i class="fas fa-calendar"></i>
                                    <span>Oprettet: <?php echo date('d. M Y', strtotime($lesson['created_at'])); ?></span>
                                </div>
                                <div class="meta-item">
                                    <i class="fas fa-user"></i>
                                    <span>Lærer: <?php echo htmlspecialchars($lesson['teacher_name'] ?? 'Ukendt'); ?></span>
                                </div>
                                <div class="meta-item">
                                    <i class="fas fa-file-pdf"></i>
                                    <span>PDF: <?php echo $lesson['lesson_pdf'] ? 'Tilgængelig' : 'Ikke tilgængelig'; ?></span>
                                </div>
                                <div class="meta-item">
                                    <i class="fas fa-eye"></i>
                                    <span>Visninger: <?php echo $lesson['views'] ?? 0; ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="action-buttons">
                            <a href="index.php?page=lesson&id=<?php echo $lesson['id']; ?>" 
                               class="action-button">
                                <i class="fas fa-eye"></i>Se Lektion
                            </a>
                            <a href="index.php?page=edit_lesson&id=<?php echo $lesson['id']; ?>" 
                               class="action-button secondary">
                                <i class="fas fa-edit"></i>Rediger
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-book-open"></i>
                    <h3>Ingen lektioner fundet</h3>
                    <p>Der er endnu ikke oprettet nogen lektioner til dit hold.</p>
                    <a href="index.php?page=create_lesson" class="action-button" style="margin-top: 1rem;">
                        <i class="fas fa-plus"></i>Opret Første Lektion
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Add animation classes to cards when they come into view
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.lesson-card');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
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
</script>
