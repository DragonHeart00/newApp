<?php
require_once('../config.php');

// Check if user is logged in and is a teacher
if (!is_admin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Get lesson ID
$lessonId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$lessonId) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid lesson ID']);
    exit;
}

try {
    // Get lesson details
    $db->where('id', $lessonId);
    $lesson = $db->getOne('lesson_library');

    if (!$lesson) {
        throw new Exception('Lesson not found');
    }

    // Get lesson content
    $db->where('lesson_id', $lessonId);
    $db->orderBy('content_order', 'ASC');
    $content = $db->get('lesson_library_content');

    // Combine lesson and content
    $lesson['content'] = $content;

    // Return JSON response
    header('Content-Type: application/json');
    echo json_encode($lesson);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => $e->getMessage()
    ]);
}
