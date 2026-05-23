<?php
/**
 * Tilføj en ny lektion i slutningen af en gentagende gruppe (MVP).
 */
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/homework_content_type.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_admin()) {
    echo json_encode(['status' => 'error', 'message' => 'Ingen adgang']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Kun POST']);
    exit;
}

$group_id = isset($_POST['repeating_group_id']) ? (string) $_POST['repeating_group_id'] : '';
$content_text = isset($_POST['content_text']) ? trim((string) $_POST['content_text']) : '';

if ($group_id === '' || $content_text === '') {
    echo json_encode(['status' => 'error', 'message' => 'Mangler gruppe-id eller indholdstekst']);
    exit;
}

try {
    $rows = homework_load_repeating_group_rows($group_id, (int) $_SESSION['organisation']);
    if ($rows === []) {
        echo json_encode(['status' => 'error', 'message' => 'Gruppe ikke fundet']);
        exit;
    }

    $last = $rows[count($rows) - 1];
    $template = $rows[0];

    $lesson_count = count($rows) + 1;
    $rangeLabel = repeating_homework_lesson_range_label_from_content_text($content_text);
    if ($rangeLabel === '') {
        $rangeLabel = 'Lektion ' . $lesson_count;
    }
    $base = homework_repeating_extract_group_base_name($template['homework_name']);
    $composed = homework_repeating_compose_lesson_name($base, $rangeLabel);

    $start_in = isset($_POST['start_date']) ? trim((string) $_POST['start_date']) : '';
    $dead_in = isset($_POST['deadline']) ? trim((string) $_POST['deadline']) : '';

    if ($start_in !== '' && $dead_in !== '') {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_in) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dead_in)) {
            throw new RuntimeException('Datoformat skal være YYYY-MM-DD');
        }
        $start_mysql = $start_in . ' 00:00:00';
        $dead_mysql = $dead_in . ' 23:59:59';
    } else {
        $last_end = strtotime($last['deadline']);
        $start_ts = $last_end !== false ? strtotime('+1 day', $last_end) : time();
        $dead_ts = strtotime('+6 days', $start_ts);
        $start_mysql = date('Y-m-d 00:00:00', $start_ts);
        $dead_mysql = date('Y-m-d 23:59:59', $dead_ts);
    }

    if (strtotime($dead_mysql) < strtotime($start_mysql)) {
        throw new RuntimeException('Deadline skal være på eller efter startdato');
    }

    $max_display = 0;
    foreach ($rows as $r) {
        $max_display = max($max_display, (int) ($r['display_id'] ?? 0));
    }
    $display_id = $max_display > 0 ? $max_display + 1 : $lesson_count;

    $newHw = [
        'homework_name' => $composed,
        'short_desc' => $template['short_desc'],
        'rtl' => (int) $template['rtl'],
        'tajweed' => (int) $template['tajweed'],
        'course_id' => (int) $template['course_id'],
        'organisation_id' => (int) $template['organisation_id'],
        'recitation_id' => $template['recitation_id'],
        'flex_width' => (int) $template['flex_width'],
        'start_date' => $start_mysql,
        'deadline' => $dead_mysql,
        'display_id' => $display_id,
        'status' => 1,
        'repeating_group_id' => $group_id,
    ];

    $db->startTransaction();

    $new_id = $db->insert('homework', $newHw);
    if (!$new_id) {
        throw new RuntimeException('Kunne ikke oprette lektion: ' . $db->getLastError());
    }

    $cid = $db->insert('homework_content', [
        'homework_id' => $new_id,
        'text' => $content_text,
        'content_order' => 0,
        'multiple' => 0,
        'type' => 0,
        'audio_file' => '',
    ]);
    if (!$cid) {
        throw new RuntimeException('Kunne ikke oprette indhold: ' . $db->getLastError());
    }

    $db->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Lektion tilføjet',
        'homework_id' => (int) $new_id,
    ]);
} catch (Throwable $e) {
    if (isset($db) && method_exists($db, 'rollback')) {
        @$db->rollback();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
