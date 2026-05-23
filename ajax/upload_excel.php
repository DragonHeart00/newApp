<?php
require_once('../config.php');

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['userid'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Session er udløbet. Venligst log ind igen.'
    ]);
    exit;
}

// Check if organisation is set
if (!isset($_SESSION['organisation'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Organisation ikke sat i session. Venligst log ind igen.'
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request method'
    ]);
    exit;
}

if (!isset($_FILES['excelFile'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'No file uploaded'
    ]);
    exit;
}

$file = $_FILES['excelFile'];
$fileName = $file['name'];
$fileType = $file['type'];
$fileTmpName = $file['tmp_name'];
$fileError = $file['error'];
$fileSize = $file['size'];

// Check for upload errors
if ($fileError !== UPLOAD_ERR_OK) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Upload failed with error code: ' . $fileError
    ]);
    exit;
}

// Validate file type
$allowedTypes = [
    'application/vnd.ms-excel',                                                    // .xls
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',          // .xlsx
    'application/octet-stream'                                                     // Some systems send this for .xlsx
];

if (!in_array($fileType, $allowedTypes)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid file type. Please upload an Excel file (.xls or .xlsx)'
    ]);
    exit;
}

// Check if file with same name already exists for this organisation
$db->where('filename', $fileName);
$db->where('organisation_id', $_SESSION['organisation']);
$existingFile = $db->getOne('excel_files', 'id, filename');

if ($existingFile) {
    // Check if user wants to overwrite
    if (!isset($_POST['overwrite']) || $_POST['overwrite'] !== 'yes') {
        echo json_encode([
            'status' => 'duplicate',
            'message' => 'En fil med navnet "' . $fileName . '" eksisterer allerede.',
            'filename' => $fileName,
            'existing_id' => $existingFile['id']
        ]);
        exit;
    }
    // User confirmed overwrite - delete old file
    $db->where('id', $existingFile['id']);
    $db->delete('excel_files');
}

// Read file content
$fileContent = file_get_contents($fileTmpName);

if ($fileContent === false) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to read file content'
    ]);
    exit;
}

// Validate data lengths before database insert
if (strlen($fileName) > 255) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Filnavn er for langt (max 255 karakterer)'
    ]);
    exit;
}

if (strlen($fileType) > 100) {
    echo json_encode([
        'status' => 'error',
        'message' => 'File type er for lang (max 100 karakterer)'
    ]);
    exit;
}

// Store in database with organisation_id
$data = [
    'organisation_id' => $_SESSION['organisation'],  // VIGTIGT: Organisation isolation
    'filename' => $fileName,
    'file_data' => $fileContent,
    'file_type' => $fileType,
    'uploaded_by' => $_SESSION['userid'],
    'description' => isset($_POST['description']) ? trim($_POST['description']) : null
];

$id = $db->insert('excel_files', $data);

if ($id) {
    echo json_encode([
        'status' => 'success',
        'message' => 'File uploaded successfully',
        'file_id' => $id
    ]);
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $db->getLastError()
    ]);
}
?>
