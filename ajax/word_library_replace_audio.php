<?php
/**
 * Replace audio for a single word in the library.
 * POST: library_word_id, audio_file (single file upload)
 */
ob_start();
require_once('../config.php');
require_once(__DIR__ . '/../includes/audio_format.php');
require_once(__DIR__ . '/../includes/ffmpeg_audio.php');
ob_clean();
header('Content-Type: application/json; charset=utf-8');

function wl_ra_raw($db, $sql, $params = []) {
    $conn = $db->mysqli();
    $stmt = $conn->prepare($sql);
    if (!$stmt) return [];
    if ($params) { $types = str_repeat('s', count($params)); $stmt->bind_param($types, ...$params); }
    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result) { $stmt->close(); return []; }
    $rows = [];
    while ($row = $result->fetch_assoc()) $rows[] = $row;
    $result->free(); $stmt->close();
    return $rows;
}

function wl_ra_exec($db, $sql, $types, $params) {
    $conn = $db->mysqli();
    $stmt = $conn->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param($types, ...$params);
    $ok = $stmt->execute();
    $id = $conn->insert_id;
    $stmt->close();
    return $ok ? ($id ?: true) : false;
}

try {
    if (!isset($_SESSION['userid']) || !is_admin()) { echo json_encode(['status'=>'error','message'=>'Ingen adgang']); exit; }
    if (!isset($_SESSION['organisation'])) { echo json_encode(['status'=>'error','message'=>'Organisation ikke sat']); exit; }

    $lwId = isset($_POST['library_word_id']) ? (int)$_POST['library_word_id'] : 0;
    $org = (int)$_SESSION['organisation'];

    if ($lwId < 1 || !isset($_FILES['audio_file'])) {
        echo json_encode(['status'=>'error','message'=>'Mangler ord-id eller lydfil']); exit;
    }

    // Verify word belongs to this org
    $lwRows = wl_ra_raw($db, "SELECT * FROM library_words WHERE id = ? AND organisation_id = ? LIMIT 1", [$lwId, $org]);
    if (empty($lwRows)) { echo json_encode(['status'=>'error','message'=>'Ord ikke fundet']); exit; }
    $lw = $lwRows[0];

    $file = $_FILES['audio_file'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status'=>'error','message'=>'Upload fejlede (kode '.(int)$file['error'].')']); exit;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['mp3','wav','m4a'], true)) {
        echo json_encode(['status'=>'error','message'=>'Kun mp3, wav, m4a']); exit;
    }

    $file_content = file_get_contents($file['tmp_name']);
    $targetName = $lw['expected_filename'];
    $mime_type = $ext === 'm4a' ? 'audio/mp4' : ($ext === 'wav' ? 'audio/wav' : 'audio/mpeg');
    $sniffed = koran_audio_sniff($file_content);
    if (!empty($sniffed['mime'])) {
        $mime_type = $sniffed['mime'];
    }

    koran_mp3_library_normalize_for_storage($file_content, $targetName, $mime_type);
    $file_size = strlen($file_content);

    // Existing row by normalized filename or legacy alternate extension
    $mp3Rows = wl_ra_raw($db, "SELECT id FROM mp3_library WHERE organisation_id = ? AND filename = ? LIMIT 1", [$org, $targetName]);

    if (empty($mp3Rows)) {
        $bn = pathinfo($targetName, PATHINFO_FILENAME);
        foreach (['m4a', 'mp3', 'wav', 'mp4'] as $extAlt) {
            $alt = $bn . '.' . $extAlt;
            if (strcasecmp($alt, $targetName) === 0) {
                continue;
            }
            $mp3Rows = wl_ra_raw($db, "SELECT id FROM mp3_library WHERE organisation_id = ? AND filename = ? LIMIT 1", [$org, $alt]);
            if (!empty($mp3Rows)) {
                break;
            }
        }
    }

    if (!empty($mp3Rows)) {
        // Update existing
        $library_id = (int)$mp3Rows[0]['id'];
        wl_ra_exec($db,
            "UPDATE mp3_library SET filename = ?, file_data = ?, file_size = ?, mime_type = ?, uploaded_at = NOW(), uploaded_by = ? WHERE id = ?",
            'ssisii', [$targetName, $file_content, $file_size, $mime_type, $_SESSION['userid'], $library_id]
        );
    } else {
        // Insert new
        $library_id = wl_ra_exec($db,
            "INSERT INTO mp3_library (organisation_id, filename, file_data, file_size, mime_type, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)",
            'issssi', [$org, $targetName, $file_content, $file_size, $mime_type, $_SESSION['userid']]
        );
        if (!$library_id) {
            echo json_encode(['status'=>'error','message'=>'Kunne ikke gemme lydfil']); exit;
        }
    }

    // Link audio to word
    wl_ra_exec($db,
        "UPDATE library_words SET mp3_library_id = ? WHERE id = ? AND organisation_id = ?",
        'iii', [$library_id, $lwId, $org]
    );

    echo json_encode(['status'=>'success','message'=>'Lyd opdateret']);

} catch (Throwable $e) {
    echo json_encode(['status'=>'error','message'=>'Fejl: '.$e->getMessage()]);
}
