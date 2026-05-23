<?php
// Test full parsing
require_once('../config.php');

header('Content-Type: application/json');

$fileId = isset($_GET['id']) ? (int)$_GET['id'] : 24;

try {
    // Step 1: Get file
    $db->where('id', $fileId);
    $file = $db->getOne('excel_files');
    
    if (!$file) {
        echo json_encode(['status' => 'error', 'message' => 'File not found', 'step' => 1]);
        exit;
    }
    
    // Step 2: Create temp file
    $tempFile = tempnam(sys_get_temp_dir(), 'excel_parse_');
    file_put_contents($tempFile, $file['file_data']);
    
    if (!file_exists($tempFile)) {
        echo json_encode(['status' => 'error', 'message' => 'Could not create temp file', 'step' => 2]);
        exit;
    }
    
    // Step 3: Check if ZipArchive is available
    if (!class_exists('ZipArchive')) {
        echo json_encode(['status' => 'error', 'message' => 'ZipArchive not available', 'step' => 3]);
        unlink($tempFile);
        exit;
    }
    
    // Step 4: Try to open as ZIP
    $zip = new ZipArchive();
    $result = $zip->open($tempFile);
    
    if ($result !== TRUE) {
        echo json_encode(['status' => 'error', 'message' => 'Cannot open as ZIP: ' . $result, 'step' => 4]);
        unlink($tempFile);
        exit;
    }
    
    // Step 5: Read worksheet
    $worksheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    
    if (!$worksheetXml) {
        echo json_encode(['status' => 'error', 'message' => 'Cannot read worksheet', 'step' => 5]);
        unlink($tempFile);
        exit;
    }
    
    // Step 6: Parse XML
    $xml = simplexml_load_string($worksheetXml);
    
    if (!$xml) {
        echo json_encode(['status' => 'error', 'message' => 'Cannot parse XML', 'step' => 6]);
        unlink($tempFile);
        exit;
    }
    
    // Step 7: Count rows
    $rowCount = 0;
    foreach ($xml->sheetData->row as $row) {
        $rowCount++;
    }
    
    unlink($tempFile);
    
    echo json_encode([
        'status' => 'success',
        'message' => 'All steps completed',
        'filename' => $file['filename'],
        'row_count' => $rowCount,
        'steps_completed' => 7
    ]);
    
} catch (Exception $e) {
    if (isset($tempFile) && file_exists($tempFile)) {
        unlink($tempFile);
    }
    echo json_encode([
        'status' => 'error',
        'message' => 'Exception: ' . $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}
?>
