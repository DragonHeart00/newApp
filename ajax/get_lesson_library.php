<?php
require_once('../config.php');

// Check if user is logged in and is a teacher
if (!is_admin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Get filter parameters
$type = isset($_GET['type']) ? $_GET['type'] : '';
$visibility = isset($_GET['visibility']) ? $_GET['visibility'] : '';

// Build query
$db->where('1', '1');

if ($type) {
    $db->where('lesson_type', $type);
}

if ($visibility === 'my') {
    $db->where('created_by', $_SESSION['userid']);
} elseif ($visibility === 'shared') {
    $db->where('is_public', 1);
    $db->orWhere('created_by', $_SESSION['userid']);
}

$db->where('organisation_id', $_SESSION['organisation']);

// Get lessons
$lessons = $db->get('lesson_library');

// Return JSON response
header('Content-Type: application/json');
echo json_encode($lessons);
