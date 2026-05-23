<?php
require_once('../config.php');
require_once('../includes/excel_parse_helpers.php');

header('Content-Type: application/json');

function sendJsonResponse($data) {
    echo json_encode($data);
    exit;
}

// Check if user is logged in
if (!isset($_SESSION['userid'])) {
    sendJsonResponse([
        'status' => 'error',
        'message' => 'Session er udløbet. Venligst log ind igen.'
    ]);
}

// Get file ID from request
$fileId = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (!$fileId) {
    sendJsonResponse([
        'status' => 'error',
        'message' => 'File ID is required'
    ]);
}

try {
    // Get file from database
    $db->where('id', $fileId);
    $file = $db->getOne('excel_files');
    
    if (!$file) {
        sendJsonResponse([
            'status' => 'error',
            'message' => 'File not found'
        ]);
    }
    
    // Create temporary file
    $tempFile = tempnam(sys_get_temp_dir(), 'excel_parse_');
    file_put_contents($tempFile, $file['file_data']);
    
    $data = excel_parse_helpers_parse_any_path($tempFile, $file['filename'], $file['file_type'] ?? '');
    
    // Clean up temp file
    unlink($tempFile);
    
    if (empty($data)) {
        sendJsonResponse([
            'status' => 'error',
            'message' => 'Kunne ikke parse filen. Kontroller at:\n\n1. Filen er i .xlsx eller .csv format\n2. Kolonne A (C1) = MP3 filnavn (f.eks. 81D2.mp3 eller 81D2.m4a)\n3. Kolonne B (C2) = Arabisk tekst/bogstav\n4. Første række med "Lydfil" og "Ord" springes automatisk over\n\nPrøv at uploade din originale .xlsx fil direkte!'
        ]);
    }
    
    sendJsonResponse([
        'status' => 'success',
        'message' => 'Excel fil parsed successfully',
        'data' => $data,
        'row_count' => count($data)
    ]);
    
} catch (Exception $e) {
    if (isset($tempFile) && file_exists($tempFile)) {
        unlink($tempFile);
    }
    
    sendJsonResponse([
        'status' => 'error',
        'message' => 'Parsing error: ' . $e->getMessage()
    ]);
}
