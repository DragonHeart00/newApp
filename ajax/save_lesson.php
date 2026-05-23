<?php
require_once('../config.php');

// Check if user is logged in and is a teacher
if (!is_admin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid data']);
    exit;
}

try {
    // Start transaction
    $db->startTransaction();

    // Prepare lesson data
    $lessonData = [
        'title' => $data['title'],
        'description' => $data['description'],
        'content' => json_encode($data['content']),
        'created_by' => $_SESSION['userid'],
        'is_private' => $data['is_private'] ? 1 : 0
    ];

    // Insert or update lesson
    if (isset($data['id'])) {
        $db->where('id', $data['id']);
        $db->where('created_by', $_SESSION['userid']); // Only creator can update
        $success = $db->update('lesson_library', $lessonData);
        $lessonId = $data['id'];
    } else {
        $lessonId = $db->insert('lesson_library', $lessonData);
        $success = $lessonId !== false;
    }

    if (!$success) {
        throw new Exception('Failed to save lesson');
    }

    // Handle content items
    if (isset($data['content']) && is_array($data['content'])) {
        // Remove existing content if updating
        if (isset($data['id'])) {
            $db->where('lesson_id', $lessonId);
            $db->delete('lesson_library_content');
        }

        // Insert new content items
        foreach ($data['content'] as $item) {
            $contentData = [
                'lesson_id' => $lessonId,
                'content_order' => $item['order'],
                'text' => $item['text'],
                'content_type' => $item['type']
            ];

            if (!$db->insert('lesson_library_content', $contentData)) {
                throw new Exception('Failed to save lesson content');
            }
        }
    }

    // Commit transaction
    $db->commit();

    // Return success response
    echo json_encode([
        'success' => true,
        'lessonId' => $lessonId
    ]);

} catch (Exception $e) {
    // Rollback on error
    $db->rollback();
    
    http_response_code(500);
    echo json_encode([
        'error' => $e->getMessage()
    ]);
}
