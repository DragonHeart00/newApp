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

// Create a new organisation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create'])) {
    $data = [
        'name' => $_POST['name'],
        'status' => $_POST['status'],
        'url' => $_POST['url'],
        'created_at' => date('Y-m-d H:i:s')
    ];
    $db->insert('organisations', $data);
    
    // Redirect to prevent duplicate submission on page refresh
    $_SESSION['feedback_message'] = 'Organisation oprettet med succes!';
    $_SESSION['feedback_type'] = 'success';
    header('Location: ' . $_SERVER['PHP_SELF'] . '?page=admin_organisations');
    exit;
}

// Update an existing organisation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    $id = $_POST['id'];
    $data = [
        'name' => $_POST['name'],
        'status' => $_POST['status'],
        'url' => $_POST['url']
    ];
    $db->where('id', $id)->update('organisations', $data);
    
    // Redirect to prevent duplicate submission on page refresh
    $_SESSION['feedback_message'] = 'Organisation opdateret med succes!';
    $_SESSION['feedback_type'] = 'success';
    header('Location: ' . $_SERVER['PHP_SELF'] . '?page=admin_organisations');
    exit;
}

// Delete an organisation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete'])) {
    $id = $_POST['id'];
    $db->where('id', $id)->delete('organisations');
    
    // Redirect to prevent duplicate submission on page refresh
    $_SESSION['feedback_message'] = 'Organisation slettet med succes!';
    $_SESSION['feedback_type'] = 'success';
    header('Location: ' . $_SERVER['PHP_SELF'] . '?page=admin_organisations');
    exit;
}

// Fetch all organisations
$organisations = $db->get('organisations');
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

/* Fix modal z-index issues and interactivity - COMPREHENSIVE FIX */
.modal {
    z-index: 1055 !important;
    background: transparent !important;
}

.modal-backdrop {
    z-index: 1050 !important;
    opacity: 1 !important;
    pointer-events: none !important;
    background-color: white !important;
    background-color: rgba(0, 0, 0, 0.5) !important;
}

/* Ensure modal content is interactive and NOT grayed out */
.modal-dialog {
    pointer-events: auto !important;
    z-index: 1056 !important;
    opacity: 1 !important;
    filter: none !important;
    backdrop-filter: none !important;
}

.modal-content {
    pointer-events: auto !important;
    position: relative;
    z-index: 1057 !important;
    opacity: 1 !important;
    background: white !important;
    filter: none !important;
    backdrop-filter: none !important;
}

.modal-header,
.modal-body,
.modal-footer {
    pointer-events: auto !important;
    opacity: 1 !important;
    filter: none !important;
    backdrop-filter: none !important;
    background: transparent !important;
}

.modal-body input,
.modal-body select,
.modal-body textarea,
.modal-body button,
.modal-body form,
.modal-body label {
    pointer-events: auto !important;
    opacity: 1 !important;
    cursor: auto !important;
    filter: none !important;
}

/* Ensure form elements are not disabled and NOT grayed */
.modal-body .form-control,
.modal-body .form-select,
.modal-body input[type="text"],
.modal-body input[type="email"],
.modal-body select,
.modal-body textarea {
    pointer-events: auto !important;
    opacity: 1 !important;
    cursor: text !important;
    background-color: white !important;
    border: 1px solid #ced4da !important;
    filter: none !important;
    color: #212529 !important;
}

.modal-body select {
    cursor: pointer !important;
}

.modal-body button {
    cursor: pointer !important;
}

/* Ensure modal is visible and interactive when shown */
.modal.show {
    display: block !important;
    opacity: 1 !important;
    background: transparent !important;
}

.modal.show .modal-dialog {
    pointer-events: auto !important;
    opacity: 1 !important;
    filter: none !important;
}

.modal.show .modal-content {
    pointer-events: auto !important;
    opacity: 1 !important;
    filter: none !important;
}

/* Prevent any overlay from blocking modal */
.modal.show::before,
.modal.show::after,
.modal::before,
.modal::after {
    display: none !important;
}

/* Ensure backdrop doesn't block modal content */
.modal-backdrop.show {
    z-index: 1050 !important;
    opacity: 1 !important;
    pointer-events: none !important;
    background-color: white !important;
    background-color: rgba(0, 0, 0, 0.5) !important;
}

.modal.show {
    z-index: 1055 !important;
}

/* Override any global backdrop styles */
.backdrop {
    z-index: auto !important;
    pointer-events: none !important;
}

/* Fix for any container that might block */
.modern-container {
    z-index: auto !important;
}

/* Remove any filters that might gray out the modal */
body.modal-open .modern-container,
body.modal-open .table-section,
body.modal-open .form-section {
    filter: none !important;
}

/* Ensure body modal-open doesn't interfere */
body.modal-open {
    overflow: hidden;
}

body.modal-open .modal {
    overflow-x: hidden;
    overflow-y: auto;
    pointer-events: auto !important;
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
    border-bottom: 3px solid #667eea;
}

.form-title[data-bs-toggle="collapse"] {
    transition: all 0.3s ease;
    user-select: none;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 15px;
    padding: 1.5rem 2rem;
    margin: -2rem -2rem 2rem -2rem;
    border: none;
    position: relative;
    cursor: pointer;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}

.form-title[data-bs-toggle="collapse"]:hover {
    color: white;
    background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
}

.form-title[data-bs-toggle="collapse"]:active {
    transform: translateY(-1px);
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.5);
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

.table thead th:nth-child(1) { width: 8%; }  /* ID */
.table thead th:nth-child(2) { width: 25%; } /* Navn */
.table thead th:nth-child(3) { width: 12%; } /* Status */
.table thead th:nth-child(4) { width: 30%; } /* URL */
.table thead th:nth-child(5) { width: 15%; } /* Oprettet */
.table thead th:nth-child(6) { width: 10%; } /* Handling */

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
    
    /* Convert table to cards */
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
        <h1><i class="fas fa-building"></i> Administrer Organisationer</h1>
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

    <!-- Create Organisation Form -->
    <div class="form-section">
        <h2 class="form-title" data-bs-toggle="collapse" data-bs-target="#createOrganisationForm" aria-expanded="false" aria-controls="createOrganisationForm" style="cursor: pointer;">
            <i class="fas fa-plus-circle"></i> Opret Organisation
            <small class="text-muted ms-2">(Klik for at åbne)</small>
            <i class="fas fa-chevron-down float-end" id="chevronIcon"></i>
        </h2>
        <div class="collapse" id="createOrganisationForm">
            <form method="POST" class="mb-5">
                <input type="hidden" name="create" value="1">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Navn</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-control" required>
                                <option value="0">Aktiv</option>
                                <option value="1">Deaktiv</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-12">
                        <div class="mb-3">
                            <label class="form-label">URL</label>
                            <input type="text" name="url" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="text-center mt-4">
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-plus"></i> Opret Organisation
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Organisations List -->
    <div class="table-section">
        <h2 class="table-title"><i class="fas fa-list"></i> Organisationer Liste</h2>
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Navn</th>
                        <th>Status</th>
                        <th>URL</th>
                        <th>Oprettet</th>
                        <th>Handlinger</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($organisations as $organisation): ?>
                        <tr>
                            <td data-label="ID"><strong><?php echo htmlspecialchars($organisation['id']); ?></strong></td>
                            <td data-label="Navn"><?php echo htmlspecialchars($organisation['name']); ?></td>
                            <td data-label="Status">
                                <span class="status-badge <?php echo $organisation['status'] == 0 ? 'status-active' : 'status-inactive'; ?>">
                                    <?php echo $organisation['status'] == 0 ? 'Aktiv' : 'Deaktiv'; ?>
                                </span>
                            </td>
                            <td data-label="URL"><?php echo htmlspecialchars($organisation['url']); ?></td>
                            <td data-label="Oprettet"><?php echo date('d/m/Y H:i', strtotime($organisation['created_at'])); ?></td>
                            <td data-label="Handlinger">
                                <div class="btn-group-modern">
                                    <button class="btn-modern btn-edit" data-bs-toggle="modal" data-bs-target="#updateOrganisationModal<?php echo $organisation['id']; ?>">
                                        <i class="fas fa-edit"></i> Rediger
                                    </button>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="delete" value="1">
                                        <input type="hidden" name="id" value="<?php echo $organisation['id']; ?>">
                                        <button type="submit" class="btn-modern btn-delete" onclick="return confirm('Er du sikker på, at du vil slette denne organisation?')">
                                            <i class="fas fa-trash"></i> Slet
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        <!-- Update Organisation Modal -->
                        <div class="modal fade" id="updateOrganisationModal<?php echo $organisation['id']; ?>" tabindex="-1" aria-labelledby="updateOrganisationModalLabel<?php echo $organisation['id']; ?>" aria-hidden="true">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content" style="border-radius: 15px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
                                    <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 15px 15px 0 0;">
                                        <h5 class="modal-title" id="updateOrganisationModalLabel<?php echo $organisation['id']; ?>">
                                            <i class="fas fa-building"></i> Opdater Organisation
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body" style="padding: 2rem;">
                                        <form method="POST">
                                            <input type="hidden" name="update" value="1">
                                            <input type="hidden" name="id" value="<?php echo $organisation['id']; ?>">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label class="form-label">Navn</label>
                                                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($organisation['name']); ?>" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label class="form-label">Status</label>
                                                        <select name="status" class="form-control" required>
                                                            <option value="0" <?php echo $organisation['status'] == 0 ? 'selected' : ''; ?>>Aktiv</option>
                                                            <option value="1" <?php echo $organisation['status'] == 1 ? 'selected' : ''; ?>>Deaktiv</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-12">
                                                    <div class="mb-3">
                                                        <label class="form-label">URL</label>
                                                        <input type="text" name="url" class="form-control" value="<?php echo htmlspecialchars($organisation['url']); ?>" required>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="text-center mt-4">
                                                <button type="submit" class="btn-submit">
                                                    <i class="fas fa-save"></i> Opdater Organisation
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Chevron rotation animation
document.addEventListener('DOMContentLoaded', function() {
    const collapseElement = document.getElementById('createOrganisationForm');
    const chevronIcon = document.getElementById('chevronIcon');
    
        collapseElement.addEventListener('show.bs.collapse', function () {
            chevronIcon.style.transform = 'rotate(180deg)';
        });
        
        collapseElement.addEventListener('hide.bs.collapse', function () {
            chevronIcon.style.transform = 'rotate(0deg)';
    });

    
    // Fix modal interactivity issues - COMPREHENSIVE FIX
    const modals = document.querySelectorAll('.modal');
    modals.forEach(function(modal) {
        // Ensure modal is interactive when shown
        modal.addEventListener('shown.bs.modal', function() {
            console.log('Modal shown, enabling all elements');
            
            const modalContent = this.querySelector('.modal-content');
            const modalBody = this.querySelector('.modal-body');
            const modalBackdrop = document.querySelector('.modal-backdrop');
            
            // Force modal content to be interactive and NOT grayed out
            if (modalContent) {
                modalContent.style.pointerEvents = 'auto';
                modalContent.style.opacity = '1';
                modalContent.style.zIndex = '1057';
                modalContent.style.filter = 'none';
                modalContent.style.backdropFilter = 'none';
                modalContent.style.backgroundColor = 'white';
            }
            
            if (modalBody) {
                modalBody.style.pointerEvents = 'auto';
                modalBody.style.opacity = '1';
                modalBody.style.filter = 'none';
                modalBody.style.backdropFilter = 'none';
                
                // Enable ALL form elements and make them interactive
                const formElements = modalBody.querySelectorAll('input, select, textarea, button, label, .form-control, .form-select');
                formElements.forEach(function(element) {
                    element.style.pointerEvents = 'auto';
                    element.style.opacity = '1';
                    element.style.cursor = 'auto';
                    element.disabled = false;
                    element.readOnly = false;
                    
                    // Force enable for inputs and selects - remove gray effect
                    if (element.tagName === 'INPUT' || element.tagName === 'TEXTAREA') {
                        element.style.cursor = 'text';
                        element.style.backgroundColor = 'white';
                        element.style.color = '#212529';
                        element.style.filter = 'none';
                    }
                    if (element.tagName === 'SELECT') {
                        element.style.cursor = 'pointer';
                        element.style.backgroundColor = 'white';
                        element.style.color = '#212529';
                        element.style.filter = 'none';
                    }
                    if (element.tagName === 'BUTTON') {
                        element.style.cursor = 'pointer';
                        element.style.filter = 'none';
                    }
                    if (element.tagName === 'LABEL') {
                        element.style.color = '#212529';
                        element.style.filter = 'none';
                    }
                });
            }
            
            // Make sure backdrop doesn't block interactions
            if (modalBackdrop) {
                modalBackdrop.style.pointerEvents = 'none';
                modalBackdrop.style.zIndex = '1050';
            }
            
            // Remove any overlays that might block interaction
            const overlays = this.querySelectorAll('.modal-overlay, .modal-blocker');
            overlays.forEach(function(overlay) {
                overlay.remove();
            });
            
            // Force the modal to be on top and NOT grayed
            this.style.zIndex = '1055';
            this.style.pointerEvents = 'auto';
            this.style.filter = 'none';
            this.style.backgroundColor = 'transparent';
            
            // Also force the dialog itself
            const modalDialog = this.querySelector('.modal-dialog');
            if (modalDialog) {
                modalDialog.style.filter = 'none';
                modalDialog.style.opacity = '1';
            }
            
            console.log('Modal elements enabled');
        });
        
        // Clean up when modal is hidden
        modal.addEventListener('hidden.bs.modal', function() {
            console.log('Modal hidden, cleaning up');
            // Remove any lingering backdrops
            const backdrops = document.querySelectorAll('.modal-backdrop');
            if (backdrops.length > 0) {
                backdrops.forEach(function(backdrop) {
                    backdrop.remove();
                });
            }
            
            // Clean up body classes
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
        });
    });
});
</script>
