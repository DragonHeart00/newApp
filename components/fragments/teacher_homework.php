<?php
require_once('config.php');

// Check admin access
if(!is_admin()){
    echo "Du har ikke adgang til denne side";    
    header('Location: index.php');
    exit;
}

// Get homework data
$homeworks = get_homeworks();
$students = get_students($_SESSION['course']);

// Get available recitations - handle if table doesn't exist
$recitations = array();
try {
    global $db;
    $recitations = $db->get('recitations');
    if (!$recitations) {
        $recitations = array();
    }
} catch (Exception $e) {
    // Table might not exist, use empty array
    $recitations = array();
}

// Sort homeworks by priority
usort($homeworks, function($a, $b) use ($students) {
    $currentDateTime = new DateTime();
    $aStartDate = new DateTime($a['start_date']);
    $aEndDate = new DateTime($a['deadline']);
    $bStartDate = new DateTime($b['start_date']);
    $bEndDate = new DateTime($b['deadline']);
    
    // Determine status for each homework
    $aStatus = '';
    $bStatus = '';
    
    if ($aStartDate <= $currentDateTime && $currentDateTime <= $aEndDate) {
        $aStatus = 'active';
    } elseif ($aStartDate > $currentDateTime) {
        $aStatus = 'upcoming';
    } else {
        $aStatus = 'past';
    }
    
    if ($bStartDate <= $currentDateTime && $currentDateTime <= $bEndDate) {
        $bStatus = 'active';
    } elseif ($bStartDate > $currentDateTime) {
        $bStatus = 'upcoming';
    } else {
        $bStatus = 'past';
    }
    
    // Get homework responses
    $aResponses = get_homework_student_responses_unique($a['id']);
    $bResponses = get_homework_student_responses_unique($b['id']);
    $totalStudents = count($students);
    
    $aHandedIn = count($aResponses);
    $bHandedIn = count($bResponses);
    
    // Priority order:
    // 1. Active homeworks (sorted by deadline)
    // 2. Past homeworks missing responses
    // 3. Upcoming homeworks (sorted by start date)
    // 4. Past homeworks with all responses
    
    if ($aStatus === 'active' && $bStatus !== 'active') {
        return -1;
    }
    if ($bStatus === 'active' && $aStatus !== 'active') {
        return 1;
    }
    if ($aStatus === 'active' && $bStatus === 'active') {
        return strtotime($a['deadline']) - strtotime($b['deadline']);
    }
    
    // Past homeworks missing responses
    if ($aStatus === 'past' && $aHandedIn < $totalStudents && 
        ($bStatus !== 'past' || $bHandedIn === $totalStudents)) {
        return -1;
    }
    if ($bStatus === 'past' && $bHandedIn < $totalStudents && 
        ($aStatus !== 'past' || $aHandedIn === $totalStudents)) {
        return 1;
    }
    
    // Both past and missing responses, sort by deadline
    if ($aStatus === 'past' && $bStatus === 'past' && 
        $aHandedIn < $totalStudents && $bHandedIn < $totalStudents) {
        return strtotime($b['deadline']) - strtotime($a['deadline']);
    }
    
    // Upcoming homeworks
    if ($aStatus === 'upcoming' && $bStatus !== 'upcoming') {
        return -1;
    }
    if ($bStatus === 'upcoming' && $aStatus !== 'upcoming') {
        return 1;
    }
    if ($aStatus === 'upcoming' && $bStatus === 'upcoming') {
        return strtotime($a['start_date']) - strtotime($b['start_date']);
    }
    
    // Finally, sort past homeworks with all responses by deadline
    return strtotime($b['deadline']) - strtotime($a['deadline']);
});
?>

<style>
/* Include theme colors */
@import url('../assets/css/theme-colors.css');

.page-header {
    background: var(--teacher-gradient-main);
    padding: 2rem 0;
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
}

.page-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(145deg, rgba(255,255,255,0.1), rgba(255,255,255,0.05));
}

.page-header .container {
    position: relative;
    z-index: 1;
}

.page-title {
    color: rgba(255,255,255,0.95);
    text-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin: 0;
    font-size: 1.75rem;
    font-weight: 600;
}

.page-subtitle {
    color: rgba(255,255,255,0.8);
    text-shadow: 0 1px 2px rgba(0,0,0,0.1);
    margin-top: 0.5rem;
    opacity: 0.8;
    font-size: 1rem;
}

.homework-container {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    margin-bottom: 2rem;
}

.filter-section {
    background: white;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.filter-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1rem;
    margin-bottom: 1.25rem;
}

.filter-item {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.filter-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #2c5530;
    font-weight: 600;
    font-size: 0.9rem;
    margin: 0;
}

.filter-label i {
    color: #3a7a3f;
    font-size: 1rem;
}

.filter-input {
    padding: 0.75rem 1rem;
    border: 2px solid #dee2e6;
    border-radius: 8px;
    color: #2c5530;
    font-size: 1rem;
    transition: all 0.2s ease;
    background: white;
}

.filter-input:focus {
    outline: none;
    border-color: #2c5530;
    box-shadow: 0 0 0 3px rgba(44, 85, 48, 0.1);
}

.action-button {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.25rem;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.2s ease;
    text-decoration: none;
    border: none;
    cursor: pointer;
}

.action-button.primary {
    background: #2c5530;
    color: white;
}

.action-button.primary:hover {
    background: #234226;
    transform: translateY(-1px);
}

.action-button.secondary {
    background: #f8f9fa;
    color: #2c5530;
    border: 1px solid #dee2e6;
}

.action-button.secondary:hover {
    background: #e9ecef;
    transform: translateY(-1px);
}

.homework-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 32px;
}

.homework-item {
    background: white;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 16px;
    margin-bottom: 8px;
    display: grid;
    grid-template-columns: 48px 1fr auto auto;
    gap: 16px;
    align-items: center;
    text-decoration: none;
    color: inherit;
    transition: background-color 0.2s ease;
}

.homework-item:hover {
    background: #f8f9fa;
    border-color: #e9ecef;
    text-decoration: none;
    color: inherit;
}

.homework-item:hover .homework-icon {
    transform: scale(1.05);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.homework-icon {
    transition: all 0.2s ease;
    width: 48px;
    height: 48px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
}

.homework-content {
    flex: 1;
}

.homework-title {
    font-weight: 600;
    color: #2c5530;
    margin: 0 0 0.25rem 0;
    font-size: 1.1rem;
}

.homework-meta {
    display: flex;
    gap: 1.5rem;
    color: #6c757d;
    font-size: 0.875rem;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.homework-status {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.status-badge {
    padding: 0.375rem 0.75rem;
    border-radius: 999px;
    font-size: 0.875rem;
    font-weight: 500;
}

.status-active {
    background: #d4edda;
    color: #155724;
}

.status-upcoming {
    background: #FFED29;
    color: #000000;
}

.status-past {
    background: #e2e3e5;
    color: #383d41;
}

.status-past-complete {
    background: #d1ecf1;
    color: #0c5460;
}

.status-past-partial {
    background: #ffe0b2;
    color: #e65100;
}

.status-past-none {
    background: #f8d7da;
    color: #721c24;
}

.completion-rate {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 500;
}

.progress-bar {
    width: 100px;
    height: 6px;
    background: #e9ecef;
    border-radius: 999px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: #2c5530;
    border-radius: 999px;
    transition: width 0.3s ease;
}

@media (max-width: 768px) {
    .homework-item {
        grid-template-columns: 48px 1fr;
        gap: 1rem;
        padding: 1rem;
    }
    
    .homework-meta {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .homework-status {
        grid-column: 1 / -1;
        width: 100%;
        margin-top: 0.5rem;
        padding-top: 0.5rem;
        border-top: 1px solid #e9ecef;
    }
    
    .completion-rate {
        width: 100%;
        justify-content: space-between;
    }
    
    .progress-bar {
        flex: 1;
        margin: 0 1rem;
    }
    
    .filter-section {
        padding: 1rem;
        border-radius: 12px;
    }
    
    .filter-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 0.75rem;
    }
    
    .filter-label {
        font-size: 0.85rem;
    }
    
    .filter-label i {
        font-size: 0.95rem;
    }
    
    .filter-input {
        padding: 0.75rem 0.875rem;
        font-size: 0.95rem;
    }
    
    .quick-filters {
        display: grid !important;
        grid-template-columns: repeat(2, 1fr);
        gap: 0.5rem;
        margin-top: 1rem;
    }
    
    .quick-filter-btn {
        width: 100%;
        padding: 0.75rem 0.5rem !important;
        font-size: 0.875rem !important;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        white-space: nowrap;
    }
    
    .quick-filter-btn i {
        font-size: 1.1rem !important;
    }
    
    .quick-filter-btn .filter-text {
        font-size: 0.75rem;
        line-height: 1;
    }
    
    .action-button.primary {
        width: 100%;
        justify-content: center;
        margin-top: 1rem;
    }
    
    #homeworkCount {
        text-align: center;
        margin-top: 1rem;
        font-size: 0.95rem;
    }
}

@media (max-width: 480px) {
    .homework-item {
        grid-template-columns: 1fr;
        padding: 1rem;
    }
    
    .homework-icon {
        margin: 0 auto;
    }
    
    .homework-content {
        text-align: center;
    }
    
    .homework-meta {
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .quick-filters {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .quick-filter-btn {
        padding: 0.65rem 0.4rem !important;
    }
    
    .quick-filter-btn i {
        font-size: 1rem !important;
    }
    
    .quick-filter-btn .filter-text {
        font-size: 0.7rem;
    }
    
    .filter-section {
        padding: 0.75rem;
    }
    
    .filter-grid {
        gap: 0.65rem;
    }
    
    .filter-label {
        font-size: 0.8rem;
        gap: 0.4rem;
    }
    
    .filter-label i {
        font-size: 0.9rem;
    }
    
    .filter-input {
        padding: 0.7rem 0.8rem;
        font-size: 16px; /* Prevents zoom on iOS */
    }
}
</style>

<div class="container teacher-theme">
    <!-- Loading overlay -->
    <div id="loadingOverlay" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(255,255,255,0.8); z-index: 9999; align-items: center; justify-content: center;">
        <div style="text-align: center;">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Indlæser...</span>
            </div>
            <div style="margin-top: 1rem; color: #2c5530;">Indlæser...</div>
        </div>
    </div>

    <!-- Error message -->
    <div id="errorMessage" class="alert alert-danger" style="display: none; margin-bottom: 2rem;" role="alert">
        <i class="fas fa-exclamation-circle"></i>
        <span id="errorText">Der opstod en fejl. Prøv venligst igen.</span>
    </div>

    <div class="homework-container">
        <!-- Filter section -->
        <div class="filter-section">
            <!-- Date range filter -->
            <div class="filter-grid">
                <div class="filter-item">
                    <label for="dateFrom" class="filter-label">
                        <i class="fas fa-calendar-alt"></i>
                        Fra dato
                    </label>
                    <input type="date" id="dateFrom" onchange="applyFilters()" class="filter-input">
                </div>
                
                <div class="filter-item">
                    <label for="dateTo" class="filter-label">
                        <i class="fas fa-calendar-check"></i>
                        Til dato
                    </label>
                    <input type="date" id="dateTo" onchange="applyFilters()" class="filter-input">
                </div>

                <div class="filter-item">
                    <label for="statusFilter" class="filter-label">
                        <i class="fas fa-info-circle"></i>
                        Status
                    </label>
                    <select id="statusFilter" onchange="applyFilters()" class="filter-input">
                        <option value="all">Alle</option>
                        <option value="active">Aktive</option>
                        <option value="upcoming">Kommende</option>
                        <option value="past">Tidligere</option>
                    </select>
                </div>

                <div class="filter-item">
                    <label for="completionFilter" class="filter-label">
                        <i class="fas fa-check-circle"></i>
                        Afleveret
                    </label>
                    <select id="completionFilter" onchange="applyFilters()" class="filter-input">
                        <option value="all">Alle</option>
                        <option value="complete">100% afleveret</option>
                        <option value="partial">Delvist afleveret</option>
                        <option value="none">Ingen afleveringer</option>
                    </select>
                </div>
            </div>

            <!-- Quick date filters and create button -->
            <div style="display: flex; gap: 10px; margin-bottom: 15px; flex-wrap: wrap; justify-content: space-between; align-items: center;">
                <div class="quick-filters" style="display: flex; gap: 8px; flex-wrap: wrap; flex: 1;">
                    <button onclick="setDateFilter('today')" class="action-button secondary quick-filter-btn" style="padding: 8px 12px; font-size: 0.9rem;">
                        <i class="fas fa-calendar-day"></i>
                        <span class="filter-text">I dag</span>
                    </button>
                    
                    <button onclick="setDateFilter('week')" class="action-button secondary quick-filter-btn" style="padding: 8px 12px; font-size: 0.9rem;">
                        <i class="fas fa-calendar-week"></i>
                        <span class="filter-text">Denne uge</span>
                    </button>
                    
                    <button onclick="setDateFilter('month')" class="action-button secondary quick-filter-btn" style="padding: 8px 12px; font-size: 0.9rem;">
                        <i class="fas fa-calendar-alt"></i>
                        <span class="filter-text">Denne måned</span>
                    </button>
                    
                    <button onclick="clearFilters()" class="action-button secondary quick-filter-btn" style="padding: 8px 12px; font-size: 0.9rem;">
                        <i class="fas fa-undo"></i>
                        <span class="filter-text">Nulstil</span>
                    </button>
                </div>

                <a href="index.php?page=create_homework" class="action-button primary" style="
                    padding: 12px 24px;
                    font-size: 1.1rem;
                    font-weight: 600;
                    display: inline-flex;
                    align-items: center;
                    gap: 10px;
                    background: #2c5530;
                    color: white;
                    text-decoration: none;
                    border-radius: 8px;
                    transition: all 0.3s ease;
                    box-shadow: 0 4px 6px rgba(44, 85, 48, 0.2);
                " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 12px rgba(44, 85, 48, 0.3)'"
                   onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 6px rgba(44, 85, 48, 0.2)'">
                    <i class="fas fa-plus" style="font-size: 1.2rem;"></i>
                    Opret ny aflevering
                </a>
            </div>

            <!-- Results counter -->
            <div id="homeworkCount" style="
                text-align: right;
                color: #6c757d;
                font-size: 14px;
            "></div>
        </div>

        <div class="homework-list">
            <?php 
            // Group homeworks by repeating_group_id
            $grouped_homeworks = [];
            $standalone_homeworks = [];
            
            foreach($homeworks as $homework) {
                if (!empty($homework['repeating_group_id'])) {
                    if (!isset($grouped_homeworks[$homework['repeating_group_id']])) {
                        $grouped_homeworks[$homework['repeating_group_id']] = [];
                    }
                    $grouped_homeworks[$homework['repeating_group_id']][] = $homework;
                } else {
                    $standalone_homeworks[] = $homework;
                }
            }
            
            // Display grouped homeworks first
            foreach($grouped_homeworks as $group_id => $group_homeworks):
                // Sort group by start_date
                usort($group_homeworks, function($a, $b) {
                    return strtotime($a['start_date']) - strtotime($b['start_date']);
                });
                
                $first_homework = $group_homeworks[0];
                $group_count = count($group_homeworks);
                
                // Fælles bruger-navn uden side/ayah-suffix (eller gammelt " - Lektion X")
                $base_name = homework_repeating_extract_group_base_name($first_homework['homework_name']);
            ?>
            <!-- Repeating Group Header -->
            <div class="repeating-group-header" style="
                background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
                border: 2px solid #dee2e6;
                border-radius: 10px;
                padding: 15px 20px;
                margin-bottom: 8px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            ">
                <div style="display: flex; align-items: center; gap: 15px; flex: 1;">
                    <div style="
                        width: 40px;
                        height: 40px;
                        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                        border-radius: 8px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        color: white;
                        font-size: 1.1rem;
                    ">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div>
                        <h4 style="margin: 0; color: #2c5530; font-weight: 600; font-size: 1.1rem;">
                            <i class="fas fa-repeat" style="color: #667eea; margin-right: 8px;"></i>
                            <?php echo htmlspecialchars($base_name); ?>
                        </h4>
                        <p style="margin: 4px 0 0 0; color: #6c757d; font-size: 0.875rem;">
                            <i class="fas fa-list-ol"></i> <?php echo $group_count; ?> gentagende lektier
                        </p>
                    </div>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button onclick="toggleGroupVisibility('<?php echo $group_id; ?>')" 
                            id="toggle-<?php echo $group_id; ?>"
                            class="btn btn-sm btn-outline-primary"
                            style="display: flex; align-items: center; gap: 6px;">
                        <i class="fas fa-chevron-down"></i>
                        <span>Vis alle</span>
                    </button>
                    <a href="index.php?page=edit_homework&id=<?php echo (int)$first_homework['id']; ?>"
                            class="btn btn-sm btn-warning"
                            style="display: flex; align-items: center; gap: 6px;">
                        <i class="fas fa-edit"></i>
                        <span>Rediger alle</span>
                    </a>
                    <button onclick="bulkDeleteGroup('<?php echo $group_id; ?>', '<?php echo htmlspecialchars($base_name); ?>', <?php echo $group_count; ?>)" 
                            class="btn btn-sm btn-danger"
                            style="display: flex; align-items: center; gap: 6px;">
                        <i class="fas fa-trash"></i>
                        <span>Slet alle</span>
                    </button>
                </div>
            </div>
            
            <!-- Group Items (initially hidden) -->
            <div id="group-<?php echo $group_id; ?>" class="repeating-group-items" style="display: none; margin-left: 40px; margin-bottom: 16px;">
                <?php foreach($group_homeworks as $homework):
                    $responses = get_homework_student_responses_unique($homework['id']);
                    $totalStudents = count($students);
                    $handedInCount = count($responses);
                    $completionRate = ($totalStudents > 0) ? ($handedInCount / $totalStudents) * 100 : 0;
                    
                    // Determine status
                    $currentDateTime = new DateTime();
                    $startDateTime = new DateTime($homework['start_date']);
                    $deadlineDateTime = new DateTime($homework['deadline']);
                    
                    if($startDateTime <= $currentDateTime && $currentDateTime <= $deadlineDateTime) {
                        $status = 'active';
                        $statusText = 'Aktiv';
                    } elseif($startDateTime > $currentDateTime) {
                        $status = 'upcoming';
                        $statusText = 'Kommende';
                    } else {
                        $status = 'past';
                        $statusText = 'Afsluttet';
                    }

                    // Determine icon style based on status
                    $icon_style = '';
                    if ($status === 'active') {
                        $icon_style = 'background: #2c5530;';
                    } elseif ($status === 'upcoming') {
                        $icon_style = 'background: #FFED29;';
                    } else {
                        if ($handedInCount == $totalStudents && $totalStudents > 0) {
                            $icon_style = 'background: #17a2b8;';
                        } elseif ($handedInCount > 0) {
                            $icon_style = 'background: #ff9800;';
                        } else {
                            $icon_style = 'background: #dc3545;';
                        }
                    }
                ?>
                <a href="index.php?page=teacher_view_homework_handin&id=<?php echo $homework['id']; ?>" class="homework-item" style="margin-bottom: 6px;">
                    <div class="homework-icon" style="<?php echo $icon_style; ?> color: white;">
                        <?php if ($status === 'upcoming'): ?>
                            <i class="fas fa-calendar-alt"></i>
                        <?php elseif ($status === 'active'): ?>
                            <i class="fas fa-pencil-alt"></i>
                        <?php else: ?>
                            <?php if ($handedInCount == $totalStudents): ?>
                                <i class="fas fa-check-circle"></i>
                            <?php elseif ($handedInCount > 0): ?>
                                <i class="fas fa-clock"></i>
                            <?php else: ?>
                                <i class="fas fa-times-circle"></i>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <div class="homework-content">
                        <h3 class="homework-title"><?php echo $homework['homework_name']; ?></h3>
                        <div class="homework-meta">
                            <div class="meta-item">
                                <i class="fas fa-calendar"></i>
                                Start: <?php echo date('d. M Y', strtotime($homework['start_date'])); ?>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-clock"></i>
                                Deadline: <?php echo date('d. M Y', strtotime($homework['deadline'])); ?>
                            </div>
                        </div>
                    </div>

                    <div class="homework-status">
                        <?php
                        $statusBadgeClass = 'status-' . $status;
                        if ($status === 'past') {
                            if ($handedInCount == $totalStudents && $totalStudents > 0) {
                                $statusBadgeClass = 'status-past-complete';
                            } elseif ($handedInCount > 0) {
                                $statusBadgeClass = 'status-past-partial';
                            } else {
                                $statusBadgeClass = 'status-past-none';
                            }
                        }
                        ?>
                        <span class="status-badge <?php echo $statusBadgeClass; ?>"><?php echo $statusText; ?></span>
                        <?php if ($status !== 'upcoming'): ?>
                            <div class="completion-rate">
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $completionRate; ?>%"></div>
                                </div>
                                <span><?php echo $handedInCount; ?>/<?php echo $totalStudents; ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
            
            <!-- Display standalone homeworks -->
            <?php foreach($standalone_homeworks as $homework):
                $responses = get_homework_student_responses_unique($homework['id']);
                $totalStudents = count($students);
                $handedInCount = count($responses);
                $completionRate = ($totalStudents > 0) ? ($handedInCount / $totalStudents) * 100 : 0;
                
                // Determine status
                $currentDateTime = new DateTime();
                $startDateTime = new DateTime($homework['start_date']);
                $deadlineDateTime = new DateTime($homework['deadline']);
                
                if($startDateTime <= $currentDateTime && $currentDateTime <= $deadlineDateTime) {
                    $status = 'active';
                    $statusText = 'Aktiv';
                } elseif($startDateTime > $currentDateTime) {
                    $status = 'upcoming';
                    $statusText = 'Kommende';
                } else {
                    $status = 'past';
                    $statusText = 'Afsluttet';
                }

                // Determine icon style based on status
                $icon_style = '';
                if ($status === 'active') {
                    $icon_style = 'background: #2c5530;'; // Green for active
                } elseif ($status === 'upcoming') {
                    $icon_style = 'background: #FFED29;'; // Yellow for upcoming
                } else {
                    // For finished, use color based on completion status
                    if ($handedInCount == $totalStudents && $totalStudents > 0) {
                        $icon_style = 'background: #17a2b8;'; // Cyan/Blue if all handed in
                    } elseif ($handedInCount > 0) {
                        $icon_style = 'background: #ff9800;'; // Orange if some (but not all) handed in
                    } else {
                        $icon_style = 'background: #dc3545;'; // Red if none handed in
                    }
                }
            ?>
            <a href="index.php?page=teacher_view_homework_handin&id=<?php echo $homework['id']; ?>" class="homework-item">
                <div class="homework-icon" style="<?php echo $icon_style; ?> color: white;">
                    <?php if ($status === 'upcoming'): ?>
                        <i class="fas fa-calendar-alt"></i>
                    <?php elseif ($status === 'active'): ?>
                        <i class="fas fa-pencil-alt"></i>
                    <?php else: ?>
                        <?php if ($handedInCount == $totalStudents): ?>
                            <i class="fas fa-check-circle"></i>
                        <?php elseif ($handedInCount > 0): ?>
                            <i class="fas fa-clock"></i>
                        <?php else: ?>
                            <i class="fas fa-times-circle"></i>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <div class="homework-content">
                    <h3 class="homework-title"><?php echo $homework['homework_name']; ?></h3>
                    <div class="homework-meta">
                        <div class="meta-item">
                            <i class="fas fa-calendar"></i>
                            Start: <?php echo date('d. M Y', strtotime($homework['start_date'])); ?>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-clock"></i>
                            Deadline: <?php echo date('d. M Y', strtotime($homework['deadline'])); ?>
                        </div>
                    </div>
                </div>

                <div class="homework-status">
                    <?php
                    // Determine status badge class based on status and completion
                    $statusBadgeClass = 'status-' . $status;
                    if ($status === 'past') {
                        if ($handedInCount == $totalStudents && $totalStudents > 0) {
                            $statusBadgeClass = 'status-past-complete';
                        } elseif ($handedInCount > 0) {
                            $statusBadgeClass = 'status-past-partial';
                        } else {
                            $statusBadgeClass = 'status-past-none';
                        }
                    }
                    ?>
                    <span class="status-badge <?php echo $statusBadgeClass; ?>"><?php echo $statusText; ?></span>
                    <?php if ($status !== 'upcoming'): ?>
                        <div class="completion-rate">
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $completionRate; ?>%"></div>
                            </div>
                            <span><?php echo $handedInCount; ?>/<?php echo $totalStudents; ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
// Store all homework items for filtering
let allHomeworkItems;

// Initialize when the document is ready
document.addEventListener('DOMContentLoaded', function() {
    showLoading(true);
    
    try {
        // Store all homework items
        allHomeworkItems = Array.from(document.querySelectorAll('.homework-item'));
        
        // Initialize homework count
        updateHomeworkCount();
    } catch (error) {
        console.error('Error initializing homework list:', error);
        showError('Der opstod en fejl under indlæsning af afleveringer.');
    } finally {
        // Hide loading overlay after a small delay to ensure smooth transition
        setTimeout(() => {
            showLoading(false);
        }, 300);
    }
});

function showLoading(show = true) {
    document.getElementById('loadingOverlay').style.display = show ? 'flex' : 'none';
}

function showError(message = '') {
    const errorElement = document.getElementById('errorMessage');
    const errorText = document.getElementById('errorText');
    
    if (message) {
        errorText.textContent = message;
        errorElement.style.display = 'block';
    } else {
        errorElement.style.display = 'none';
    }
}

function parseDanishDate(dateStr) {
    // Convert Danish date format (e.g. "19. Okt 2025" or "19. Oct 2025") to a Date object
    const months = {
        'Jan': 0, 'Feb': 1, 'Mar': 2, 'Apr': 3, 'Maj': 4, 'May': 4, 'Jun': 5,
        'Jul': 6, 'Aug': 7, 'Sep': 8, 'Okt': 9, 'Oct': 9, 'Nov': 10, 'Dec': 11
    };
    
    const parts = dateStr.trim().match(/(\d+)\. (\w+) (\d{4})/);
    if (!parts) {
        console.log('Could not parse date:', dateStr);
        return null;
    }
    
    const day = parseInt(parts[1]);
    const monthStr = parts[2];
    const year = parseInt(parts[3]);
    
    const month = months[monthStr];
    if (month === undefined) {
        console.log('Unknown month:', monthStr);
        return null;
    }
    
    const date = new Date(year, month, day);
    date.setHours(0, 0, 0, 0);
    return date;
}

function applyFilters() {
    showLoading(true);
    showError();
    
    try {
        const dateFromInput = document.getElementById('dateFrom').value;
        const dateToInput = document.getElementById('dateTo').value;
        const status = document.getElementById('statusFilter').value;
        const completion = document.getElementById('completionFilter').value;
        
        // Convert input dates to Date objects at start and end of day
        const dateFrom = dateFromInput ? new Date(dateFromInput) : null;
        const dateTo = dateToInput ? new Date(dateToInput) : null;
        
        if (dateFrom) dateFrom.setHours(0, 0, 0, 0);
        if (dateTo) dateTo.setHours(23, 59, 59, 999);
        
        console.log('Filter dates:', { dateFrom, dateTo });
        
        allHomeworkItems.forEach(item => {
            let show = true;
            
            // Date filtering
            if (dateFrom || dateTo) {
                const startDateText = item.querySelector('.meta-item:nth-child(1)')?.textContent.trim();
                const deadlineDateText = item.querySelector('.meta-item:nth-child(2)')?.textContent.trim();
                
                console.log('Date texts:', { startDateText, deadlineDateText });
                
                if (startDateText && deadlineDateText) {
                    const startMatch = startDateText.match(/Start: (.*)/);
                    const deadlineMatch = deadlineDateText.match(/Deadline: (.*)/);
                    
                    if (startMatch && deadlineMatch) {
                        const startDate = parseDanishDate(startMatch[1]);
                        const endDate = parseDanishDate(deadlineMatch[1]);
                        
                        console.log('Parsed dates:', { 
                            startText: startMatch[1],
                            endText: deadlineMatch[1],
                            startDate,
                            endDate,
                            dateFrom,
                            dateTo
                        });
                        
                        if (startDate && endDate) {
                            // Show homework if it overlaps with the filter date range
                            // Filter logic: Show if homework period overlaps with selected period
                            if (dateFrom && dateTo) {
                                // Both dates set - show if homework overlaps with range
                                if (endDate < dateFrom || startDate > dateTo) {
                                    console.log('Filtered out: no overlap with date range', {
                                        endDate: endDate.toISOString(),
                                        dateFrom: dateFrom.toISOString(),
                                        startDate: startDate.toISOString(),
                                        dateTo: dateTo.toISOString()
                                    });
                                    show = false;
                                }
                            } else if (dateFrom) {
                                // Only from date - show if homework ends on or after this date
                                if (endDate < dateFrom) {
                                    console.log('Filtered out: ends before dateFrom');
                                    show = false;
                                }
                            } else if (dateTo) {
                                // Only to date - show if homework starts on or before this date
                                if (startDate > dateTo) {
                                    console.log('Filtered out: starts after dateTo');
                                    show = false;
                                }
                            }
                        } else {
                            console.log('Could not parse dates, hiding item');
                            show = false; // If dates can't be parsed, hide the item when date filter is active
                        }
                    } else {
                        console.log('No date match found');
                        show = false; // If dates can't be matched, hide the item when date filter is active
                    }
                } else {
                    console.log('Missing date text elements');
                    show = false; // If date elements are missing, hide the item when date filter is active
                }
            }
            
            // Status filtering
            if (status !== 'all') {
                const statusBadge = item.querySelector('.status-badge');
                if (statusBadge) {
                    const statusText = statusBadge.textContent.trim().toLowerCase();
                    if (status === 'active' && statusText !== 'aktiv') show = false;
                    if (status === 'upcoming' && statusText !== 'kommende') show = false;
                    if (status === 'past' && statusText !== 'afsluttet') show = false;
                }
            }
            
            // Completion filtering
            if (completion !== 'all') {
                const completionDiv = item.querySelector('.completion-rate');
                if (completionDiv) {
                    const [handed, total] = completionDiv.textContent.trim().split('/').map(n => parseInt(n));
                    if (completion === 'complete' && handed !== total) show = false;
                    if (completion === 'partial' && (handed === 0 || handed === total)) show = false;
                    if (completion === 'none' && handed !== 0) show = false;
                } else if (completion !== 'none') {
                    show = false;
                }
            }
            
            item.style.display = show ? '' : 'none';
        });
        
        updateHomeworkCount();
    } catch (error) {
        console.error('Error applying filters:', error);
        showError('Der opstod en fejl under filtrering. Prøv venligst igen.');
    } finally {
        showLoading(false);
    }
}

function setDateFilter(period) {
    const now = new Date();
    // Get today in local timezone (not UTC)
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    
    const dateFrom = document.getElementById('dateFrom');
    const dateTo = document.getElementById('dateTo');
    
    let start = new Date(today);
    let end = new Date(today);
    
    switch(period) {
        case 'today':
            // Keep start and end as today
            break;
            
        case 'week':
            // Get Monday of current week (Monday = 1, Sunday = 0)
            const dayOfWeek = today.getDay(); // 0 = Sunday, 1 = Monday, ..., 6 = Saturday
            // Calculate days to subtract to get to Monday
            // If today is Sunday (0), subtract 6 days to get to Monday
            // Otherwise subtract (dayOfWeek - 1) days
            const daysToMonday = dayOfWeek === 0 ? 6 : dayOfWeek - 1;
            start = new Date(today);
            start.setDate(today.getDate() - daysToMonday);
            
            // End is Sunday (6 days after Monday)
            end = new Date(start);
            end.setDate(start.getDate() + 6);
            break;
            
        case 'month':
            start = new Date(today.getFullYear(), today.getMonth(), 1);
            end = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            break;
    }
    
    // Format dates as YYYY-MM-DD using local timezone (not UTC)
    function formatDateLocal(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }
    
    dateFrom.value = formatDateLocal(start);
    dateTo.value = formatDateLocal(end);
    
    console.log('Set date filter:', { period, start, end, startFormatted: dateFrom.value, endFormatted: dateTo.value });
    applyFilters();
}

function clearFilters() {
    // Reset all filter inputs
    document.getElementById('dateFrom').value = '';
    document.getElementById('dateTo').value = '';
    document.getElementById('statusFilter').value = 'all';
    document.getElementById('completionFilter').value = 'all';
    
    // Show all homework items
    allHomeworkItems.forEach(item => {
        item.style.display = '';
    });
    
    updateHomeworkCount();
}

function updateHomeworkCount() {
    const visibleCount = allHomeworkItems.filter(item => item.style.display !== 'none').length;
    const totalCount = allHomeworkItems.length;
    
    document.getElementById('homeworkCount').textContent = 
        `Viser ${visibleCount} ud af ${totalCount} afleveringer`;
}

// ========== BULK OPERATIONS FOR REPEATING HOMEWORK ==========

function toggleGroupVisibility(groupId) {
    const groupItems = document.getElementById('group-' + groupId);
    const toggleBtn = document.getElementById('toggle-' + groupId);
    
    if (groupItems.style.display === 'none') {
        groupItems.style.display = 'block';
        toggleBtn.innerHTML = '<i class="fas fa-chevron-up"></i><span>Skjul</span>';
    } else {
        groupItems.style.display = 'none';
        toggleBtn.innerHTML = '<i class="fas fa-chevron-down"></i><span>Vis alle</span>';
    }
}

function bulkDeleteGroup(groupId, groupName, count) {
    const confirmMessage = `⚠️ ADVARSEL\n\nDu er ved at slette ALLE ${count} lektier i gruppen:\n"${groupName}"\n\nDenne handling kan IKKE fortrydes!\n\nEr du sikker?`;
    
    if (!confirm(confirmMessage)) {
        return;
    }
    
    // Show loading
    const btn = event.target.closest('button');
    const originalHTML = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sletter...';
    
    fetch('ajax/bulk_delete_repeating_homework.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `repeating_group_id=${encodeURIComponent(groupId)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            alert(data.message);
            // Reload page to show updated list
            window.location.reload();
        } else {
            alert('Fejl: ' + data.message);
            btn.disabled = false;
            btn.innerHTML = originalHTML;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Der opstod en fejl ved sletning');
        btn.disabled = false;
        btn.innerHTML = originalHTML;
    });
}



</script>



