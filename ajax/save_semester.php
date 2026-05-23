<?php
// Check if we're in development or production
if (file_exists('config.local.php')) {
    require_once 'config.local.php';
} else {
    require_once 'config.php';
}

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
    
    // Get course details
    $course = $db->where('id', $data['course_id'])->getOne('courses');
    if (!$course) {
        throw new Exception('Course not found');
    }
    
    // Create semester template first
    $templateData = [
        'name' => $data['title'],
        'description' => 'Semester oprettet via planlægning',
        'created_by' => $_SESSION['userid'],
        'organisation_id' => $course['organisation'],
        'is_private' => 1
    ];
    
    $templateId = $db->insert('semester_templates_new', $templateData);
    if (!$templateId) {
        throw new Exception('Failed to create semester template');
    }
    
    // Create semester instance
    $instanceData = [
        'name' => $data['title'],
        'description' => 'Semester oprettet via planlægning',
        'semester_template_id' => $templateId,
        'course_id' => $data['course_id'],
        'organisation_id' => $course['organisation'],
        'created_by' => $_SESSION['userid'],
        'start_date' => $data['start_date'],
        'end_date' => $data['end_date'],
        'status' => $data['status']
    ];
    
    $instanceId = $db->insert('semester_instances', $instanceData);
    if (!$instanceId) {
        throw new Exception('Failed to create semester instance');
    }
    
    // Process each lesson
    foreach ($data['lessons'] as $index => $lesson) {
        $lessonTemplateId = null;
        
        // If using existing template, get its ID
        if ($lesson['template_id']) {
            $lessonTemplateId = $lesson['template_id'];
        } else {
            // Create new lesson template
                $lessonTemplateData = [
                    'name' => $lesson['title'],
                    'description' => $lesson['description'],
                    'homework_name' => $lesson['title'],
                    'homework_description' => $lesson['description'],
                    'rtl' => $lesson['rtl'] ? 1 : 0,
                    'flex_width' => $lesson['flex_width'] ?? 0,
                    'tajweed' => $lesson['tajweed'] ? 1 : 0,
                    'recitation_id' => $lesson['recitation_id'] ?? 1,
                    'created_by' => $_SESSION['userid'],
                    'organisation_id' => $course['organisation']
                ];
            
            $lessonTemplateId = $db->insert('lesson_templates', $lessonTemplateData);
            if (!$lessonTemplateId) {
                throw new Exception('Failed to create lesson template');
            }
        }
        
        // Add lesson to semester template
        $templateLessonData = [
            'semester_template_id' => $templateId,
            'lesson_template_id' => $lessonTemplateId,
            'order_index' => $index,
            'duration_days' => 7 // Default duration
        ];
        
        if (!$db->insert('semester_template_lessons', $templateLessonData)) {
            throw new Exception('Failed to add lesson to template');
        }
        
        // Create lesson instance
        $lessonInstanceData = [
            'semester_instance_id' => $instanceId,
            'lesson_template_id' => $lessonTemplateId,
            'order_index' => $index,
            'start_date' => $lesson['start_date'],
            'deadline' => $lesson['deadline'],
            'status' => 'pending'
        ];
        
        if (!$db->insert('semester_lesson_instances', $lessonInstanceData)) {
            throw new Exception('Failed to create lesson instance');
        }
    }
    
    // Commit transaction
    $db->commit();
    
    // Return success response
    echo json_encode([
        'success' => true,
        'semester_id' => $instanceId,
        'template_id' => $templateId
    ]);

} catch (Exception $e) {
    // Rollback on error
    $db->rollback();
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
