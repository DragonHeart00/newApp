<?php
ob_start();
require_once('../config.php');
ob_clean();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['userid']) || !is_admin()) {
    echo json_encode(['status' => 'error', 'message' => 'Ingen adgang']);
    exit;
}

function hws_exec($db, $sql, $params = []) {
    $conn = $db->mysqli();
    $stmt = $conn->prepare($sql);
    if (!$stmt) return false;
    if ($params) { $types = str_repeat('s', count($params)); $stmt->bind_param($types, ...$params); }
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function hws_raw($db, $sql, $params = []) {
    $conn = $db->mysqli();
    $stmt = $conn->prepare($sql);
    if (!$stmt) return null;
    if ($params) { $types = str_repeat('s', count($params)); $stmt->bind_param($types, ...$params); }
    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result) { $stmt->close(); return null; }
    $row = $result->fetch_assoc();
    $result->free(); $stmt->close();
    return $row ?: null;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);

    $homework_id = isset($input['homework_id']) ? (int)$input['homework_id'] : 0;
    $word_ids    = isset($input['word_ids']) && is_array($input['word_ids']) ? $input['word_ids'] : [];
    $org         = (int)$_SESSION['organisation'];

    if (!$homework_id) {
        echo json_encode(['status' => 'error', 'message' => 'Mangler homework_id']);
        exit;
    }
    if (empty($word_ids)) {
        echo json_encode(['status' => 'error', 'message' => 'Ingen ord valgt']);
        exit;
    }

    // Verify homework belongs to this organisation
    $hw = hws_raw($db, "SELECT id FROM homework WHERE id = ? AND organisation_id = ? LIMIT 1", [$homework_id, $org]);
    if (!$hw) {
        echo json_encode(['status' => 'error', 'message' => 'Lektie ikke fundet']);
        exit;
    }

    $conn = $db->mysqli();
    $saved = 0;
    $skipped = 0;

    foreach (array_values($word_ids) as $idx => $word_id) {
        $word_id = (int)$word_id;
        if (!$word_id) continue;

        // Verify word belongs to this organisation
        $stmt = $conn->prepare("SELECT id FROM library_words WHERE id = ? AND organisation_id = ? LIMIT 1");
        $stmt->bind_param('ss', $word_id, $org);
        $stmt->execute();
        $res = $stmt->get_result();
        $exists = $res->fetch_assoc();
        $res->free(); $stmt->close();

        if (!$exists) { $skipped++; continue; }

        // Insert (ignore duplicates)
        $stmt2 = $conn->prepare("INSERT IGNORE INTO homework_words (homework_id, library_word_id, sort_order) VALUES (?, ?, ?)");
        $stmt2->bind_param('sss', $homework_id, $word_id, $idx);
        if ($stmt2->execute()) {
            if ($stmt2->affected_rows > 0) $saved++;
            else $skipped++; // duplicate
        }
        $stmt2->close();
    }

    echo json_encode([
        'status' => 'success',
        'saved'   => $saved,
        'skipped' => $skipped,
        'message' => "$saved ord tilknyttet lektien"
    ]);

} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => 'Fejl: ' . $e->getMessage()]);
}
?>
