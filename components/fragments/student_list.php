<?php
require_once('config.php');

// Check admin access
if(!is_admin()){
    echo "Du har ikke adgang til denne side";    
    header('Location: index.php');
    exit;
}

$students = get_students($_SESSION['course']);
$current_course_id = $_SESSION['course'];

// Get total homework count for this course
$db->where('course_id', $current_course_id);
$total_homework_count = $db->getValue('homework', 'COUNT(*)');

// Get statistics for each student
foreach ($students as &$student) {
    $stats = get_student_stats($student['id'], $current_course_id);
    $student['stats'] = $stats;
    
    // Count how many unique homework assignments this student has submitted for this course
    $db->where('student_id', $student['id']);
    $db->where('course_id', $current_course_id);
    $student['submitted_homework_count'] = $db->getValue('homework_student_response', 'COUNT(DISTINCT homework_id)');
}
unset($student); // Break reference

// Sort students by first name
usort($students, function($a, $b) {
    return strcmp($a['first_name'], $b['first_name']);
});
?>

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
    text-align: center;
}


/* Students Table */
.students-section {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 2rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.students-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #f8f9fa;
}

.students-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #2c3e50;
    margin: 0;
}

/* Table Styling */
.table-container {
    overflow-x: auto;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
}

.table {
    margin-bottom: 0;
    background: white;
    border-radius: 15px;
    overflow: hidden;
}

.table thead th {
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: white;
    border: none;
    font-weight: 600;
    padding: 1rem;
    text-align: center;
}

.table tbody td {
    padding: 1rem;
    vertical-align: middle;
    border-top: 1px solid #e9ecef;
    text-align: center;
}

.table tbody tr:hover {
    background-color: #f8f9fa;
}

/* Student Avatar */
.student-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea, #764ba2);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 1rem;
    flex-shrink: 0;
}

.student-info {
    display: flex;
    align-items: center;
    gap: 12px;
}

.student-name {
    font-weight: 600;
    color: #2c3e50;
    line-height: 1.2;
}

/* Student Stats */
.student-stats {
    display: flex;
    flex-direction: column;
    gap: 6px;
    align-items: flex-start;
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.85rem;
}

.stat-icon {
    width: 24px;
    height: 24px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7rem;
}

.stat-icon.points {
    background: linear-gradient(135deg, #ffd700, #ffed4e);
    color: #856404;
}

.stat-icon.submissions {
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
}

.stat-label {
    color: #6c757d;
    font-weight: 500;
}

.stat-value {
    color: #2c3e50;
    font-weight: 700;
}

.stat-percentage {
    font-size: 0.75rem;
    color: #6c757d;
    margin-left: 4px;
}

/* Progress Bar */
.progress {
    height: 8px;
    background-color: #e9ecef;
    border-radius: 4px;
    overflow: hidden;
}

.progress-bar {
    background: linear-gradient(135deg, #28a745, #20c997);
    transition: width 0.3s ease;
}

/* Status Badges */
.status-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 600;
    display: inline-block;
}

.status-excellent {
    background: #d4edda;
    color: #155724;
}

.status-good {
    background: #cce5ff;
    color: #004085;
}

.status-average {
    background: #fff3cd;
    color: #856404;
}

.status-poor {
    background: #f8d7da;
    color: #721c24;
}

/* Action Buttons */
.action-button {
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: white;
    border: none;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
    font-size: 0.9rem;
}

.action-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0, 123, 255, 0.4);
    color: white;
    text-decoration: none;
}

.action-button i {
    margin-right: 0.5rem;
}

/* Responsive Design */
@media (max-width: 768px) {
    .modern-container {
        padding: 1rem 0;
    }
    
    .modern-header,
    .stats-section,
    .students-section {
        padding: 1.5rem;
        margin-bottom: 1rem;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .students-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .table-container {
        font-size: 0.9rem;
    }
    
    .table thead th,
    .table tbody td {
        padding: 0.75rem 0.5rem;
    }
    
    .student-stats {
        font-size: 0.8rem;
    }
    
    .stat-item {
        gap: 4px;
    }
    
    .stat-icon {
        width: 20px;
        height: 20px;
        font-size: 0.65rem;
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

<div class="modern-container">
    <div class="container">
        <!-- Modern Header -->
        <div class="modern-header fade-in">
            <h1 style="font-weight: 700; color: #2c3e50; font-size: 2.5rem; margin-bottom: 1rem;">
                <i class="fas fa-users me-3" style="color: #007bff;"></i>
                Elevliste
            </h1>
            <p style="color: #6c757d; font-size: 1.1rem; margin: 0;">
                <i class="fas fa-list me-2"></i>
                Oversigt over alle elever i holdet
            </p>
                    </div>

        <!-- Students Section -->
        <div class="students-section slide-in-left">
            <div class="students-header">
                <h2 class="students-title">
                    <i class="fas fa-list me-2"></i>Elever Oversigt
                </h2>
                <button type="button" class="btn btn-primary" onclick="addStudent()">
                    <i class="fas fa-plus me-2"></i>Tilføj Elev
                </button>
        </div>

            <div class="table-container">
                <table class="table">
                        <thead>
                            <tr>
                            <th>Elev</th>
                            <th>Statistik</th>
                                <th>Email</th>
                            <th>Telefon</th>
                            <th>Status</th>
                            <th>Handling</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($students as $student): 
                            $initials = strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1));
                            $status_text = $student['status'] == 0 ? 'Aktiv' : 'Inaktiv';
                            $status_class = $student['status'] == 0 ? 'status-excellent' : 'status-poor';
                            
                            // Calculate submission percentage
                            $stats = $student['stats'];
                            $submitted_count = $student['submitted_homework_count'] ?? 0;
                            $submission_percentage = $total_homework_count > 0 ? round(($submitted_count / $total_homework_count) * 100) : 0;
                        ?>
                            <tr>
                                <td>
                                    <div class="student-info">
                                        <div class="student-avatar">
                                            <?php echo $initials; ?>
                                        </div>
                                        <div class="student-name">
                                            <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="student-stats">
                                        <div class="stat-item">
                                            <div class="stat-icon points">
                                                <i class="fas fa-star"></i>
                                            </div>
                                            <span class="stat-value"><?php echo number_format($stats['total_points'] ?? 0); ?></span>
                                            <span class="stat-label">point</span>
                                        </div>
                                        <?php if ($total_homework_count > 0): ?>
                                        <div class="stat-item">
                                            <div class="stat-icon submissions">
                                                <i class="fas fa-check"></i>
                                            </div>
                                            <span class="stat-value"><?php echo $submitted_count; ?>/<?php echo $total_homework_count; ?></span>
                                            <span class="stat-label">afleveringer</span>
                                            <span class="stat-percentage">(<?php echo $submission_percentage; ?>%)</span>
                                        </div>
                                        <?php else: ?>
                                        <div class="stat-item">
                                            <span class="stat-label" style="color: #6c757d; font-style: italic;">Ingen lektier endnu</span>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($student['email']); ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($student['phone_number']); ?>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $status_class; ?>">
                                        <?php echo $status_text; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-outline-primary" 
                                                onclick="editStudent(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['first_name']); ?>', '<?php echo htmlspecialchars($student['last_name']); ?>', '<?php echo htmlspecialchars($student['email']); ?>', '<?php echo htmlspecialchars($student['phone_number']); ?>', <?php echo $student['status']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                                onclick="deleteStudent(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>       
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Student Modal -->
<div class="modal fade" id="studentModal" tabindex="-1" aria-labelledby="studentModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="studentModalLabel">Tilføj Elev</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="studentForm">
                    <input type="hidden" id="studentId" name="id">
                    <div class="mb-3">
                        <label for="firstName" class="form-label">Fornavn</label>
                        <input type="text" class="form-control" id="firstName" name="first_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="lastName" class="form-label">Efternavn</label>
                        <input type="text" class="form-control" id="lastName" name="last_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Telefon</label>
                        <input type="tel" class="form-control" id="phone" name="phone_number">
                    </div>
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="0">Aktiv</option>
                            <option value="1">Inaktiv</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuller</button>
                <button type="button" class="btn btn-primary" onclick="saveStudent()">Gem</button>
            </div>
        </div>
    </div>
</div>

<script>
// Add animation classes to elements when they come into view
document.addEventListener('DOMContentLoaded', function() {
    const elements = document.querySelectorAll('.table tbody tr');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animation = 'fadeIn 0.6s ease-in forwards';
            }
        });
    }, {
        threshold: 0.1
    });
    
    elements.forEach(element => {
        observer.observe(element);
    });
});

// Student management functions
function addStudent() {
    document.getElementById('studentModalLabel').textContent = 'Tilføj Elev';
    document.getElementById('studentForm').reset();
    document.getElementById('studentId').value = '';
    new bootstrap.Modal(document.getElementById('studentModal')).show();
}

function editStudent(id, firstName, lastName, email, phone, status) {
    document.getElementById('studentModalLabel').textContent = 'Rediger Elev';
    document.getElementById('studentId').value = id;
    document.getElementById('firstName').value = firstName;
    document.getElementById('lastName').value = lastName;
    document.getElementById('email').value = email;
    document.getElementById('phone').value = phone;
    document.getElementById('status').value = status;
    new bootstrap.Modal(document.getElementById('studentModal')).show();
}

function saveStudent() {
    const formData = new FormData(document.getElementById('studentForm'));
    const studentId = document.getElementById('studentId').value;
    
    fetch('ajax/manage_student.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Fejl: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Der opstod en fejl');
    });
}

function deleteStudent(id, name) {
    if (confirm('Er du sikker på at du vil slette ' + name + '?')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        fetch('ajax/manage_student.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Fejl: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Der opstod en fejl');
        });
    }
}
</script>