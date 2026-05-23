<?php
// Get dashboard data - handle missing course gracefully
$homeworks = get_homeworks();
$students = isset($_SESSION['course']) && $_SESSION['course'] ? get_students($_SESSION['course']) : [];
$course = isset($_SESSION['course']) && $_SESSION['course'] ? get_course($_SESSION['course']) : null;
$lessons = isset($_SESSION['course']) && $_SESSION['course'] ? get_lessons($_SESSION['course']) : [];

// Calculate statistics
$totalHomeworks = count($homeworks);
$totalStudents = count($students);

// Count active homeworks
$activeHomeworks = 0;
$currentDateTime = new DateTime();
foreach($homeworks as $homework) {
    $startDateTime = new DateTime($homework['start_date']);
    $deadlineDateTime = new DateTime($homework['deadline']);
    
    if($startDateTime <= $currentDateTime && $currentDateTime <= $deadlineDateTime) {
        $activeHomeworks++;
    }
}

// Get recent homeworks (last 5)
$recentHomeworks = array_slice($homeworks, 0, 5);

// Calculate real activity data
$today = date('Y-m-d');
$weekStart = date('Y-m-d', strtotime('monday this week'));
$monthStart = date('Y-m-d', strtotime('first day of this month'));

// Count submissions and feedback activities
$todaySubmissions = 0;
$weekSubmissions = 0;
$monthSubmissions = 0;

// Count student submissions
foreach($homeworks as $homework) {
    $responses = get_homework_student_responses_unique($homework['id']);
    foreach($responses as $response) {
        $submissionDate = date('Y-m-d', strtotime($response['created_at']));
        
        if($submissionDate == $today) {
            $todaySubmissions++;
        }
        if($submissionDate >= $weekStart) {
            $weekSubmissions++;
        }
        if($submissionDate >= $monthStart) {
            $monthSubmissions++;
        }
    }
}

// Count teacher feedback activities
$teacherResponses = $db->where('teacher_id', $_SESSION['userid'])->get('homework_teacher_response');
foreach($teacherResponses as $response) {
    $feedbackDate = date('Y-m-d', strtotime($response['created_at']));
    
    if($feedbackDate == $today) {
        $todaySubmissions++;
    }
    if($feedbackDate >= $weekStart) {
        $weekSubmissions++;
    }
    if($feedbackDate >= $monthStart) {
        $monthSubmissions++;
    }
}
?>

<style>
/* Include theme colors */
@import url('../assets/css/theme-colors.css');

/* Mobile-first responsive design */
.dashboard-card {
    background: white;
    border-radius: 12px;
    padding: 1rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    margin-bottom: 1.5rem;
    border: 1px solid #e9ecef;
}

/* Mobile: smaller padding */
@media (max-width: 768px) {
    .dashboard-card {
        padding: 0.75rem;
        margin-bottom: 1rem;
    }
}

.stat-card {
    background: var(--teacher-gradient-main);
    color: white;
    border-radius: 12px;
    padding: 1rem;
    text-align: center;
    transition: transform 0.2s ease;
    margin-bottom: 1rem;
}

/* Mobile: smaller padding and margins */
@media (max-width: 768px) {
    .stat-card {
        padding: 0.75rem;
        margin-bottom: 0.75rem;
    }
}

.stat-card:hover {
    transform: translateY(-2px);
}

.stat-number {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 0.25rem;
    line-height: 1;
}

/* Mobile: smaller numbers */
@media (max-width: 768px) {
    .stat-number {
        font-size: 1.5rem;
    }
}

/* Extra small screens */
@media (max-width: 480px) {
    .stat-number {
        font-size: 1.25rem;
    }
    
    .welcome-title {
        font-size: 1rem;
    }
    
    .welcome-subtitle {
        font-size: 0.75rem;
    }
    
    .welcome-header {
        padding: 0.75rem 0.5rem;
        margin-bottom: 0.75rem;
    }
    
    .stats-grid {
        gap: 0.5rem;
    }
    
    .stat-card {
        padding: 0.5rem;
    }
    
    .dashboard-card {
        padding: 0.5rem;
        margin-bottom: 0.75rem;
    }
    
    .section-title {
        font-size: 1rem;
        margin-bottom: 0.5rem;
    }
    
    .quick-action {
        padding: 0.4rem;
        gap: 0.4rem;
    }
    
    .quick-action-icon {
        width: 32px;
        height: 32px;
        font-size: 0.9rem;
    }
    
    .quick-action-title {
        font-size: 0.75rem;
    }
    
    .quick-action-desc {
        font-size: 0.65rem;
    }
    
    .recent-item {
        padding: 0.4rem;
        gap: 0.4rem;
    }
    
    .recent-icon {
        width: 28px;
        height: 28px;
        font-size: 0.75rem;
    }
    
    .recent-title {
        font-size: 0.75rem;
    }
    
    .recent-meta {
        font-size: 0.65rem;
    }
    
    .course-info-card {
        padding: 0.5rem;
    }
    
    .course-info-title {
        font-size: 0.85rem;
        margin-bottom: 0.4rem;
    }
    
    .course-info-text {
        font-size: 0.75rem;
    }
}

/* Very small screens (under 360px) */
@media (max-width: 360px) {
    .container {
        padding-left: 0.5rem;
        padding-right: 0.5rem;
    }
    
    .welcome-header {
        padding: 0.5rem 0.25rem;
        margin-bottom: 0.5rem;
    }
    
    .welcome-title {
        font-size: 0.9rem;
    }
    
    .welcome-subtitle {
        font-size: 0.7rem;
    }
    
    .stats-grid {
        gap: 0.4rem;
    }
    
    .stat-card {
        padding: 0.4rem;
    }
    
    .stat-number {
        font-size: 1.1rem;
    }
    
    .stat-label {
        font-size: 0.65rem;
    }
    
    .dashboard-card {
        padding: 0.4rem;
        margin-bottom: 0.5rem;
    }
    
    .section-title {
        font-size: 0.9rem;
        margin-bottom: 0.4rem;
    }
    
    .quick-action {
        padding: 0.3rem;
        gap: 0.3rem;
        margin-bottom: 0.2rem;
    }
    
    .quick-action-icon {
        width: 28px;
        height: 28px;
        font-size: 0.8rem;
    }
    
    .quick-action-title {
        font-size: 0.7rem;
    }
    
    .quick-action-desc {
        font-size: 0.6rem;
    }
    
    .recent-item {
        padding: 0.3rem;
        gap: 0.3rem;
    }
    
    .recent-icon {
        width: 24px;
        height: 24px;
        font-size: 0.7rem;
    }
    
    .recent-title {
        font-size: 0.7rem;
    }
    
    .recent-meta {
        font-size: 0.6rem;
    }
    
    .course-info-card {
        padding: 0.4rem;
    }
    
    .course-info-title {
        font-size: 0.8rem;
        margin-bottom: 0.3rem;
    }
    
    .course-info-text {
        font-size: 0.7rem;
    }
}

.stat-label {
    font-size: 0.75rem;
    opacity: 0.9;
    line-height: 1.2;
}

/* Mobile: smaller labels */
@media (max-width: 768px) {
    .stat-label {
        font-size: 0.7rem;
    }
}

.quick-action {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem;
    background: #f8f9fa;
    border-radius: 8px;
    text-decoration: none;
    color: #2c5530;
    transition: all 0.2s ease;
    border: 1px solid #e9ecef;
    margin-bottom: 0.5rem;
}

/* Mobile: smaller gaps and padding */
@media (max-width: 768px) {
    .quick-action {
        gap: 0.5rem;
        padding: 0.5rem;
        margin-bottom: 0.25rem;
    }
}

.quick-action:hover {
    background: #e9ecef;
    transform: translateX(5px);
    color: #2c5530;
    text-decoration: none;
}

.quick-action-icon {
    width: 40px;
    height: 40px;
    background: #2c5530;
    color: white;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    flex-shrink: 0;
}

/* Mobile: smaller icons */
@media (max-width: 768px) {
    .quick-action-icon {
        width: 36px;
        height: 36px;
        font-size: 1rem;
    }
}

.quick-action-text {
    flex: 1;
    min-width: 0; /* Allow text to wrap */
}

.quick-action-title {
    font-weight: 600;
    font-size: 0.9rem;
    margin-bottom: 0.25rem;
    line-height: 1.2;
}

/* Mobile: smaller text */
@media (max-width: 768px) {
    .quick-action-title {
        font-size: 0.8rem;
    }
}

.quick-action-desc {
    font-size: 0.75rem;
    color: #6c757d;
    line-height: 1.2;
}

/* Mobile: smaller description */
@media (max-width: 768px) {
    .quick-action-desc {
        font-size: 0.7rem;
    }
}

.recent-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem;
    border-bottom: 1px solid #e9ecef;
    transition: background 0.2s ease;
}

/* Mobile: smaller gaps and padding */
@media (max-width: 768px) {
    .recent-item {
        gap: 0.5rem;
        padding: 0.5rem;
    }
}

.recent-item:hover {
    background: #f8f9fa;
}

.recent-item:last-child {
    border-bottom: none;
}

.recent-icon {
    width: 36px;
    height: 36px;
    background: var(--teacher-primary);
    color: white;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.9rem;
    flex-shrink: 0;
}

/* Mobile: smaller icons */
@media (max-width: 768px) {
    .recent-icon {
        width: 32px;
        height: 32px;
        font-size: 0.8rem;
    }
}

.recent-content {
    flex: 1;
    min-width: 0; /* Allow text to wrap */
}

.recent-title {
    font-weight: 600;
    color: var(--teacher-primary);
    margin: 0 0 0.25rem 0;
    font-size: 0.9rem;
    line-height: 1.2;
}

/* Mobile: smaller titles */
@media (max-width: 768px) {
    .recent-title {
        font-size: 0.8rem;
    }
}

.recent-meta {
    font-size: 0.75rem;
    color: #6c757d;
    line-height: 1.2;
}

/* Mobile: smaller meta text */
@media (max-width: 768px) {
    .recent-meta {
        font-size: 0.7rem;
    }
}

.welcome-header {
    background: var(--teacher-gradient-main);
    color: white;
    padding: 1.5rem 1rem;
    margin-bottom: 1.5rem;
    border-radius: 12px;
}

/* Mobile: smaller padding */
@media (max-width: 768px) {
    .welcome-header {
        padding: 1rem 0.75rem;
        margin-bottom: 1rem;
    }
}

.welcome-content {
    text-align: center;
}

.welcome-title {
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 0.25rem;
    line-height: 1.2;
}

/* Mobile: smaller title */
@media (max-width: 768px) {
    .welcome-title {
        font-size: 1.25rem;
    }
}

/* Extra small screens */
@media (max-width: 480px) {
    .welcome-title {
        font-size: 1.1rem;
    }
}

.welcome-subtitle {
    font-size: 0.9rem;
    opacity: 0.9;
    line-height: 1.2;
}

/* Mobile: smaller subtitle */
@media (max-width: 768px) {
    .welcome-subtitle {
        font-size: 0.8rem;
    }
}

/* Statistics grid - responsive */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
}

/* Mobile: 2x2 grid */
@media (max-width: 480px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 0.75rem;
    }
}

/* Tablet: 2x2 grid */
@media (min-width: 481px) and (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

/* Desktop: 2x2 grid */
@media (min-width: 769px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

/* Course info responsive */
.course-info-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1rem;
}

/* Mobile: single column */
@media (max-width: 768px) {
    .course-info-grid {
        gap: 0.75rem;
    }
}

/* Desktop: two columns */
@media (min-width: 769px) {
    .course-info-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

.course-info-card {
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
}

/* Mobile: smaller padding */
@media (max-width: 768px) {
    .course-info-card {
        padding: 0.75rem;
    }
}

.course-info-title {
    color: #2c5530;
    margin-bottom: 0.75rem;
    font-size: 1rem;
    font-weight: 600;
}

/* Mobile: smaller titles */
@media (max-width: 768px) {
    .course-info-title {
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
    }
}

.course-info-text {
    margin: 0;
    color: #6c757d;
    font-size: 0.85rem;
    line-height: 1.4;
}

/* Mobile: smaller text */
@media (max-width: 768px) {
    .course-info-text {
        font-size: 0.8rem;
    }
}

/* Section titles */
.section-title {
    color: #2c5530;
    margin-bottom: 1rem;
    font-size: 1.25rem;
    font-weight: 600;
}

/* Mobile: smaller section titles */
@media (max-width: 768px) {
    .section-title {
        font-size: 1.1rem;
        margin-bottom: 0.75rem;
    }
}

/* Container responsive padding */
.container {
    padding-left: 1rem;
    padding-right: 1rem;
}

/* Mobile: smaller container padding */
@media (max-width: 768px) {
    .container {
        padding-left: 0.75rem;
        padding-right: 0.75rem;
    }
}

/* Row margins */
.row {
    margin-left: -0.5rem;
    margin-right: -0.5rem;
}

/* Mobile: smaller row margins */
@media (max-width: 768px) {
    .row {
        margin-left: -0.25rem;
        margin-right: -0.25rem;
    }
}

/* Column padding */
[class*="col-"] {
    padding-left: 0.5rem;
    padding-right: 0.5rem;
}

/* Mobile: smaller column padding */
@media (max-width: 768px) {
    [class*="col-"] {
        padding-left: 0.25rem;
        padding-right: 0.25rem;
    }
}
</style>

<div class="container teacher-theme">
    <!-- Welcome Header -->
    <div class="welcome-header">
        <div class="welcome-content">
            <h1 class="welcome-title">Velkommen, <?php echo $_SESSION['first_name']; ?>!</h1>
            <p class="welcome-subtitle">Oversigt over dit dashboard</p>
        </div>
    </div>

    <!-- Statistics Row -->
    <div class="stats-grid mb-4">
        <div class="stat-card">
            <div class="stat-number"><?php echo $totalStudents; ?></div>
            <div class="stat-label">Elever</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $totalHomeworks; ?></div>
            <div class="stat-label">Afleveringer</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $activeHomeworks; ?></div>
            <div class="stat-label">Aktive afleveringer</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo count($lessons); ?></div>
            <div class="stat-label">Lektioner</div>
        </div>
    </div>

    <div class="row">
        <!-- Quick Actions -->
        <div class="col-lg-6">
            <div class="dashboard-card">
                <h3 class="section-title">Hurtige handlinger</h3>
                
                <div class="d-flex flex-column">
                    <a href="index.php?page=create_homework" class="quick-action">
                        <div class="quick-action-icon">
                            <i class="fas fa-plus"></i>
                        </div>
                        <div class="quick-action-text">
                            <div class="quick-action-title">Opret ny aflevering</div>
                            <div class="quick-action-desc">Opret en ny aflevering til dine elever</div>
                        </div>
                    </a>

                    <a href="index.php?page=word_library" class="quick-action">
                        <div class="quick-action-icon">
                            <i class="fas fa-book-open"></i>
                        </div>
                        <div class="quick-action-text">
                            <div class="quick-action-title">Ord-bibliotek</div>
                            <div class="quick-action-desc">Kategorier, ord og lydfiler til ord-lektioner</div>
                        </div>
                    </a>

                    <a href="?page=homework" class="quick-action">
                        <div class="quick-action-icon">
                            <i class="fas fa-list-ul"></i>
                        </div>
                        <div class="quick-action-text">
                            <div class="quick-action-title">Se afleveringer</div>
                            <div class="quick-action-desc">Oversigt over alle afleveringer</div>
                        </div>
                    </a>

                    <a href="?page=students" class="quick-action">
                        <div class="quick-action-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="quick-action-text">
                            <div class="quick-action-title">Elevliste</div>
                            <div class="quick-action-desc">Se og administrer dine elever</div>
                        </div>
                    </a>

                    <a href="index.php?page=create_lesson" class="quick-action">
                        <div class="quick-action-icon">
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="quick-action-text">
                            <div class="quick-action-title">Opret lektion</div>
                            <div class="quick-action-desc">Opret en ny lektion</div>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="col-lg-6">
            <div class="dashboard-card">
                <h3 class="section-title">Seneste afleveringer</h3>
                
                <?php if (!empty($recentHomeworks)): ?>
                    <div class="recent-list">
                        <?php foreach($recentHomeworks as $homework): 
                            $responses = get_homework_student_responses_unique($homework['id']);
                            $handedInCount = count($responses);
                        ?>
                        <div class="recent-item">
                            <div class="recent-icon">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <div class="recent-content">
                                <div class="recent-title"><?php echo $homework['homework_name']; ?></div>
                                <div class="recent-meta">
                                    Deadline: <?php echo date('d. M Y', strtotime($homework['deadline'])); ?> • 
                                    <?php echo $handedInCount; ?>/<?php echo $totalStudents; ?> afleveret
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-inbox" style="font-size: 3rem; color: #dee2e6; margin-bottom: 1rem;"></i>
                        <p style="color: #6c757d;">Ingen afleveringer endnu</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Course Information -->
    <div class="row">
        <div class="col-12">
            <div class="dashboard-card">
                <h3 class="section-title">Kursus information</h3>
                
                <div class="course-info-grid">
                    <div class="course-info-card">
                        <h5 class="course-info-title">
                            <i class="fas fa-graduation-cap"></i> 
                            <?php echo $course['name']; ?>
                        </h5>
                        <p class="course-info-text">
                            <strong>Antal elever:</strong> <?php echo $totalStudents; ?><br>
                            <strong>Antal lektioner:</strong> <?php echo count($lessons); ?><br>
                            <strong>Aktive afleveringer:</strong> <?php echo $activeHomeworks; ?>
                        </p>
                    </div>
                    
                    <div class="course-info-card">
                        <h5 class="course-info-title">
                            <i class="fas fa-chart-line"></i> 
                            Aktivitet
                        </h5>
                        <p class="course-info-text">
                            <strong>I dag:</strong> <?php echo $todaySubmissions; ?> aktiviteter<br>
                            <strong>Denne uge:</strong> <?php echo $weekSubmissions; ?> aktiviteter<br>
                            <strong>Denne måned:</strong> <?php echo $monthSubmissions; ?> aktiviteter
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
