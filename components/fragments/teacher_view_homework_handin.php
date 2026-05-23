<?php
// Debug: Check if fragment is being loaded
echo "<!-- Debug: teacher_view_homework_handin fragment loaded -->";

// Check admin access
if(!is_admin()){
    echo "Du har ikke adgang til denne side";    
    header('Location: index.php');
    exit;
}

$homework_id = $_GET['id'] ?? null;
if (!$homework_id) {
    echo "Ingen lektie ID angivet";
    exit;
}

$homework = get_homework($homework_id);
$responses = get_homework_student_responses($homework['id']);
$students = get_students($homework['course_id']);
$feedback = get_feedbacks_from_teacherid_homeworkid($homework['id']);

// Check if belongs to the right organisation
if(!$homework){
    echo "<script>alert('Du forsøger at tilgå en lektie der tilhører en anden organisation. Du viderstilles nu til oversigten.'); window.location.href='index.php?page=dashboard';</script>";
    exit;
}


// Initialize arrays for students who have/haven't handed in their assignments
$handedIn = [];
$notHandedIn = [];

foreach ($students as $student) {
    $foundResponse = null;
    // Search for the student's response in the responses array
    foreach ($responses as $response) {
        if ($response['student_id'] == $student['id']) {
            $foundResponse = $response;
            break; // Stop searching once a matching response is found
        }
    }
    
    if ($foundResponse !== null) {
        // Student has handed in their assignment, include response id
        $handedIn[] = [
            'student' => $student,
            'responseId' => $foundResponse['id'], // Assuming the response array has an 'id' column
            'created_at' => $foundResponse['created_at'],
            'audio_file' => $foundResponse['audio_file'],
            'status' => $foundResponse['status'],
        ];
    } else {
        // Student has not handed in their assignment
        $notHandedIn[] = $student;
    }
}

// Sort the $handedIn array by the most recent handin date
usort($handedIn, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});
?>

<!-- DataTables CSS for Bootstrap 5 -->
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.bootstrap5.min.css"/>
<!-- Font Awesome 5 ... for gender icon-->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
<!-- jQuery (necessary for DataTables and Bootstrap 5) -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.12.1/js/jquery.dataTables.min.js"></script>
<!-- DataTables Bootstrap 5 JS -->
<script src="https://cdn.datatables.net/1.12.1/js/dataTables.bootstrap5.min.js"></script>
<!-- Danish language file for DataTables -->
<script src="https://cdn.datatables.net/plug-ins/1.12.1/i18n/da-DK.json"></script>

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
}

/* Section Cards */
.section-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s ease;
}

.section-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
}

/* Section Headers */
.section-header {
    display: flex;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #f8f9fa;
}

.section-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 1rem;
    font-size: 1.5rem;
    color: white;
}

.section-icon.handed-in {
    background: linear-gradient(135deg, #28a745, #20c997);
}

.section-icon.not-handed-in {
    background: linear-gradient(135deg, #dc3545, #fd7e14);
}

.section-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #2c3e50;
    margin: 0;
}

.section-subtitle {
    color: #6c757d;
    font-size: 0.9rem;
    margin: 0;
}

/* Student Cards */
.student-card {
    background: white;
    border-radius: 15px;
    padding: 1.5rem;
    margin-bottom: 1rem;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    border: 1px solid #e9ecef;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.student-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
    border-color: #007bff;
}

.student-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: linear-gradient(135deg, #007bff, #0056b3);
}

/* Student Info */
.student-info {
    display: flex;
    align-items: center;
    margin-bottom: 1rem;
}

.student-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea, #764ba2);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 1.2rem;
    margin-right: 1rem;
}

.student-details h5 {
    margin: 0;
    font-weight: 600;
    color: #2c3e50;
    font-size: 1.1rem;
}

.student-details p {
    margin: 0;
    color: #6c757d;
    font-size: 0.9rem;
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

.status-indicator.passed {
    background: linear-gradient(135deg, #d4edda, #c3e6cb);
    color: #155724;
    border: 1px solid #c3e6cb;
}

.status-indicator.not-passed {
    background: linear-gradient(135deg, #f8d7da, #f5c6cb);
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.status-indicator.not-submitted {
    background: linear-gradient(135deg, #fff3cd, #ffeaa7);
    color: #856404;
    border: 1px solid #ffeaa7;
}

/* Action Buttons */
.action-button {
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 25px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
}

.action-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0, 123, 255, 0.4);
    color: white;
    text-decoration: none;
}

.action-button:disabled {
    background: #6c757d;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: white;
    padding: 1.5rem;
    border-radius: 15px;
    text-align: center;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    border: 1px solid #e9ecef;
    transition: all 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
}

.stat-number {
    font-size: 2rem;
    font-weight: 700;
    color: #007bff;
    margin-bottom: 0.5rem;
}

.stat-label {
    color: #6c757d;
    font-size: 0.9rem;
    font-weight: 500;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 3rem 2rem;
    color: #6c757d;
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 1rem;
    opacity: 0.5;
}

.empty-state h4 {
    margin-bottom: 0.5rem;
    color: #495057;
}

/* Countdown Timer */
.countdown-timer {
    background: linear-gradient(135deg, #ff6b6b, #ee5a24);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.9rem;
    display: inline-block;
    margin-top: 0.5rem;
}

/* Responsive Design */
@media (max-width: 768px) {
    .modern-container {
        padding: 1rem 0;
    }
    
    .modern-header,
    .section-card {
        padding: 1.5rem;
        margin-bottom: 1rem;
    }
    
    .student-card {
        padding: 1rem;
    }
    
    .student-info {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .student-avatar {
        margin-right: 0;
        margin-bottom: 0.5rem;
    }
    
    /* Make stats grid 2x2 on mobile */
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 0.75rem;
    }
    
    .stat-card {
        padding: 1rem;
    }
    
    .stat-number {
        font-size: 1.5rem;
    }
    
    .stat-label {
        font-size: 0.8rem;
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
</style>

<script>
$(document).ready(function() {
    $('#studentListTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/2.1.0/i18n/da.json',
        }
    });
});
</script>

<div class="modern-container">
    <div class="container">
        <!-- Modern Header -->
        <div class="modern-header fade-in">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="mb-2" style="font-weight: 700; color: #2c3e50; font-size: 2.5rem;">
                        <i class="fas fa-clipboard-list me-3" style="color: #007bff;"></i>
                        Afleveringer
                    </h1>
                    <p class="mb-0" style="color: #6c757d; font-size: 1.1rem;">
                        <i class="fas fa-book me-2"></i>
                        <?php echo $homework['homework_name']; ?>
                    </p>
                </div>
                <div class="btn-group">
                    <button type="button" class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-ellipsis-v me-2"></i>Menu
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="index.php?page=edit_homework&id=<?php echo $homework['id'];?>">
                            <i class="fas fa-edit me-2"></i>Rediger
                        </a></li>
                        <li><a class="dropdown-item" href="index.php?page=view_homework&id=<?php echo $homework['id'];?>">
                            <i class="fas fa-eye me-2"></i>Se lektien
                        </a></li>
                        
                        <?php if (!empty($homework['repeating_group_id'])): 
                           // This is a repeating homework - show bulk operations
                            // Get group info
                            $db->where('repeating_group_id', $homework['repeating_group_id']);
                            $db->where('organisation_id', $_SESSION['organisation']);
                            $group_homeworks = $db->get('homework', null, 'id, homework_name');
                            $group_count = count($group_homeworks);
                            
                            $base_name = homework_repeating_extract_group_base_name($homework['homework_name']);
                        ?>
                        <li><hr class="dropdown-divider"></li>
                        <li class="dropdown-header" style="color: #667eea; font-weight: 600;">
                            <i class="fas fa-layer-group me-2"></i>Gentagende Gruppe
                        </li>
                        <li><a class="dropdown-item text-warning" href="index.php?page=edit_homework&id=<?php echo (int)$homework['id']; ?>">
                            <i class="fas fa-edit me-2"></i>Rediger alle (<?php echo $group_count; ?> lektier)
                        </a></li>
                        <li><a class="dropdown-item text-danger" href="#" onclick="bulkDeleteGroupFromHandin('<?php echo $homework['repeating_group_id']; ?>', '<?php echo htmlspecialchars($base_name); ?>', <?php echo $group_count; ?>); return false;">
                            <i class="fas fa-trash me-2"></i>Slet alle (<?php echo $group_count; ?> lektier)
                        </a></li>
                        <?php endif; ?>
                        
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="javascript:history.back()">
                            <i class="fas fa-arrow-left me-2"></i>Tilbage
                        </a></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Stats Overview -->
        <div class="stats-grid fade-in">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($handedIn); ?></div>
                <div class="stat-label">Afleveret</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($notHandedIn); ?></div>
                <div class="stat-label">Ikke afleveret</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($students); ?></div>
                <div class="stat-label">Total elever</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($handedIn) > 0 ? round((count($handedIn) / count($students)) * 100) : 0; ?>%</div>
                <div class="stat-label">Afleveringsrate</div>
            </div>
        </div>

        <!-- Homework Info Card -->
        <div class="section-card fade-in">
            <div class="row">
                <div class="col-md-6">
                    <h5><i class="fas fa-calendar-alt me-2 text-primary"></i>Startdato</h5>
                    <p class="text-muted"><?php echo convert_mysql_datetime_to_danish_date($homework['start_date']); ?></p>
                </div>
                <div class="col-md-6">
                    <h5><i class="fas fa-clock me-2 text-danger"></i>Deadline</h5>
                    <p class="text-muted"><?php echo convert_mysql_datetime_to_danish_date($homework['deadline']); ?></p>
                </div>
            </div>
        </div>

        <!-- Handed In Section -->
        <div class="section-card slide-in-left">
            <div class="section-header">
                <div class="section-icon handed-in">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div>
                    <h3 class="section-title">Afleveret</h3>
                    <p class="section-subtitle"><?php echo count($handedIn); ?> af <?php echo count($students); ?> elever har afleveret</p>
                </div>
            </div>

            <?php 
                foreach($handedIn as $index => $student){
                    //count the number of feedbacks for this student
                    $responseCount = 0;
                    foreach($responses as $r){
                        if($r['student_id'] == $student['student']['id']){
                            $responseCount++;
                        }
                    }
                    $last_handin = convert_mysql_datetime_to_danish($student['created_at']);
                    $feedbackCount = 0;
                    foreach($feedback as $f){
                        if($f['student_id'] == $student['student']['id']){
                            $feedbackCount++;
                        }
                    }

                    // find latest feedback date for this student
                    $latestFeedback = null;
                    foreach($feedback as $f){
                        if($f['student_id'] == $student['student']['id']){
                            if($latestFeedback == null){
                                $latestFeedback = $f;
                            }else{
                                if($f['created_at'] > $latestFeedback['created_at']){
                                    $latestFeedback = $f;
                                }
                            }
                        }
                    }
                    if($latestFeedback != null){
                        $latestFeedback = convert_mysql_datetime_to_danish($latestFeedback['created_at']);
                    }

                    // check if any of this students responses has "passed" column value 1
                    $passed = false;
                    foreach($responses as $r){
                        if($r['student_id'] == $student['student']['id']){
                            if($r['passed'] == 1){
                                $passed = true;
                            }
                        }
                    }
                    
                    $statusClass = "not-passed";
                    $statusText = "Ikke bestået";
                    if($passed){
                        $statusClass = "passed";
                        $statusText = "Bestået";
                    }

                    $studentName = $student['student']['first_name'] . " " . $student['student']['last_name'];
                    $initials = strtoupper(substr($student['student']['first_name'], 0, 1) . substr($student['student']['last_name'], 0, 1));
            ?>
                <div class="student-card" style="animation-delay: <?php echo $index * 0.1; ?>s;">
                    <div class="student-info">
                        <div class="student-avatar">
                            <?php echo $initials; ?>
                        </div>
                        <div class="student-details">
                            <h5><?php echo $studentName; ?></h5>
                            <p>Seneste aflevering: <?php echo $last_handin; ?></p>
                        </div>
                    </div>
                    
                    <div class="status-indicator <?php echo $statusClass; ?>">
                        <i class="fas <?php echo $passed ? 'fa-check-circle' : 'fa-times-circle'; ?> me-2"></i>
                        <?php echo $statusText; ?>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <small class="text-muted">
                                <i class="fas fa-paper-plane me-1"></i>
                                Afleveret: <?php echo $responseCount; ?> gange
                            </small>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted">
                                <i class="fas fa-comment me-1"></i>
                                Feedback: <?php echo $feedbackCount; ?> gange
                            </small>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted">
                                <i class="fas fa-clock me-1"></i>
                                Seneste feedback: <?php echo $latestFeedback ? $latestFeedback : 'Ingen'; ?>
                            </small>
                        </div>
                    </div>
                    
                    <a href="index.php?page=teacher_view_homework_feedback&homework_id=<?php echo $homework['id']; ?>&student_id=<?php echo $student['student']['id']; ?>" 
                       class="action-button">
                        <i class="fas fa-eye me-2"></i>Se aflevering
                    </a>
                </div>
            <?php } ?>

            <?php 
            if(count($handedIn) == 0){ ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h4>Endnu ingen afleveringer</h4>
                    <p>Eleverne har endnu ikke afleveret denne lektie.</p>
                </div>
            <?php }
            ?>
        </div>

        <!-- Not Handed In Section -->
        <div class="section-card slide-in-right">
            <div class="section-header">
                <div class="section-icon not-handed-in">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div>
                    <h3 class="section-title">Ikke afleveret</h3>
                    <p class="section-subtitle"><?php echo count($notHandedIn); ?> af <?php echo count($students); ?> elever mangler at aflevere</p>
                </div>
            </div>

            <?php foreach($notHandedIn as $index => $student){ 
                $studentName = $student['first_name'] . " " . $student['last_name'];
                $initials = strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1));
            ?>
                <div class="student-card" style="animation-delay: <?php echo $index * 0.1; ?>s;">
                    <div class="student-info">
                        <div class="student-avatar">
                            <?php echo $initials; ?>
                        </div>
                        <div class="student-details">
                            <h5><?php echo $studentName; ?></h5>
                            <p>Har endnu ikke afleveret</p>
                        </div>
                    </div>
                    
                    <div class="status-indicator not-submitted">
                        <i class="fas fa-clock me-2"></i>
                        Ikke afleveret
                    </div>
                    
                    <div class="countdown-timer deadlinecounter">
                        <i class="fas fa-hourglass-half me-2"></i>
                        <span class="countdown-text">Indlæser...</span>
                    </div>
                </div>
            <?php } ?>
            
            <?php if(count($notHandedIn) == 0){ ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle" style="color: #28a745;"></i>
                    <h4>Alle har afleveret!</h4>
                    <p>Alle elever har afleveret denne lektie.</p>
                </div>
            <?php } ?>
        </div>
    </div>
</div>

<?php
$deadline = new DateTime($homework['deadline']);
$formattedDeadline = $deadline->format('Y-m-d\TH:i:s\Z');
?>
<script>
var countDownDate = new Date("<?php echo $formattedDeadline; ?>").getTime();

function updateCountdown() {
    // Create a new date instance and get the current date
    var now = new Date().getTime();
    // Find the distance between now and the count down date
    var distance = countDownDate - now;
    // Time calculations for days, hours, minutes and seconds
    var days = Math.floor(distance / (1000 * 60 * 60 * 24));
    var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
    var seconds = Math.floor((distance % (1000 * 60)) / 1000);
    
    // Output the result in elements with class="countdown-text"
    var elements = document.getElementsByClassName("countdown-text");
    for (var i = 0; i < elements.length; i++) {
        if (distance > 0) {
            elements[i].innerHTML = days + "d " + hours + "t " + minutes + "m " + seconds + "s ";
        } else {
            elements[i].innerHTML = "Overskredet!";
        }
    }
    
    // If the count down is over, write some text
    if (distance < 0) {
        clearInterval(x);
        for (var i = 0; i < elements.length; i++) {
            elements[i].innerHTML = "Overskredet!";
        }
    }
}

// Update the countdown every second
var x = setInterval(updateCountdown, 1000);

// Add animation classes to cards when they come into view
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.student-card');
    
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

// ========== BULK OPERATIONS FOR REPEATING HOMEWORK ==========

function bulkDeleteGroupFromHandin(groupId, groupName, count) {
    const confirmMessage = `⚠️ ADVARSEL\n\nDu er ved at slette ALLE ${count} lektier i gruppen:\n"${groupName}"\n\nDenne handling kan IKKE fortrydes!\n\nEr du sikker?`;
    
    if (!confirm(confirmMessage)) {
        return;
    }
    
    // Show loading
    const loadingHtml = `
        <div style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.7); z-index: 9999; display: flex; align-items: center; justify-content: center;">
            <div style="background: white; padding: 30px; border-radius: 15px; text-align: center;">
                <i class="fas fa-spinner fa-spin" style="font-size: 3rem; color: #667eea;"></i>
                <p style="margin-top: 15px; font-weight: 600;">Sletter ${count} lektier...</p>
            </div>
        </div>
    `;
    document.body.insertAdjacentHTML('beforeend', loadingHtml);
    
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
            // Redirect to homework list
            window.location.href = 'index.php?page=teacher_homework';
        } else {
            alert('Fejl: ' + data.message);
            // Remove loading
            document.querySelector('[style*="position: fixed"]').remove();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Der opstod en fejl ved sletning');
        // Remove loading
        document.querySelector('[style*="position: fixed"]').remove();
    });
}

</script>
