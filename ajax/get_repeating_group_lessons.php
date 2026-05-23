<?php
require_once('../config.php');

header('Content-Type: application/json');

if(!is_admin()){
    echo json_encode(['status' => 'error', 'message' => 'Ingen adgang']);
    exit;
}

$repeating_group_id = $_GET['repeating_group_id'] ?? '';

if (empty($repeating_group_id)) {
    echo json_encode(['status' => 'error', 'message' => 'Mangler gruppe ID']);
    exit;
}

try {
    $db->where('repeating_group_id', $repeating_group_id);
    $db->where('organisation_id', $_SESSION['organisation']);
    $db->orderBy('start_date', 'ASC');
    $homeworks = $db->get('homework');
    
    if (empty($homeworks)) {
        echo json_encode(['status' => 'error', 'message' => 'Ingen lektier fundet']);
        exit;
    }
    
    $lessons = [];
    foreach ($homeworks as $index => $hw) {
        $db->where('homework_id', $hw['id']);
        $content_rows = $db->get('homework_content', null, 'text');
        $content_texts = array_column($content_rows, 'text');
        
        $content_all = implode(',', $content_texts);
        $is_page = false;
        $from = '';
        $to = '';
        
        if (!empty($content_texts)) {
            $first = $content_texts[0];
            $last = end($content_texts);
            
            if (strpos($first, 'PAGE:') !== false) {
                $is_page = true;
                $from = str_replace('PAGE:', '', $first);
                $to = str_replace('PAGE:', '', $last);
            } else {
                $from = $first;
                $to = $last;
            }
        }
        
        $lessons[] = [
            'id' => $hw['id'],
            'lesson_number' => $index + 1,
            'name' => $hw['homework_name'],
            'content' => $content_all,
            'content_from' => $from,
            'content_to' => $to,
            'is_page' => $is_page,
            'start_date' => substr($hw['start_date'], 0, 10),
            'deadline' => substr($hw['deadline'], 0, 10),
            'day_of_week' => date('N', strtotime($hw['start_date']))
        ];
    }
    
    echo json_encode(['status' => 'success', 'lessons' => $lessons]);
    
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
