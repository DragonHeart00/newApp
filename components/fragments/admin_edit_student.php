<?php 
require_once('config.php');

if(!is_superadmin()){
    echo "<script> alert('Du har ikke adgang til denne side.'); </script>";
    exit;
}

// Get student ID from URL
if (!isset($_GET['student_id'])) {
    header('Location: index.php?page=admin_students');
    exit;
}

$student_id = $_GET['student_id'];

// Fetch student data
$student = $db->where('id', $student_id)->getOne('students');

if (!$student) {
    echo "<script> alert('Studerende ikke fundet.'); window.location.href='index.php?page=admin_students'; </script>";
    exit;
}

// Fetch all organizations
$organisations = $db->get('organisations');

// Fetch all courses
$courses = $db->get('courses');

// Update student
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    // Get current student data to check if course changed
    $old_course_id = $student['course'] ?? 0;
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
    $db->where('id', $student_id)->update('students', $data);
    
    // If course changed, reset points for the new course
    if ($old_course_id != $new_course_id && $new_course_id > 0) {
        reset_student_points_for_new_course($student_id, $new_course_id);
        echo "<script>
            alert('Studerende opdateret med succes! Points nulstillet for nyt hold.');
            window.location.href='index.php?page=admin_students';
        </script>";
    } else {
        echo "<script>
            alert('Studerende opdateret med succes!');
            window.location.href='index.php?page=admin_students';
        </script>";
    }
    exit;
}
?>

<style>
/* Include theme colors */
@import url('../assets/css/theme-colors.css');

/* Modern Glassmorphism Design - Admin Theme */
body {
    background: var(--admin-bg-main);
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
    max-width: 1000px;
    width: 95%;
}

.modern-header {
    background: var(--admin-gradient-main);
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
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.form-subtitle {
    color: var(--admin-primary);
    font-size: 1.2rem;
    font-weight: 600;
    margin-bottom: 1.5rem;
    margin-top: 1.5rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #e9ecef;
}

.form-label {
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 0.5rem;
}

.form-control {
    border: 2px solid #e9ecef;
    border-radius: 10px;
    padding: 0.75rem;
    transition: all 0.3s ease;
}

.form-control:focus {
    border-color: var(--admin-primary);
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.15);
}

.btn-group-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin-top: 2rem;
    flex-wrap: wrap;
}

.btn-modern {
    padding: 0.75rem 2rem;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    font-size: 1rem;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
}

.btn-submit {
    background: var(--admin-gradient-main);
    color: white;
    box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
}

.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0, 123, 255, 0.4);
}

.btn-cancel {
    background: linear-gradient(135deg, #6c757d, #5a6268);
    color: white;
    box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
}

.btn-cancel:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(108, 117, 125, 0.4);
    color: white;
    text-decoration: none;
}

.form-text {
    font-size: 0.875rem;
    color: #6c757d;
    margin-top: 0.25rem;
}

.mb-3 {
    margin-bottom: 1.5rem;
}

.row {
    margin-left: -0.75rem;
    margin-right: -0.75rem;
}

.col-md-6 {
    padding-left: 0.75rem;
    padding-right: 0.75rem;
}

@media (min-width: 768px) {
    .col-md-6 {
        width: 50%;
        float: left;
    }
}

.clearfix::after {
    content: "";
    display: table;
    clear: both;
}
</style>

<div class="modern-container">
    <div class="modern-header" style="background: linear-gradient(135deg, #007bff, #0056b3); color: white; padding: 2rem; border-radius: 15px; margin-bottom: 2rem; text-align: center; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);">
        <h1 style="margin: 0; font-size: 2.5rem; font-weight: 700; text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3); color: white;"><i class="fas fa-user-edit"></i> Rediger Studerende</h1>
    </div>

    <div class="form-section">
        <form method="POST">
            <input type="hidden" name="update" value="1">
            
            <div class="form-subtitle">
                <i class="fas fa-user"></i> Personlige Oplysninger
            </div>
            
            <div class="row clearfix">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Fornavn</label>
                        <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($student['first_name']); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Efternavn</label>
                        <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($student['last_name']); ?>" required>
                    </div>
                </div>
            </div>

            <div class="row clearfix">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Fødselsdato</label>
                        <input type="date" name="dob" class="form-control" value="<?php echo $student['dob']; ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Køn</label>
                        <select name="gender" class="form-control" required>
                            <option value="0" <?php echo $student['gender'] == 0 ? 'selected' : ''; ?>>Mand</option>
                            <option value="1" <?php echo $student['gender'] == 1 ? 'selected' : ''; ?>>Kvinde</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-subtitle">
                <i class="fas fa-envelope"></i> Kontaktoplysninger
            </div>

            <div class="row clearfix">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($student['email']); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Telefonnummer</label>
                        <input type="text" name="phone_number" class="form-control" value="<?php echo htmlspecialchars($student['phone_number']); ?>" required>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Adresse</label>
                <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($student['address']); ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Adgangskode</label>
                <input type="password" name="password" class="form-control" placeholder="Efterlad tomt for at beholde nuværende adgangskode">
                <small class="form-text">Efterlad tomt for at beholde nuværende adgangskode.</small>
            </div>

            <div class="form-subtitle">
                <i class="fas fa-users"></i> Forældre Oplysninger
            </div>

            <div class="row clearfix">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Forældre Navn</label>
                        <input type="text" name="parent_name" class="form-control" value="<?php echo htmlspecialchars($student['parent_name']); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Forældre Telefon</label>
                        <input type="text" name="parent_number" class="form-control" value="<?php echo htmlspecialchars($student['parent_number']); ?>" required>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Forældre Email</label>
                <input type="email" name="parent_email" class="form-control" value="<?php echo htmlspecialchars($student['parent_email']); ?>" required>
            </div>

            <div class="form-subtitle">
                <i class="fas fa-graduation-cap"></i> Kursus & Organisation
            </div>

            <div class="row clearfix">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Organisation</label>
                        <select name="organisation" class="form-control" required>
                            <?php foreach ($organisations as $org): ?>
                                <option value="<?php echo $org['id']; ?>" <?php echo $student['organisation'] == $org['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($org['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Kursus</label>
                        <select name="course" class="form-control" required>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>" <?php echo $student['course'] == $course['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($course['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-control" required>
                    <option value="0" <?php echo $student['status'] == 0 ? 'selected' : ''; ?>>Aktiv</option>
                    <option value="1" <?php echo $student['status'] == 1 ? 'selected' : ''; ?>>Deaktiv</option>
                </select>
            </div>

            <div class="btn-group-actions" style="display: flex; gap: 1rem; justify-content: center; margin-top: 2rem; flex-wrap: wrap;">
                <button type="submit" class="btn-modern btn-submit" style="padding: 0.75rem 2rem; border: none; border-radius: 10px; font-weight: 600; font-size: 1rem; background: linear-gradient(135deg, #007bff, #0056b3); color: white; box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3); cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-save"></i> Gem Ændringer
                </button>
                <a href="index.php?page=admin_students" class="btn-modern btn-cancel" style="padding: 0.75rem 2rem; border: none; border-radius: 10px; font-weight: 600; font-size: 1rem; background: linear-gradient(135deg, #6c757d, #5a6268); color: white; box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3); cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-times"></i> Annuller
                </a>
            </div>
        </form>
    </div>
</div>

