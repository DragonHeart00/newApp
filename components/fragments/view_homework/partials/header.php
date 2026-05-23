<?php
/**
 * view_homework modern header card partial.
 *
 * Opens the .modern-homework-container wrapper and renders the
 * homework title, description and metadata badges.
 */
?>
<!-- Modern Homework Container -->
<div class="modern-homework-container teacher-theme">
    
    <!-- Modern Header Card -->
    <div class="homework-header-card">
        <h1 class="homework-title">
            <i class="fas fa-book-quran me-2" style="color: #667eea;"></i>
            <?php echo htmlspecialchars($homework['homework_name']); ?>
        </h1>
        
        <?php if(isset($homework['homework_description']) && $homework['homework_description']): ?>
        <p class="text-center text-muted mb-3">
            <?php echo htmlspecialchars($homework['homework_description']); ?>
        </p>
        <?php endif; ?>
        
        <div class="homework-meta-grid meta-badges">
            <div class="meta-badge">
                <i class="fas fa-calendar-alt"></i>
                <strong>Start:</strong>
                <span><?php echo date('d/m/Y', strtotime($homework['start_date'])); ?></span>
            </div>
            <div class="meta-badge">
                <i class="fas fa-clock"></i>
                <strong>Deadline:</strong>
                <span><?php echo date('d/m/Y H:i', strtotime($homework['deadline'])); ?></span>
            </div>
            <?php if(isset($homework['lesson_number']) && $homework['lesson_number']): ?>
            <div class="meta-badge">
                <i class="fas fa-list-ol"></i>
                <strong>Lektion:</strong>
                <span><?php echo $homework['lesson_number']; ?></span>
            </div>
            <?php endif; ?>
        </div>
    </div>
