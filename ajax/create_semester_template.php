<?php
require_once('../config.php');

// Check if user is logged in and is a teacher
if (!is_admin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Get POST data
if (!isset($_POST['title']) || !isset($_POST['course_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing required fields']);
    exit;
}

try {
    // Start transaction
    $db->startTransaction();

    // Prepare template data
    $templateData = [
        'title' => $_POST['title'],
        'description' => $_POST['description'] ?? null,
        'course_id' => intval($_POST['course_id']),
        'created_by' => $_SESSION['userid'],
        'is_private' => isset($_POST['is_private']) ? 1 : 0
    ];

    // Insert template
    $templateId = $db->insert('semester_templates', $templateData);
    
    if (!$templateId) {
        throw new Exception('Failed to create template');
    }

    // Commit transaction
    $db->commit();
    
    // Return success response
    echo json_encode([
        'success' => true,
        'template_id' => $templateId
    ]);

} catch (Exception $e) {
    // Rollback on error
    $db->rollback();
    
    http_response_code(500);
    echo json_encode([
        'error' => $e->getMessage()
    ]);
}
