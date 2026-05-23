<?php 
require_once('config.php');

if(!is_superadmin()){
    echo "<script> alert('Du har ikke adgang til denne side.'); </script>";
    exit;
}

/**
 * Get the name of the teacher based on the teacher ID.
 *
 * @param int $teacherId
 * @param array $teachers
 * @return string|null
 */
function getTeacherNameById($teacherId, $teachers) {
    foreach ($teachers as $teacher) {
        if ($teacher['id'] == $teacherId) {
            return $teacher['first_name'];
        }
    }
    return null; // Return null if the teacher ID is not found
}

/**
 * Get the name of the course based on the course ID.
 *
 * @param int $courseId
 * @param array $courses
 * @return string|null
 */
function getCourseNameById($courseId, $courses) {
    foreach ($courses as $course) {
        if ($course['id'] == $courseId) {
            return $course['name'];
        }
    }
    return null; // Return null if the course ID is not found
}

$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add a new link
    if (isset($_POST['add_link'])) {
        $teacher_id = $_POST['teacher_id'];
        $course_id = $_POST['course_id'];

        // Check if the link already exists
        $existingLink = $db->where('teacher_id', $teacher_id)
                           ->where('course_id', $course_id)
                           ->getOne('course_teacher');

        if ($existingLink) {
            $message = 'Link findes allerede.....';
            $messageType = 'warning';
        } else {
            // Insert the new link into the database
            $data = [
                'teacher_id' => $teacher_id,
                'course_id' => $course_id
            ];
            $db->insert('course_teacher', $data);
            $message = 'Link tilføjet.';
            $messageType = 'success';
        }
    }

    // Remove a link
    if (isset($_POST['remove_link'])) {
        $link_id = $_POST['link_id'];

        // Delete the link from the database
        $db->where('id', $link_id)->delete('course_teacher');
        $message = 'Link Slettet.';
        $messageType = 'danger';
    }
} // end form submission 

// Fetch all teachers
$teachers = $db->rawQuery('SELECT id, first_name FROM teachers WHERE organisation = ?', [$_SESSION['organisation']]);

// Fetch all courses
$courses = $db->rawQuery('SELECT id, name FROM courses WHERE organisation = ?', [$_SESSION['organisation']]);

// Fetch existing links between teachers and courses
$db->where ('organisation', $_SESSION['organisation']);
$teacherids = $db->get ('teachers');
$db->where ('organisation', $_SESSION['organisation']);
$coursesids = $db->get ('courses');

$teacherids2 = array();
$coursesids2 = array();

//make a new array of $coursesids consisting only of the id's
foreach($coursesids as $course){
    $courseids2[] = $course['id'];
}
//make a new array of $teacherids consisting only of the id's
foreach($teacherids as $teacher){
    $teacherids2[] = $teacher['id'];
}

//get all the links for the organisation
$db->where('teacher_id', $teacherids2, 'IN');
$db->where('course_id', $courseids2, 'IN');
$alllinksfororganisation = $db->get('course_teacher');
?>

<style>
/* Modern Glassmorphism Design */
body {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

.modern-container {
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(20px);
    border-radius: 20px;
    border: 1px solid rgba(255, 255, 255, 0.2);
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    padding: 2rem;
    margin: 2rem auto;
    max-width: 1400px;
    width: 95%;
}

.modern-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 2rem;
    border-radius: 15px;
    margin-bottom: 2rem;
    text-align: center;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}

.modern-header h1 {
    margin: 0;
    font-size: 2.5rem;
    font-weight: 700;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}

.form-section {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 15px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.table-section {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 15px;
    padding: 2rem;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.form-title, .table-title {
    color: #2c3e50;
    font-size: 1.8rem;
    font-weight: 600;
    margin-bottom: 1.5rem;
    padding-bottom: 0.5rem;
    border-bottom: 3px solid #667eea;
}

.table-container {
    overflow-x: auto;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.table {
    margin-bottom: 0;
    background: white;
    border-radius: 10px;
    overflow: hidden;
}

.table thead th {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    font-weight: 600;
    padding: 1rem;
    text-align: center;
    border: none;
    font-size: 0.95rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.table thead th:nth-child(1) { width: 40%; } /* Lærer */
.table thead th:nth-child(2) { width: 40%; } /* Kursus */
.table thead th:nth-child(3) { width: 20%; } /* Handling */

.table tbody td {
    padding: 1rem;
    vertical-align: middle;
    border-top: 1px solid #e9ecef;
    text-align: center;
}

.table tbody td:first-child,
.table tbody td:nth-child(2) {
    text-align: left;
}

.table tbody tr:hover {
    background-color: #f8f9fa;
}

/* Content Alignment */
.teacher-name {
    font-weight: 600;
    color: #2c3e50;
    line-height: 1.4;
    display: block;
    vertical-align: middle;
    height: 40px;
    line-height: 40px;
    margin-left: 70px;
}

.course-badge {
    display: inline-block;
    padding: 0.5rem 1rem;
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: white;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.9rem;
    box-shadow: 0 2px 8px rgba(0, 123, 255, 0.3);
    text-align: left;
    vertical-align: middle;
    height: 40px;
    line-height: 28px;
    margin-left: 70px;
}

/* Action Buttons */
.btn-group-modern {
    display: flex;
    gap: 0.5rem;
    justify-content: center;
}

.btn-modern {
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s ease;
    border: none;
    font-size: 0.9rem;
}

.btn-delete {
    background: linear-gradient(135deg, #dc3545, #c82333);
    color: white;
    box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
}

.btn-delete:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(220, 53, 69, 0.4);
    color: white;
}

/* Form Controls */
.form-control, .form-select {
    border-radius: 10px;
    border: 2px solid #e9ecef;
    padding: 0.75rem 1rem;
    transition: all 0.3s ease;
}

.form-control:focus, .form-select:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.form-label {
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 0.5rem;
}

/* Submit Button */
.btn-submit {
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
    border: none;
    padding: 0.75rem 2rem;
    border-radius: 25px;
    font-weight: 600;
    font-size: 1rem;
    box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
    transition: all 0.3s ease;
}

.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
    color: white;
}

/* Alert Styling */
.alert-modern {
    border-radius: 15px;
    border: none;
    padding: 1rem 1.5rem;
    margin-bottom: 2rem;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.alert-success {
    background: linear-gradient(135deg, #d4edda, #c3e6cb);
    color: #155724;
}

.alert-warning {
    background: linear-gradient(135deg, #fff3cd, #ffeaa7);
    color: #856404;
}

.alert-danger {
    background: linear-gradient(135deg, #f8d7da, #f5c6cb);
    color: #721c24;
}

/* Responsive Design */
@media (max-width: 768px) {
    .modern-container {
        margin: 1rem;
        padding: 1rem;
    }
    
    .modern-header h1 {
        font-size: 2rem;
    }
    
    .form-section, .table-section {
        padding: 1rem;
    }
    
    .table thead th {
        padding: 0.75rem 0.5rem;
        font-size: 0.8rem;
    }
    
    .table tbody td {
        padding: 0.75rem 0.5rem;
        font-size: 0.85rem;
    }
}

@media (max-width: 480px) {
    .modern-header {
        padding: 1rem;
    }
    
    .modern-header h1 {
        font-size: 1.5rem;
    }
    
    .form-title, .table-title {
        font-size: 1.4rem;
    }
    
    .table thead th {
        padding: 0.5rem 0.25rem;
        font-size: 0.7rem;
    }
    
    .table tbody td {
        padding: 0.5rem 0.25rem;
        font-size: 0.75rem;
    }
}
</style>

<div class="modern-container">
    <div class="modern-header">
        <h1><i class="fas fa-link"></i> Lærer-Kursus Tilknytning</h1>
    </div>

    <!-- Alert Messages -->
    <?php if ($message): ?>
        <div class="alert alert-modern alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
            <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : ($messageType === 'warning' ? 'exclamation-triangle' : 'times-circle'); ?> me-2"></i>
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Add Link Form -->
    <div class="form-section">
        <h2 class="form-title">
            <i class="fas fa-plus-circle"></i> Tilføj Tilknytning
        </h2>
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="teacher_id" class="form-label">Lærer</label>
                    <select name="teacher_id" id="teacher_id" class="form-select" required>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?php echo $teacher['id']; ?>"><?php echo htmlspecialchars($teacher['first_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="course_id" class="form-label">Kursus</label>
                    <select name="course_id" id="course_id" class="form-select" required>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="text-center mt-4">
                <button type="submit" name="add_link" class="btn-submit">
                    <i class="fas fa-link me-2"></i> Tilføj Tilknytning
                </button>
            </div>
        </form>
    </div>

    <!-- Current Links Table -->
    <div class="table-section">
        <h2 class="table-title">
            <i class="fas fa-list"></i> Nuværende Tilknytninger
        </h2>
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Lærer</th>
                        <th>Kursus</th>
                        <th>Handling</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($alllinksfororganisation as $link): ?>
                        <tr>
                            <td>
                                <div class="teacher-name">
                                    <?php echo htmlspecialchars(getTeacherNameById($link['teacher_id'], $teachers)); ?>
                                </div>
                            </td>
                            <td>
                                <div class="course-badge">
                                    <?php echo htmlspecialchars(getCourseNameById($link['course_id'], $courses)); ?>
                                </div>
                            </td>
                            <td>
                                <div class="btn-group-modern">
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="link_id" value="<?php echo $link['id']; ?>">
                                        <button type="submit" name="remove_link" class="btn-modern btn-delete" onclick="return confirm('Er du sikker på at du vil fjerne denne tilknytning?')">
                                            <i class="fas fa-trash"></i> Fjern
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
