<?php
/**
 * Gem metadata + start/deadlines for alle lektioner i en gentagende gruppe.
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
if ($group_id === '') {
    echo json_encode(['status' => 'error', 'message' => 'Mangler gruppe-id']);
    exit;
}

$lessons_raw = isset($_POST['lessons_json']) ? (string) $_POST['lessons_json'] : '[]';
$lessons = json_decode($lessons_raw, true);
if (!is_array($lessons)) {
    echo json_encode(['status' => 'error', 'message' => 'Ugyldigt lessons-json']);
    exit;
}

try {
    $rows = homework_load_repeating_group_rows($group_id, (int) $_SESSION['organisation']);
    if ($rows === []) {
        echo json_encode(['status' => 'error', 'message' => 'Ingen lektier fundet']);
        exit;
    }

    $allowed_ids = [];
    foreach ($rows as $r) {
        $allowed_ids[(int) $r['id']] = true;
    }

    $seenIds = [];
    foreach ($lessons as $L) {
        $hid = isset($L['homework_id']) ? (int) $L['homework_id'] : 0;
        if ($hid > 0) {
            $seenIds[$hid] = true;
        }
    }
    foreach (array_keys($allowed_ids) as $mustId) {
        if (empty($seenIds[$mustId])) {
            echo json_encode(['status' => 'error', 'message' => 'Alle lektioner i gruppen skal have datoer (mangler ID ' . $mustId . ')']);
            exit;
        }
    }

    $db->startTransaction();

    foreach ($lessons as $L) {
        $hid = isset($L['homework_id']) ? (int) $L['homework_id'] : 0;
        if ($hid <= 0 || empty($allowed_ids[$hid])) {
            throw new RuntimeException('Ugyldig lektie i gruppen');
        }
        $sd = isset($L['start_date']) ? trim((string) $L['start_date']) : '';
        $dl = isset($L['deadline']) ? trim((string) $L['deadline']) : '';
        if ($sd === '' || $dl === '') {
            throw new RuntimeException('Mangler dato for lektion ' . $hid);
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sd) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dl)) {
            throw new RuntimeException('Datoformat skal være YYYY-MM-DD');
        }
        $start_mysql = $sd . ' 00:00:00';
        $dead_mysql = $dl . ' 23:59:59';
        if (strtotime($dead_mysql) < strtotime($start_mysql)) {
            throw new RuntimeException('Deadline før startdato (lektion ' . $hid . ')');
        }

        $db->where('id', $hid);
        $db->where('organisation_id', (int) $_SESSION['organisation']);
        $db->update('homework', [
            'start_date' => $start_mysql,
            'deadline' => $dead_mysql,
        ]);
    }

    $posted_prefix = isset($_POST['homework_name_prefix']) ? trim((string) $_POST['homework_name_prefix']) : '';

    foreach ($lessons as $L) {
        if (!array_key_exists('content_text', $L)) {
            continue;
        }
        $ct = isset($L['content_text']) ? trim((string) $L['content_text']) : '';
        if ($ct === '') {
            continue;
        }
        $hid = isset($L['homework_id']) ? (int) $L['homework_id'] : 0;
        if ($hid <= 0 || empty($allowed_ids[$hid])) {
            throw new RuntimeException('Ugyldig lektion til indholdsopdatering');
        }

        if (homework_lesson_has_submissions($hid)) {
            throw new RuntimeException('Kan ikke ændre indhold på lektion ' . $hid . ' — mindst én aflevering findes.');
        }

        $hcRows = get_homework_content($hid);
        if (empty($hcRows)) {
            throw new RuntimeException('Mangler homework_content for ' . $hid);
        }

        $oldText = isset($hcRows[0]['text']) ? trim((string) $hcRows[0]['text']) : '';
        $oldKind = homework_detect_content_type($oldText !== '' ? $oldText : 'x');
        $newKind = homework_detect_content_type($ct);
        if ($oldKind !== $newKind) {
            throw new RuntimeException('Indholdstype må ikke skiftes (lektion ' . $hid . '). Brug kun side eller samme ayah-format som serien.');
        }

        $db->where('id', (int) $hcRows[0]['id']);
        $db->where('homework_id', $hid);
        $db->update('homework_content', ['text' => $ct]);

        $rw = get_homework($hid);
        if (!$rw) {
            throw new RuntimeException('Lektion ikke fundet: ' . $hid);
        }
        $parsed = homework_repeating_parse_lesson_name($rw['homework_name']);
        $effective_base = ($posted_prefix !== '') ? $posted_prefix : $parsed['base'];
        $suffix_from_ct = repeating_homework_lesson_range_label_from_content_text($ct);
        $suffix_keep = ($suffix_from_ct !== '') ? $suffix_from_ct : $parsed['suffix'];
        $new_full_name = homework_repeating_compose_lesson_name($effective_base, $suffix_keep);
        $db->where('id', $hid);
        $db->where('organisation_id', (int) $_SESSION['organisation']);
        $db->update('homework', ['homework_name' => $new_full_name]);
    }

    $rows = homework_load_repeating_group_rows($group_id, (int) $_SESSION['organisation']);

    $sync_short = isset($_POST['short_desc']);
    $sync_rec = isset($_POST['recitation_id']);
    $sync_flex = isset($_POST['flex_width']);
    $sync_rtl = isset($_POST['rtl']);
    $sync_taj = isset($_POST['tajweed']);

    $metadata = [];
    if ($sync_short) {
        $metadata['short_desc'] = (string) ($_POST['short_desc'] ?? '');
    }
    if ($sync_rtl) {
        $metadata['rtl'] = !empty($_POST['rtl']) ? 1 : 0;
    }
    if ($sync_taj) {
        $metadata['tajweed'] = !empty($_POST['tajweed']) ? 1 : 0;
    }
    if ($sync_rec) {
        $metadata['recitation_id'] = (int) ($_POST['recitation_id'] ?? 0);
    }
    if ($sync_flex) {
        $metadata['flex_width'] = (int) ($_POST['flex_width'] ?? 0);
    }

    $prefix_set = isset($_POST['homework_name_prefix']);
    $new_prefix = $prefix_set ? trim((string) ($_POST['homework_name_prefix'] ?? '')) : null;

    if ($metadata !== [] || $new_prefix !== null) {
        usort($rows, function ($a, $b) {
            return strtotime($a['start_date']) <=> strtotime($b['start_date']);
        });
        foreach ($rows as $index => $row) {
            $hid = (int) $row['id'];
            $individual = $metadata;
            if ($new_prefix !== null && $new_prefix !== '') {
                $parsed = homework_repeating_parse_lesson_name($row['homework_name']);
                $suffix = $parsed['suffix'];
                if ($suffix === '') {
                    $suffix = 'Lektion ' . ($index + 1);
                }
                $individual['homework_name'] = homework_repeating_compose_lesson_name($new_prefix, $suffix);
            }
            if ($individual !== []) {
                $db->where('id', $hid);
                $db->where('organisation_id', (int) $_SESSION['organisation']);
                if (!$db->update('homework', $individual)) {
                    throw new RuntimeException('Metadata-opdatering fejlede for ' . $hid);
                }
            }
        }
    }

    $db->commit();

    echo json_encode(['status' => 'success', 'message' => 'Ændringer gemt']);
} catch (Throwable $e) {
    if (isset($db) && method_exists($db, 'rollback')) {
        @$db->rollback();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
