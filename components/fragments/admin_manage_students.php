<?php 
require_once('config.php');

if(!is_superadmin()){
    echo "<script> alert('Du har ikke adgang til denne side.'); </script>";
    exit;
}

// Display feedback message if available (after redirect)
$feedback_message = '';
$feedback_type = '';
if (isset($_SESSION['feedback_message'])) {
    $feedback_message = $_SESSION['feedback_message'];
    $feedback_type = $_SESSION['feedback_type'];
    unset($_SESSION['feedback_message']);
    unset($_SESSION['feedback_type']);
}

// Fetch all students
$students = $db->get('students');

// Fetch all organizations
$organisations = $db->get('organisations');

// Fetch all courses
$courses = $db->get('courses');

// Sort students by first name
usort($students, function($a, $b) {
    return strcmp($a['first_name'], $b['first_name']);
});

// Create a new student
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create'])) {
    $data = [
        'first_name' => $_POST['first_name'],
        'last_name' => $_POST['last_name'],
        'dob' => $_POST['dob'],
        'address' => $_POST['address'],
        'phone_number' => $_POST['phone_number'],
        'email' => $_POST['email'],
        'organisation' => $_POST['organisation'],
        'course' => $_POST['course'],
        'password' => hash('sha512', $_POST['password']),
        'status' => $_POST['status'],
        'gender' => $_POST['gender'],
        'parent_name' => $_POST['parent_name'],
        'parent_number' => $_POST['parent_number'],
        'parent_email' => $_POST['parent_email']
    ];
    $db->insert('students', $data);
    
    // Redirect to prevent duplicate submission on page refresh
    $_SESSION['feedback_message'] = 'Studerende oprettet med succes!';
    $_SESSION['feedback_type'] = 'success';
    header('Location: ' . $_SERVER['PHP_SELF'] . '?page=admin_students');
    exit;
}

// Update an existing student
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    $id = $_POST['id'];
    
    // Get current student data to check if course changed
    $current_student = $db->where('id', $id)->getOne('students');
    $old_course_id = $current_student['course'] ?? 0;
    $new_course_id = $_POST['course'];
    
    $data = [
        'first_name' => $_POST['first_name'],
        'last_name' => $_POST['last_name'],
        'dob' => $_POST['dob'],
        'address' => $_POST['address'],
        'phone_number' => $_POST['phone_number'],
        'email' => $_POST['email'],
        'organisation' => $_POST['organisation'],
        'course' => $_POST['course'],
        'status' => $_POST['status'],
        'gender' => $_POST['gender'],
        'parent_name' => $_POST['parent_name'],
        'parent_number' => $_POST['parent_number'],
        'parent_email' => $_POST['parent_email']
    ];
    if (!empty($_POST['password'])) {
        $data['password'] = hash('sha512', $_POST['password']);
    }
    
    // Update student
    $db->where('id', $id)->update('students', $data);
    
    // If course changed, reset points for the new course
    if ($old_course_id != $new_course_id && $new_course_id > 0) {
        reset_student_points_for_new_course($id, $new_course_id);
        $_SESSION['feedback_message'] = 'Studerende opdateret med succes! Points nulstillet for nyt hold.';
    } else {
        $_SESSION['feedback_message'] = 'Studerende opdateret med succes!';
    }
    $_SESSION['feedback_type'] = 'success';
    header('Location: ' . $_SERVER['PHP_SELF'] . '?page=admin_students');
    exit;
}

// Delete a student
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete'])) {
    $id = $_POST['id'];
    $db->where('id', $id)->delete('students');
    
    // Redirect to prevent duplicate submission on page refresh
    $_SESSION['feedback_message'] = 'Studerende slettet med succes!';
    $_SESSION['feedback_type'] = 'success';
    header('Location: ' . $_SERVER['PHP_SELF'] . '?page=admin_students');
    exit;
}
?>

<style>
/* Include theme colors */
@import url('../assets/css/theme-colors.css');

/* Modern Glassmorphism Design - Admin Theme */
body {
    background: var(--teacher-bg-main);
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
    background: var(--teacher-gradient-main);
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
    border-bottom: 3px solid var(--teacher-primary);
}

.form-title[data-bs-toggle="collapse"] {
    transition: all 0.3s ease;
    user-select: none;
    background: var(--teacher-gradient-main);
    color: white;
    border-radius: 15px;
    padding: 1.5rem 2rem;
    margin: -2rem -2rem 2rem -2rem;
    border: none;
    position: relative;
    cursor: pointer;
    box-shadow: var(--teacher-shadow-card);
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}

.form-title[data-bs-toggle="collapse"]:hover {
    color: white;
    background: var(--teacher-gradient-dark);
    transform: translateY(-3px);
    box-shadow: var(--teacher-shadow-hover);
}

.form-title[data-bs-toggle="collapse"]:active {
    transform: translateY(-1px);
    box-shadow: var(--teacher-shadow-card);
}

#chevronIcon {
    transition: all 0.3s ease;
    font-size: 1.4rem;
    margin-top: 0.2rem;
    color: white;
    text-shadow: 0 2px 4px rgba(0,0,0,0.3);
}

.form-title[data-bs-toggle="collapse"]:hover #chevronIcon {
    color: white;
    transform: scale(1.2) rotate(180deg);
    text-shadow: 0 3px 6px rgba(0,0,0,0.4);
}

.form-subtitle {
    color: #667eea;
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 1rem;
    margin-top: 1rem;
    padding-bottom: 0.3rem;
    border-bottom: 2px solid #e9ecef;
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

.table thead th:nth-child(1) { width: 5%; }  /* ID */
.table thead th:nth-child(2) { width: 12%; } /* Fornavn */
.table thead th:nth-child(3) { width: 12%; } /* Efternavn */
.table thead th:nth-child(4) { width: 18%; } /* Email */
.table thead th:nth-child(5) { width: 12%; } /* Organisation */
.table thead th:nth-child(6) { width: 15%; } /* Kursus */
.table thead th:nth-child(7) { width: 8%; }  /* Status */
.table thead th:nth-child(8) { width: 18%; } /* Handling */

.table tbody td {
    padding: 1rem;
    vertical-align: middle;
    border-top: 1px solid #e9ecef;
    text-align: center;
}

.table tbody td:first-child {
    text-align: left;
}

.table tbody tr:hover {
    background-color: #f8f9fa;
}

.status-badge {
    display: inline-block;
    padding: 0.4rem 0.8rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-active {
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
}

.status-inactive {
    background: linear-gradient(135deg, #dc3545, #fd7e14);
    color: white;
}

.btn-group-modern {
    display: flex;
    gap: 0.4rem;
    justify-content: center;
    flex-wrap: wrap;
}

.btn-modern {
    padding: 0.4rem 0.8rem;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.8rem;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.2rem;
    white-space: nowrap;
    min-width: 80px;
    justify-content: center;
}

.btn-edit {
    background: linear-gradient(135deg, #ffc107, #ff8c00);
    color: white;
}

.btn-edit:hover {
    background: linear-gradient(135deg, #e0a800, #e67e00);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(255, 193, 7, 0.4);
}

.btn-delete {
    background: linear-gradient(135deg, #dc3545, #c82333);
    color: white;
}

.btn-delete:hover {
    background: linear-gradient(135deg, #c82333, #a71e2a);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
}

.form-control {
    border: 2px solid #e9ecef;
    border-radius: 10px;
    padding: 0.75rem 1rem;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    background: rgba(255, 255, 255, 0.9);
}

.form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
    background: white;
}

.form-label {
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 0.5rem;
    font-size: 0.95rem;
}

.btn-submit {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    border: none;
    padding: 0.75rem 2rem;
    border-radius: 10px;
    font-weight: 600;
    font-size: 1rem;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.btn-submit:hover {
    background: linear-gradient(135deg, #5a6fd8, #6a4190);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
    color: white;
}

.alert-modern {
    border: none;
    border-radius: 10px;
    padding: 1rem 1.5rem;
    font-weight: 600;
    margin-bottom: 1.5rem;
}

.alert-success {
    background: linear-gradient(135deg, #d4edda, #c3e6cb);
    color: #155724;
    border-left: 4px solid #28a745;
}

.alert-warning {
    background: linear-gradient(135deg, #fff3cd, #ffeaa7);
    color: #856404;
    border-left: 4px solid #ffc107;
}

.alert-danger {
    background: linear-gradient(135deg, #f8d7da, #f5c6cb);
    color: #721c24;
    border-left: 4px solid #dc3545;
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
    
    /* Convert table to cards on tablet/mobile */
    .table-container {
        overflow-x: visible;
    }
    
    .table thead {
        display: none;
    }
    
    .table, .table tbody {
        display: block;
    }
    
    .table tbody tr {
        display: block;
        margin-bottom: 1rem;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        overflow: hidden;
        background: white;
    }
    
    .table tbody td {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem 1rem;
        border: none;
        border-bottom: 1px solid #f0f0f0;
        text-align: left !important;
    }
    
    .table tbody td:last-child {
        border-bottom: none;
        flex-direction: column;
        align-items: stretch;
    }
    
    .table tbody td:before {
        content: attr(data-label);
        font-weight: 600;
        color: #667eea;
        margin-right: 1rem;
        flex-shrink: 0;
    }
    
    .table tbody td:first-child {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        font-weight: 600;
        font-size: 1.05rem;
    }
    
    .table tbody td:first-child:before {
        color: rgba(255, 255, 255, 0.9);
    }
    
    .btn-group-modern {
        flex-direction: column;
        gap: 0.5rem;
        width: 100%;
    }
    
    .btn-modern {
        padding: 0.6rem 0.9rem;
        font-size: 0.9rem;
        width: 100%;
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

<div class="modern-container admin-theme">
    <div class="modern-header">
        <h1><i class="fas fa-user-graduate"></i> Administrer Studerende</h1>
    </div>

    <!-- Feedback Alert -->
    <div id="feedback" class="alert-modern d-none" role="alert"></div>
    
    <?php if (!empty($feedback_message)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            showFeedback('<?php echo addslashes($feedback_message); ?>', '<?php echo $feedback_type; ?>');
        });
    </script>
    <?php endif; ?>

    <!-- Create Student Form -->
    <div class="form-section">
        <h2 class="form-title" data-bs-toggle="collapse" data-bs-target="#createStudentForm" aria-expanded="false" aria-controls="createStudentForm" style="cursor: pointer;">
            <i class="fas fa-plus-circle"></i> Opret Studerende
            <small class="text-muted ms-2">(Klik for at åbne)</small>
            <i class="fas fa-chevron-down float-end" id="chevronIcon"></i>
        </h2>
        <div class="collapse" id="createStudentForm">
            <form method="POST" class="mb-5">
                <input type="hidden" name="create" value="1">
                <div class="row">
                    <div class="col-md-6">
                        <h5 class="form-subtitle">Grundlæggende Information</h5>
                        <div class="mb-3">
                            <label class="form-label">Fornavn</label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Efternavn</label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Fødselsdato</label>
                            <input type="date" name="dob" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Køn</label>
                            <select name="gender" class="form-control" required>
                                <option value="">Vælg Køn</option>
                                <option value="0">Mand</option>
                                <option value="1">Kvinde</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h5 class="form-subtitle">Kontakt Information</h5>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Telefonnummer</label>
                            <input type="text" name="phone_number" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Adresse</label>
                            <input type="text" name="address" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Adgangskode</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <h5 class="form-subtitle">Forældre Information</h5>
                        <div class="mb-3">
                            <label class="form-label">Forældre Navn</label>
                            <input type="text" name="parent_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Forældre Telefon</label>
                            <input type="text" name="parent_number" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Forældre Email</label>
                            <input type="email" name="parent_email" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h5 class="form-subtitle">Administrative Indstillinger</h5>
                        <div class="mb-3">
                            <label class="form-label">Organisation</label>
                            <select name="organisation" class="form-control" required>
                                <option value="">Vælg Organisation</option>
                                <?php foreach ($organisations as $organisation): ?>
                                    <option value="<?php echo $organisation['id']; ?>"><?php echo htmlspecialchars($organisation['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kursus</label>
                            <select name="course" class="form-control" required>
                                <option value="">Vælg Kursus</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-control" required>
                                <option value="0">Aktiv</option>
                                <option value="1">Deaktiv</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="text-center mt-4">
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-plus"></i> Opret Studerende
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Students List -->
    <div class="table-section">
        <h2 class="table-title"><i class="fas fa-list"></i> Studerende Liste</h2>
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Fornavn</th>
                        <th>Efternavn</th>
                        <th>Email</th>
                        <th>Organisation</th>
                        <th>Kursus</th>
                        <th>Status</th>
                        <th>Handlinger</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): 
                        // Get organization and course names
                        $org_name = '';
                        $course_name = '';
                        foreach ($organisations as $org) {
                            if ($org['id'] == $student['organisation']) {
                                $org_name = $org['name'];
                                break;
                            }
                        }
                        foreach ($courses as $course) {
                            if ($course['id'] == $student['course']) {
                                $course_name = $course['name'];
                                break;
                            }
                        }
                    ?>
                        <tr>
                            <td data-label="ID"><strong><?php echo htmlspecialchars($student['id']); ?></strong></td>
                            <td data-label="Fornavn"><?php echo htmlspecialchars($student['first_name']); ?></td>
                            <td data-label="Efternavn"><?php echo htmlspecialchars($student['last_name']); ?></td>
                            <td data-label="Email"><?php echo htmlspecialchars($student['email']); ?></td>
                            <td data-label="Organisation"><?php echo htmlspecialchars($org_name); ?></td>
                            <td data-label="Kursus"><?php echo htmlspecialchars($course_name); ?></td>
                            <td data-label="Status">
                                <span class="status-badge <?php echo $student['status'] == 0 ? 'status-active' : 'status-inactive'; ?>">
                                    <?php echo $student['status'] == 0 ? 'Aktiv' : 'Deaktiv'; ?>
                                </span>
                            </td>
                            <td data-label="Handlinger">
                                <div class="btn-group-modern">
                                    <a href="index.php?page=admin_edit_student&student_id=<?php echo $student['id']; ?>" class="btn-modern btn-edit">
                                        <i class="fas fa-edit"></i> Rediger
                                    </a>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="delete" value="1">
                                        <input type="hidden" name="id" value="<?php echo $student['id']; ?>">
                                        <button type="submit" class="btn-modern btn-delete" onclick="return confirm('Er du sikker på, at du vil slette denne studerende?')">
                                            <i class="fas fa-trash"></i> Slet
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

<script>
// Chevron rotation animation
document.addEventListener('DOMContentLoaded', function() {
    const collapseElement = document.getElementById('createStudentForm');
    const chevronIcon = document.getElementById('chevronIcon');
    
    collapseElement.addEventListener('show.bs.collapse', function () {
        chevronIcon.style.transform = 'rotate(180deg)';
    });
    
    collapseElement.addEventListener('hide.bs.collapse', function () {
        chevronIcon.style.transform = 'rotate(0deg)';
    });
});
</script>
