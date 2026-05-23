<?php
// Check admin access and process form BEFORE any HTML output
if(!is_admin()){
    echo "Du har ikke adgang til denne side";    
    header('Location: index.php');
    exit;
}

// Function to generate homework content for repeating assignments
function generateRepeatingHomeworkContent($selections) {
    global $db;
    $content = [];
    
    if ($selections['distributionType'] == 'ayah') {
        // Ayah-based repeating assignment
        $startSurah = $selections['startSurah'];
        $startAyah = $selections['startAyah'];
        $endSurah = $selections['endSurah'];
        $endAyah = $selections['endAyah'];
        $ayahsPerInterval = $selections['ayahsPerInterval'];
        
        if ($startSurah && $startAyah && $endSurah && $endAyah) {
            $surahData = json_decode(file_get_contents('includes/surah_info.json'), true);
            $currentSurah = $startSurah;
            $currentAyah = $startAyah;
            $content_order = 0;
            
            while ($currentSurah <= $endSurah) {
                if ($currentSurah == $endSurah && $currentAyah > $endAyah) {
                    break;
                }
                
                $intervalAyahs = [];
                $ayahsInInterval = 0;
                
                while ($ayahsInInterval < $ayahsPerInterval && $currentSurah <= $endSurah) {
                    if ($currentSurah == $endSurah && $currentAyah > $endAyah) {
                        break;
                    }
                    
                    $intervalAyahs[] = "{$currentSurah}:{$currentAyah}";
                    $ayahsInInterval++;
                    
                    // Move to next ayah
                    $currentAyah++;
                    if ($currentAyah > $surahData['surahs'][$currentSurah - 1]['verses']) {
                        $currentAyah = 1;
                        $currentSurah++;
                    }
                }
                
                // Create one homework_content entry per interval with comma-separated ayahs
                $ayahsWithBrackets = array_map(function($ayah) { return "{" . $ayah . "}"; }, $intervalAyahs);
                $ayahText = implode(',', $ayahsWithBrackets);
                $content[] = array(
                    'text' => $ayahText,
                    'content_order' => $content_order,
                    'multiple' => 0,
                    'audio_file' => '',
                    'type' => 0
                );
                
                $content_order++;
            }
        }
    } else {
        // Page-based repeating assignment
        $startPage = $selections['startPage'];
        $endPage = $selections['endPage'];
        $pagesPerDay = $selections['pagesPerDay'];
        
        if ($startPage && $endPage) {
            $totalPages = $endPage - $startPage + 1;
            $numIntervals = ceil($totalPages / $pagesPerDay);
            
            for ($interval = 0; $interval < $numIntervals; $interval++) {
                $intervalStartPage = $startPage + ($interval * $pagesPerDay);
                $intervalEndPage = min($intervalStartPage + $pagesPerDay - 1, $endPage);
                
                $pageText = "PAGE:{$intervalStartPage}-{$intervalEndPage}";
                $content[] = array(
                    'text' => $pageText,
                    'content_order' => $interval,
                    'multiple' => 0,
                    'audio_file' => '',
                    'type' => 0
                );
            }
        }
    }
    
    return $content;
}

$homework = null;
$homework_content = [];
$homework_id = null;

if (isset($_SESSION['repeating_homework_data'])) {
    // New repeating homework from session
    $homework = $_SESSION['repeating_homework_data'];
    $homework['assignment_type'] = 'repeating';
    
    // Generate homework_content based on session selections
    $selections = $_SESSION['repeating_homework_selections'];
    $homework_content = generateRepeatingHomeworkContent($selections);
    
} else {
    // No session data - redirect back to create homework
    echo "<script>alert('Ingen gentaget opgave data fundet. Gå tilbage og opret en gentaget opgave.'); window.location.href='index.php?page=create_homework';</script>";
    exit;
}

// Handle form submission
$updated = 0;
if (isset($_POST['submit'])) {
    // Get manual lesson data from form
    $startDates = $_POST['start_dates'] ?? [];
    $deadlines = $_POST['deadlines'] ?? [];
    
    // Prepare base homework data
    unset($homework['assignment_type']);
    unset($homework['distribution_type']);
    unset($homework['pages_per_day']);
    unset($homework['start_page']);
    unset($homework['end_page']);
    unset($homework['ayahs_per_interval']);
    unset($homework['start_surah']);
    unset($homework['start_ayah']);
    unset($homework['end_surah']);
    unset($homework['end_ayah']);
    unset($homework['selected_days']);
    
    // Create separate homework entries for each lesson
    $homework_ids = [];
    $lesson_count = 0;
    
    // Generate unique repeating_group_id for this set of homework
    $repeating_group_id = uniqid('repeat_', true);
    
    foreach ($homework_content as $index => $content) {
        $lesson_count++;
        
        // Create unique homework entry for each lesson
        $lesson_homework = $homework;
        $rangeLabel = repeating_homework_lesson_range_label_from_content_text($content['text'] ?? '');
        if ($rangeLabel !== '') {
            $lesson_homework['homework_name'] = homework_repeating_compose_lesson_name($homework['homework_name'], $rangeLabel);
        } else {
            $lesson_homework['homework_name'] = homework_repeating_compose_lesson_name($homework['homework_name'], 'Lektion ' . $lesson_count);
        }
        $lesson_homework['repeating_group_id'] = $repeating_group_id;
        
        // Add lesson-specific dates
        if (isset($startDates[$index]) && !empty($startDates[$index])) {
            $lesson_homework['start_date'] = $startDates[$index] . ' 00:00:00';
        } else {
            $lesson_homework['start_date'] = date('Y-m-d H:i:s', strtotime('+' . ($index * 7) . ' days'));
        }
        
        if (isset($deadlines[$index]) && !empty($deadlines[$index])) {
            $lesson_homework['deadline'] = $deadlines[$index] . ' 23:59:00';
        } else {
            $lesson_homework['deadline'] = date('Y-m-d H:i:s', strtotime('+' . (($index * 7) + 6) . ' days'));
        }
        
        // Add required fields
        $lesson_homework['display_id'] = $lesson_count;
        $lesson_homework['status'] = 1;
        
        // Insert homework entry for this lesson
        $homework_id = $db->insert('homework', $lesson_homework);
        
        
        // Debug: Log any database errors
        if (!$homework_id) {
            error_log("Failed to insert homework: " . $db->getLastError());
            error_log("Data: " . print_r($lesson_homework, true));
        }
        
        if ($homework_id) {
            $homework_ids[] = $homework_id;
            
            // Insert homework_content for this lesson
            $content['homework_id'] = $homework_id;
            $content['content_order'] = 0;
            $content['multiple'] = 0;
            
            if (!isset($content['audio_file']) || empty($content['audio_file'])) {
                $content['audio_file'] = '';
            }
            if (!isset($content['type'])) {
                $content['type'] = 0;
            }
            
            $content_id = $db->insert('homework_content', $content);
            if (!$content_id) {
                $updated = 2;
                break;
            }
        } else {
            $updated = 2;
            $error_message = $db->getLastError();
            break;
        }
    }
    
    if (count($homework_ids) == $lesson_count && $updated != 2) {
        $updated = 1;
    }
    
    if ($updated == 1) {
        // Clear session data
        unset($_SESSION['repeating_homework_data']);
        unset($_SESSION['repeating_homework_selections']);
        
        echo "<script>alert('Gentaget opgave oprettet med " . count($homework_ids) . " lektioner!'); window.location.href='index.php?page=teacher_homework';</script>";
    } elseif ($updated == 2) {
        // Show error message
        $error_msg = isset($error_message) ? $error_message : 'Ukendt fejl';
        echo "<script>alert('Fejl ved oprettelse af gentaget opgave: " . addslashes($error_msg) . "');</script>";
    }
}
?>

<style>
/* Include theme colors */
@import url('../assets/css/theme-colors.css');

.schedule-container {
    min-height: 80vh;
    background: var(--teacher-bg-main);
    padding: 2rem 0;
}

.schedule-card {
    animation: slideIn 0.6s ease-out;
    border-radius: 20px;
    backdrop-filter: blur(10px);
    background: rgba(255, 255, 255, 0.95);
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.day-btn {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    font-weight: 600;
    transition: all 0.3s ease;
}

.day-btn:hover {
    transform: scale(1.1);
}

.table-responsive {
    border-radius: 15px;
    overflow: hidden;
}

.table {
    margin-bottom: 0;
}

.table thead {
    background: var(--teacher-bg-main);
    color: white;
}

.table thead th {
    border: none;
    padding: 1rem;
    font-weight: 600;
}

.table tbody tr {
    transition: all 0.3s ease;
}

.table tbody tr:hover {
    background-color: #f8f9fa;
    transform: translateX(5px);
}

.day-select option:disabled {
    color: #999;
    background-color: #f5f5f5;
    font-style: italic;
}

.form-control {
    border-radius: 10px;
    border: 2px solid #e9ecef;
    transition: all 0.3s ease;
}

.form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
}
</style>

<!-- Flatpickr CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<!-- Flatpickr JS -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="assets/js/repeating_schedule_shared.js"></script>

<div class="schedule-container teacher-theme">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-11 col-xl-10">
                <div class="card schedule-card shadow-lg border-0">
                    <div class="card-body p-5">

                        <div class="text-center mb-5">
                            <i class="fas fa-calendar-alt fa-3x text-primary mb-3"></i>
                            <h2 style="color: #333; font-weight: 600;">Planlæg Gentaget Opgave</h2>
                            <p class="text-muted">Sæt deadlines og dage for hver lektie</p>
                        </div>

                        <?php if ($updated == 1): ?>
                        <div class="alert alert-success" role="alert">
                            <i class="fas fa-check-circle"></i> Planlægning er blevet gemt!   
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($updated == 2): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-circle"></i> Der skete en fejl under gemning af planlægning
                        </div>
                        <?php endif; ?>

                        <?php if ($homework): ?>
                        
                        <div class="mb-4 p-4" style="background: #f8f9fa; border-radius: 15px;">
                            <h4><i class="fas fa-book-reader text-primary me-2"></i><?php echo htmlspecialchars($homework['homework_name']); ?></h4>
                            <p class="text-muted mb-2"><?php echo htmlspecialchars($homework['short_desc']); ?></p>
                            <p class="text-info mb-0">
                                <i class="fas fa-calendar-check me-2"></i> 
                                Startdato: <?php echo date('d/m/Y', strtotime($homework['start_date'])); ?>
                            </p>
                        </div>

                        <form class="custom-form" method="POST" action="index.php?page=schedule_repeating_homework">
                            
                            <div class="mb-5">
                                <h4 class="mb-3"><i class="fas fa-calendar-week text-primary me-2"></i>Vælg dage for lektier</h4>
                                <div class="d-flex gap-2 flex-wrap justify-content-center">
                                    <button type="button" class="btn btn-outline-primary day-btn" data-day="1">M</button>
                                    <button type="button" class="btn btn-outline-primary day-btn" data-day="2">T</button>
                                    <button type="button" class="btn btn-outline-primary day-btn" data-day="3">O</button>
                                    <button type="button" class="btn btn-outline-primary day-btn" data-day="4">T</button>
                                    <button type="button" class="btn btn-outline-primary day-btn" data-day="5">F</button>
                                    <button type="button" class="btn btn-outline-primary day-btn" data-day="6">L</button>
                                    <button type="button" class="btn btn-outline-primary day-btn" data-day="0">S</button>
                                </div>
                                <input type="hidden" name="selected_days" id="selected_days" value="">
                            </div>

                            <div class="mb-4">
                                <h4 class="mb-3"><i class="fas fa-tasks text-primary me-2"></i>Planlæg lektier</h4>
                                <p class="text-muted">Du kan redigere datoerne manuelt. Når du ændrer en lektion, tilpasses efterfølgende lektioner automatisk.</p>
                            </div>

                            <div class="table-responsive shadow-sm">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th><i class="fas fa-hashtag me-2"></i>Lektion</th>
                                            <th><i class="fas fa-book me-2"></i>Indhold</th>
                                            <th><i class="fas fa-play-circle me-2"></i>Start dato</th>
                                            <th><i class="fas fa-flag-checkered me-2"></i>Deadline</th>
                                            <th><i class="fas fa-calendar-day me-2"></i>Dag</th>
                                        </tr>
                                    </thead>
                                    <tbody id="lesson-schedule">
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-5">
                                                <i class="fas fa-info-circle fa-2x mb-3 d-block"></i>
                                                Vælg dage ovenfor for at se planlægningen
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-5">
                                <a href="index.php?page=create_repeating_homework" class="btn btn-outline-secondary btn-lg" style="border-radius: 25px; padding: 12px 30px;">
                                    <i class="fas fa-arrow-left me-2"></i>Gå tilbage
                                </a>
                                <button class="btn btn-primary btn-lg" type="submit" name="submit" style="border-radius: 25px; padding: 12px 40px; font-weight: 600; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);">
                                    <i class="fas fa-save me-2"></i>Gem Planlægning
                                </button>
                            </div>

                        </form>

                        <?php else: ?>
                        <div class="alert alert-warning">
                            <h4><i class="fas fa-exclamation-triangle me-2"></i>Ingen gentaget opgave fundet</h4>
                            <p>Denne side er kun til gentaget opgaver. Gå tilbage og vælg en gentaget opgave.</p>
                            <a href="index.php?page=create_repeating_homework" class="btn btn-primary">
                                <i class="fas fa-arrow-left me-2"></i>Gå tilbage
                            </a>
                        </div>
                        <?php endif; ?>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const RS = window.KoranRepeatingSchedule;
    const startDate = '<?php echo date('Y-m-d', strtotime($homework['start_date'])); ?>';
    const homeworkContent = <?php echo json_encode($homework_content); ?>;
    let selectedDays = [1, 2, 3, 4, 5, 6, 0]; // Default: All days
    let lessonSchedule = [];
    
    // Handle day button clicks
    const dayButtons = document.querySelectorAll('.day-btn');
    dayButtons.forEach(button => {
        button.addEventListener('click', function() {
            const day = parseInt(this.dataset.day);
            
            if (selectedDays.includes(day)) {
                selectedDays = selectedDays.filter(d => d !== day);
                this.classList.remove('btn-primary');
                this.classList.add('btn-outline-primary');
            } else {
                selectedDays.push(day);
                this.classList.remove('btn-outline-primary');
                this.classList.add('btn-primary');
            }
            
            updateLessonSchedule();
        });
    });

    function updateLessonSchedule() {
        if (selectedDays.length === 0) {
            document.getElementById('lesson-schedule').innerHTML = 
                '<tr><td colspan="5" class="text-center text-muted py-5"><i class="fas fa-info-circle fa-2x mb-3 d-block"></i>Vælg mindst én dag for at se planlægningen</td></tr>';
            return;
        }

        const startDateObj = new Date(startDate);
        lessonSchedule = [];
        let currentLessonDate = new Date(startDateObj);
        const today = new Date();
        today.setHours(0, 0, 0, 0);

        for (let i = 0; i < homeworkContent.length; i++) {
            let lessonStartDate, lessonDeadline;
            
            if (i === 0) {
                lessonStartDate = new Date(today);
                lessonDeadline = new Date(startDateObj);
            } else {
                const prevLesson = lessonSchedule[i - 1];
                lessonStartDate = new Date(prevLesson.deadline);
                lessonStartDate.setDate(lessonStartDate.getDate() + 1);
                
                lessonDeadline = new Date(lessonStartDate);
                
                if (selectedDays.length === 7) {
                    lessonDeadline = new Date(lessonStartDate);
                } else {
                    let attempts = 0;
                    while (!selectedDays.includes(lessonDeadline.getDay()) && attempts < 7) {
                        lessonDeadline.setDate(lessonDeadline.getDate() + 1);
                        attempts++;
                    }
                    
                    if (attempts >= 7) {
                        lessonDeadline = new Date(lessonStartDate);
                    }
                }
            }
            
            if (lessonStartDate < today) {
                lessonStartDate = new Date(today);
                if (i === 0) {
                    lessonDeadline = new Date(startDateObj);
                } else {
                    lessonDeadline = new Date(lessonStartDate);
                    if (selectedDays.length < 7) {
                        let attempts = 0;
                        while (!selectedDays.includes(lessonDeadline.getDay()) && attempts < 7) {
                            lessonDeadline.setDate(lessonDeadline.getDate() + 1);
                            attempts++;
                        }
                    }
                }
            }
            
            const actualDayOfWeek = lessonDeadline.getDay();
            
            lessonSchedule.push({
                lesson: i + 1,
                content: homeworkContent[i].text,
                startDate: lessonStartDate,
                deadline: lessonDeadline,
                day: actualDayOfWeek,
                dayName: RS.getDayName(actualDayOfWeek)
            });
        }

        renderLessonSchedule();
    }

    function renderLessonSchedule() {
        // Destroy existing Flatpickr instances before re-rendering
        document.querySelectorAll('.start-date-input, .deadline-input').forEach(input => {
            if (input._flatpickr) {
                input._flatpickr.destroy();
            }
        });
        
        const tbody = document.getElementById('lesson-schedule');
        tbody.innerHTML = lessonSchedule.map((lesson, index) => `
            <tr>
                <td style="font-weight: 600;">${lesson.lesson}</td>
                <td style="font-weight: 600; color: #667eea;">${RS.formatContentAsRanges(lesson.content)}</td>
                <td>
                    <input type="text" class="form-control start-date-input" data-index="${index}" name="start_dates[${index}]" value="${RS.formatDateYMD(lesson.startDate)}" readonly>
                </td>
                <td>
                    <input type="text" class="form-control deadline-input" data-index="${index}" name="deadlines[${index}]" value="${RS.formatDateYMD(lesson.deadline)}" readonly>
                </td>
                <td>
                    <select class="form-control day-select" data-index="${index}" name="day_of_week[${index}]">
                        <option value="1" ${lesson.day === 1 ? 'selected' : ''} ${!selectedDays.includes(1) ? 'disabled' : ''}>Mandag</option>
                        <option value="2" ${lesson.day === 2 ? 'selected' : ''} ${!selectedDays.includes(2) ? 'disabled' : ''}>Tirsdag</option>
                        <option value="3" ${lesson.day === 3 ? 'selected' : ''} ${!selectedDays.includes(3) ? 'disabled' : ''}>Onsdag</option>
                        <option value="4" ${lesson.day === 4 ? 'selected' : ''} ${!selectedDays.includes(4) ? 'disabled' : ''}>Torsdag</option>
                        <option value="5" ${lesson.day === 5 ? 'selected' : ''} ${!selectedDays.includes(5) ? 'disabled' : ''}>Fredag</option>
                        <option value="6" ${lesson.day === 6 ? 'selected' : ''} ${!selectedDays.includes(6) ? 'disabled' : ''}>Lørdag</option>
                        <option value="0" ${lesson.day === 0 ? 'selected' : ''} ${!selectedDays.includes(0) ? 'disabled' : ''}>Søndag</option>
                    </select>
                </td>
            </tr>
        `).join('');
        
        // Initialize Flatpickr and event listeners after rendering
        initializeFlatpickr();
        addManualEditListeners();
    }
    
    function initializeFlatpickr() {
        // Initialize Flatpickr for all date inputs with day restrictions
        const flatpickrConfig = {
            dateFormat: "Y-m-d",
            locale: RS.flatpickrDaLocale(),
            disable: [
                function(date) {
                    // Disable days that are not in selectedDays
                    return !selectedDays.includes(date.getDay());
                }
            ]
        };
        
        // Initialize for start date inputs
        document.querySelectorAll('.start-date-input').forEach(input => {
            flatpickr(input, {
                ...flatpickrConfig,
                onChange: function(selectedDates, dateStr, instance) {
                    const index = parseInt(input.dataset.index);
                    const newStartDate = selectedDates[0];
                    
                    // Update this lesson's start date
                    lessonSchedule[index].startDate = newStartDate;
                    
                    // Calculate new deadline (keep same duration)
                    const oldDuration = (lessonSchedule[index].deadline - new Date(RS.formatDateYMD(lessonSchedule[index].startDate))) / (1000 * 60 * 60 * 24);
                    const newDeadline = new Date(newStartDate);
                    newDeadline.setDate(newDeadline.getDate() + oldDuration);
                    lessonSchedule[index].deadline = newDeadline;
                    
                    // Update deadline input
                    const deadlineInput = document.querySelector(`.deadline-input[data-index="${index}"]`);
                    if (deadlineInput._flatpickr) {
                        deadlineInput._flatpickr.setDate(newDeadline);
                    }
                    
                    // Auto-adjust subsequent lessons
                    adjustSubsequentLessons(index);
                }
            });
        });
        
        // Initialize for deadline inputs
        document.querySelectorAll('.deadline-input').forEach(input => {
            flatpickr(input, {
                ...flatpickrConfig,
                onChange: function(selectedDates, dateStr, instance) {
                    const index = parseInt(input.dataset.index);
                    const newDeadline = selectedDates[0];
                    
                    // Validate deadline is after start date
                    if (newDeadline <= lessonSchedule[index].startDate) {
                        alert('Deadline skal være efter startdato');
                        instance.setDate(lessonSchedule[index].deadline);
                        return;
                    }
                    
                    // Update this lesson's deadline
                    lessonSchedule[index].deadline = newDeadline;
                    
                    // Update day based on new deadline
                    lessonSchedule[index].day = newDeadline.getDay();
                    const daySelect = document.querySelector(`.day-select[data-index="${index}"]`);
                    daySelect.value = newDeadline.getDay();
                    
                    // Auto-adjust subsequent lessons
                    adjustSubsequentLessons(index);
                }
            });
        });
    }
    
    function addManualEditListeners() {
        // Listen to day changes (date changes are now handled by Flatpickr)
        document.querySelectorAll('.day-select').forEach(select => {
            select.addEventListener('change', function() {
                const index = parseInt(this.dataset.index);
                const newDay = parseInt(this.value);
                
                // Update lesson day and recalculate deadline to match selected day
                lessonSchedule[index].day = newDay;
                
                // Find next occurrence of selected day from start date
                const newDeadline = new Date(lessonSchedule[index].startDate);
                while (newDeadline.getDay() !== newDay) {
                    newDeadline.setDate(newDeadline.getDate() + 1);
                }
                
                lessonSchedule[index].deadline = newDeadline;
                
                // Update deadline input with Flatpickr
                const deadlineInput = document.querySelector(`.deadline-input[data-index="${index}"]`);
                if (deadlineInput._flatpickr) {
                    deadlineInput._flatpickr.setDate(newDeadline);
                }
                
                // Auto-adjust subsequent lessons
                adjustSubsequentLessons(index);
            });
        });
    }
    
    function adjustSubsequentLessons(changedIndex) {
        // Adjust all lessons after the changed one
        for (let i = changedIndex + 1; i < lessonSchedule.length; i++) {
            const prevLesson = lessonSchedule[i - 1];
            
            // Start date = previous lesson deadline + 1 day
            const newStartDate = new Date(prevLesson.deadline);
            newStartDate.setDate(newStartDate.getDate() + 1);
            lessonSchedule[i].startDate = newStartDate;
            
            // Keep same duration as before
            const currentDuration = (lessonSchedule[i].deadline - new Date(document.querySelector(`.start-date-input[data-index="${i}"]`).value)) / (1000 * 60 * 60 * 24);
            
            // Calculate new deadline
            const newDeadline = new Date(newStartDate);
            
            // Try to match the same day of week
            const targetDay = lessonSchedule[i].day;
            while (newDeadline.getDay() !== targetDay) {
                newDeadline.setDate(newDeadline.getDate() + 1);
            }
            
            lessonSchedule[i].deadline = newDeadline;
        }
        
        // Re-render the table
        renderLessonSchedule();
    }

    function getSelectedDayNames() {
        return selectedDays.map(day => RS.getDayName(day)).join(', ');
    }

    // Initialize
    updateLessonSchedule();
    
    // Set initial button states
    dayButtons.forEach(button => {
        const day = parseInt(button.dataset.day);
        if (selectedDays.includes(day)) {
            button.classList.remove('btn-outline-primary');
            button.classList.add('btn-primary');
        }
    });
});
</script>

