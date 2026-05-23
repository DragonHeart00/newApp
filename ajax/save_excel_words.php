<?php
ob_start();
require_once('../config.php');
ob_clean();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['userid']) || !is_admin()) {
    echo json_encode(['status' => 'error', 'message' => 'Du har ikke adgang til denne side']);
    exit;
}

function sew_raw($db, $sql, $params = []) {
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

    if (!$input || !isset($input['words'])) {
        echo json_encode(['status' => 'error', 'message' => 'Manglende data']);
        exit;
    }

    $words = $input['words'];
    $homework_id = $input['homework_id'] ?? $_SESSION['current_homework_id'] ?? null;

    if (!$homework_id) {
        echo json_encode(['status' => 'error', 'message' => 'Manglende lektie ID']);
        exit;
    }

    $org = (int)$_SESSION['organisation'];

    $homework = sew_raw($db, "SELECT id FROM homework WHERE id = ? AND organisation_id = ? LIMIT 1", [$homework_id, $org]);
    if (!$homework) {
        echo json_encode(['status' => 'error', 'message' => 'Ugyldig lektie ID']);
        exit;
    }

    $saved_count = 0;
    $skipped_count = 0;
    $errors = [];

    // Get current max content_order
    $conn = $db->mysqli();
    $stmt = $conn->prepare("SELECT COALESCE(MAX(content_order), 0) AS max_order FROM homework_content WHERE homework_id = ?");
    $stmt->bind_param('s', $homework_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $max_order = (int)($row['max_order'] ?? 0);
    $res->free(); $stmt->close();

    foreach ($words as $index => $word) {
        $arabic_text = $word['arabic_text'] ?? $word['c2'] ?? '';
        $mp3_filename = $word['mp3_filename'] ?? $word['c1'] ?? '';

        if (empty($arabic_text)) {
            $errors[] = "Række " . ($index + 1) . ": Manglende arabisk tekst";
            $skipped_count++;
            continue;
        }

        // If word has mp3_library_id passed directly (from word library picker), use it
        $mp3_library_id = isset($word['mp3_library_id']) && $word['mp3_library_id'] ? (int)$word['mp3_library_id'] : null;
        $actual_filename = $mp3_filename;

        if (!$mp3_library_id && !empty($mp3_filename)) {
            // Fall back to filename lookup in mp3_library
            $mp3_record = sew_raw($db, "SELECT id, filename FROM mp3_library WHERE organisation_id = ? AND filename = ? LIMIT 1", [$org, $mp3_filename]);

            // Try alternative extension if not found
            if (!$mp3_record) {
                $base_name = pathinfo($mp3_filename, PATHINFO_FILENAME);
                $extension = strtolower(pathinfo($mp3_filename, PATHINFO_EXTENSION));
                $alt_ext = ($extension === 'mp3') ? 'm4a' : 'mp3';
                $alt_filename = $base_name . '.' . $alt_ext;
                $mp3_record = sew_raw($db, "SELECT id, filename FROM mp3_library WHERE organisation_id = ? AND filename = ? LIMIT 1", [$org, $alt_filename]);
            }

            if ($mp3_record) {
                $mp3_library_id = (int)$mp3_record['id'];
                $actual_filename = $mp3_record['filename'];
            } else {
                $errors[] = "Række " . ($index + 1) . ": Lydfil '{$mp3_filename}' ikke fundet i mp3_library";
                $skipped_count++;
                continue;
            }
        }

        // Insert homework_content entry
        $ins = $conn->prepare("INSERT INTO homework_content (homework_id, content_order, text, audio_file, uses_mp3_library, mp3_library_id, multiple, type) VALUES (?, ?, ?, ?, 1, ?, 0, 0)");
        $order_val = $max_order + $index + 1;
        $ins->bind_param('sssss', $homework_id, $order_val, $arabic_text, $actual_filename, $mp3_library_id);
        if ($ins->execute()) {
            $saved_count++;
        } else {
            $errors[] = "Række " . ($index + 1) . ": DB fejl - " . $conn->error;
        }
        $ins->close();
    }

    if ($saved_count > 0) {
        echo json_encode([
            'status' => 'success',
            'saved_count' => $saved_count,
            'skipped_count' => $skipped_count,
            'total_words' => count($words),
            'message' => "{$saved_count} ord gemt i lektien",
            'errors' => $errors
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Ingen ord blev gemt',
            'errors' => $errors
        ]);
    }

} catch (Throwable $e) {
    error_log("Error in save_excel_words.php: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Der skete en fejl: ' . $e->getMessage()]);
}
?>
