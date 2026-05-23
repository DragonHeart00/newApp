<?php
require_once('../config.php');

// Check if user is logged in and is a teacher
if (!is_admin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Get template ID
$templateId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$templateId) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing template ID']);
    exit;
}

try {
    // Get template
    $db->where('id', $templateId);
    $db->where('(is_private = 0 OR created_by = ?)', $_SESSION['userid']);
    $template = $db->getOne('semester_templates');
    
    if (!$template) {
        throw new Exception('Template not found');
    }
    
    // Get template items with lesson info
    $items = $db->rawQuery('
        SELECT 
            sti.*,
            l.title as lesson_title,
            l.description as lesson_description,
            ef.filename as excel_filename
        FROM semester_template_items sti
        JOIN lessons l ON sti.lesson_id = l.id
        LEFT JOIN excel_files ef ON sti.excel_file_id = ef.id
        WHERE sti.template_id = ?
        ORDER BY sti.week_number, sti.order_in_week
    ', array($templateId));
    
    // Add items to template response
    $template['items'] = $items;
    
    // Return template data
    echo json_encode($template);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => $e->getMessage()
    ]);
}
