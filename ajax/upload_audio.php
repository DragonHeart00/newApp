<?php
require_once '../config.php';
header('Content-Type: application/json');

try {
    if (!isset($_FILES['audio']) || $_FILES['audio']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('No audio file uploaded or upload error occurred');
    }

    // Validate file
    $file = $_FILES['audio'];
    $allowedTypes = ['audio/webm', 'audio/mp4', 'audio/mpeg'];
    $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($fileInfo, $file['tmp_name']);
    finfo_close($fileInfo);

    if (!in_array($mimeType, $allowedTypes)) {
        throw new Exception('Invalid file type. Only audio files are allowed.');
    }

    // Create upload directory if it doesn't exist
    $uploadDir = '../uploads/audio/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Generate unique filename
    $timestamp = date('d-m-Y_H-i-s');
    $filename = "recording_{$timestamp}.webm";
    $targetPath = $uploadDir . $filename;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new Exception('Failed to save the audio file');
    }

    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Audio uploaded successfully',
        'filename' => $filename
    ]);

} catch (Exception $e) {
    // Return error response
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 