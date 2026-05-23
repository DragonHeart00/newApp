<?php
require_once('../config.php');

// Check if user is logged in
if (!isset($_SESSION['userid'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

// Check if user is a student
if (is_admin()) {
    echo json_encode(['error' => 'Not a student']);
    exit;
}

try {
    // Get student stats
    $stats = get_student_stats($_SESSION['userid']);
    
    if ($stats) {
        echo json_encode([
            'success' => true,
            'total_points' => $stats['total_points'],
            'current_streak' => $stats['current_streak'],
            'total_passed_submissions' => $stats['total_passed_submissions'],
            'pending_submissions' => $stats['pending_submissions'],
            'streak_bonuses_earned' => $stats['streak_bonuses_earned']
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Could not fetch student stats'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
