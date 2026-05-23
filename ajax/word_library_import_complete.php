<?php
/**
 * Combined import: Excel + audio files + duplicate handling in one step.
 *
 * POST params:
 *   category_id        - int
 *   excelFile          - uploaded Excel file
 *   audio_files[]      - uploaded audio files (optional)
 *   duplicate_actions   - JSON string: {"filename": "keep"|"replace", ...}
 */
require_once('../config.php');
require_once('../includes/excel_parse_helpers.php');
require_once('../includes/word_library_lib.php');
require_once(__DIR__ . '/../includes/audio_format.php');
require_once(__DIR__ . '/../includes/ffmpeg_audio.php');

if (ob_get_length()) ob_clean();
header('Content-Type: application/json; charset=utf-8');

try {

if (!isset($_SESSION['userid']) || !is_admin()) {
    echo json_encode(['status' => 'error', 'message' => 'Ingen adgang']);
    exit;
}

if (!isset($_SESSION['organisation'])) {
    echo json_encode(['status' => 'error', 'message' => 'Organisation ikke sat']);
    exit;
}

if (!word_library_tables_exist($db)) {
    echo json_encode(['status' => 'error', 'message' => 'Ord-bibliotek er ikke installeret.']);
    exit;
}

$categoryId = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
$org = (int)$_SESSION['organisation'];

if ($categoryId < 1 || !isset($_FILES['excelFile'])) {
    echo json_encode(['status' => 'error', 'message' => 'Mangler kategori eller Excel-fil']);
    exit;
}

$catRows = $db->rawQuery("SELECT * FROM word_categories WHERE id = ? AND organisation_id = ? LIMIT 1", [$categoryId, $org]);
$cat = !empty($catRows) ? $catRows[0] : null;
if (!$cat) {
    echo json_encode(['status' => 'error', 'message' => 'Kategori ikke fundet']);
    exit;
}

// Parse Excel
$file = $_FILES['excelFile'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['status' => 'error', 'message' => 'Excel upload fejlede']);
    exit;
}

$data = excel_parse_helpers_parse_any_path($file['tmp_name'], $file['name'], $file['type']);
if (empty($data)) {
    echo json_encode(['status' => 'error', 'message' => 'Kunne ikke læse Excel-filen']);
    exit;
}

// Parse duplicate actions
$duplicateActions = [];
if (isset($_POST['duplicate_actions'])) {
    $duplicateActions = json_decode($_POST['duplicate_actions'], true) ?: [];
}

// Index uploaded audio files by base filename (lowercase)
$audioFileIndex = [];
if (isset($_FILES['audio_files']) && is_array($_FILES['audio_files']['name'])) {
    $n = count($_FILES['audio_files']['name']);
    for ($i = 0; $i < $n; $i++) {
        if ($_FILES['audio_files']['error'][$i] !== UPLOAD_ERR_OK) continue;
        $origName = $_FILES['audio_files']['name'][$i];
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['mp3', 'wav', 'm4a'], true)) continue;

        $baseName = strtolower(pathinfo($origName, PATHINFO_FILENAME));
        $audioFileIndex[$baseName] = [
            'tmp_name' => $_FILES['audio_files']['tmp_name'][$i],
            'orig_name' => $origName,
            'ext' => $ext,
        ];
    }
}

$imported = 0;
$updated = 0;
$linked = 0;
$audio_saved = 0;
$errors = [];
$missing_audio = [];

foreach ($data as $i => $row) {
    $expected = $row['c1'];
    $arabic = $row['c2'];
    $expectedBase = strtolower(pathinfo($expected, PATHINFO_FILENAME));

    // Check if word already exists
    $lwRows = $db->rawQuery("SELECT * FROM library_words WHERE organisation_id = ? AND expected_filename = ? LIMIT 1", [$org, $expected]);
    $lw = !empty($lwRows) ? $lwRows[0] : null;

    $lwId = null;
    $hadAudio = false;

    if ($lw) {
        $lwId = (int)$lw['id'];
        $hadAudio = $lw['mp3_library_id'] !== null;

        // Update arabic text
        $db->where('id', $lwId);
        $db->update('library_words', ['arabic_text' => $arabic]);
        $updated++;
    } else {
        // Insert new word
        // Resolve mp3 library id inline
        $mp3Id = null;
        $mp3Res = $db->rawQuery("SELECT id FROM mp3_library WHERE organisation_id = ? AND filename = ? LIMIT 1", [$org, $expected]);
        if (!empty($mp3Res)) {
            $mp3Id = (int)$mp3Res[0]['id'];
        } else {
            $expBase = pathinfo($expected, PATHINFO_FILENAME);
            $expExt = strtolower(pathinfo($expected, PATHINFO_EXTENSION));
            $altName = ($expExt === 'mp3') ? ($expBase . '.m4a') : ($expBase . '.mp3');
            $mp3Res2 = $db->rawQuery("SELECT id FROM mp3_library WHERE organisation_id = ? AND filename = ? LIMIT 1", [$org, $altName]);
            if (!empty($mp3Res2)) $mp3Id = (int)$mp3Res2[0]['id'];
        }
        $ins = $db->insert('library_words', [
            'organisation_id' => $org,
            'arabic_text' => $arabic,
            'expected_filename' => $expected,
            'mp3_library_id' => $mp3Id,
        ]);
        if ($ins === false) {
            $errors[] = 'Række ' . ($i + 1) . ': kunne ikke gemme (' . $db->getLastError() . ')';
            continue;
        }
        $lwId = is_numeric($ins) ? (int)$ins : (int)$db->getInsertId();
        if ($lwId < 1) {
            $errors[] = 'Række ' . ($i + 1) . ': kunne ikke få ord-id';
            continue;
        }
        $hadAudio = $mp3Id !== null;
        $imported++;
    }

    // Handle audio: upload new audio file if available
    $shouldUploadAudio = false;
    if (isset($audioFileIndex[$expectedBase])) {
        if (!$hadAudio) {
            $shouldUploadAudio = true;
        } else {
            // Has existing audio - check duplicate action
            $action = $duplicateActions[$expected] ?? 'keep';
            if ($action === 'replace') {
                $shouldUploadAudio = true;
            }
        }
    }

    if ($shouldUploadAudio && isset($audioFileIndex[$expectedBase])) {
        $af = $audioFileIndex[$expectedBase];
        $file_content = file_get_contents($af['tmp_name']);
        if ($file_content === false) {
            $errors[] = $expected . ': kunne ikke læse lydfil';
            continue;
        }

        $target_filename = $expected;
        $mime_type = 'audio/mpeg';
        if ($af['ext'] === 'm4a') {
            $mime_type = 'audio/mp4';
        } elseif ($af['ext'] === 'wav') {
            $mime_type = 'audio/wav';
        }
        $sniffed = koran_audio_sniff($file_content);
        if (!empty($sniffed['mime'])) {
            $mime_type = $sniffed['mime'];
        }

        koran_mp3_library_normalize_for_storage($file_content, $target_filename, $mime_type);
        $file_size = strlen($file_content);

        $mp3Rows = $db->rawQuery(
            'SELECT id FROM mp3_library WHERE organisation_id = ? AND filename = ? LIMIT 1',
            [$org, $target_filename]
        );
        $existing_mp3 = !empty($mp3Rows) ? $mp3Rows[0] : null;

        if (!$existing_mp3) {
            $bn = pathinfo($target_filename, PATHINFO_FILENAME);
            foreach (['m4a', 'mp3', 'wav', 'mp4'] as $extAlt) {
                $alt = $bn . '.' . $extAlt;
                if (strcasecmp($alt, $target_filename) === 0) {
                    continue;
                }
                $mp3Rows2 = $db->rawQuery(
                    'SELECT id FROM mp3_library WHERE organisation_id = ? AND filename = ? LIMIT 1',
                    [$org, $alt]
                );
                if (!empty($mp3Rows2)) {
                    $existing_mp3 = $mp3Rows2[0];
                    break;
                }
            }
        }

        if ($existing_mp3) {
            $library_id = (int)$existing_mp3['id'];
            $db->where('id', $library_id);
            $db->update('mp3_library', [
                'filename' => $target_filename,
                'file_data' => $file_content,
                'file_size' => $file_size,
                'mime_type' => $mime_type,
                'uploaded_at' => $db->now(),
                'uploaded_by' => $_SESSION['userid'],
            ]);
        } else {
            $ins = $db->insert('mp3_library', [
                'organisation_id' => $org,
                'filename' => $target_filename,
                'file_data' => $file_content,
                'file_size' => $file_size,
                'mime_type' => $mime_type,
                'uploaded_by' => $_SESSION['userid'],
            ]);
            if ($ins === false) {
                $errors[] = $expected . ': kunne ikke gemme lyd';
                continue;
            }
            $library_id = is_numeric($ins) ? (int)$ins : (int)$db->getInsertId();
        }

        // Link audio to word
        $db->where('id', $lwId);
        $db->where('organisation_id', $org);
        $db->update('library_words', ['mp3_library_id' => (int)$library_id]);
        $audio_saved++;
        $hadAudio = true;
    }

    // Verify word has audio
    if (!$hadAudio && !isset($audioFileIndex[$expectedBase])) {
        // Re-check from DB in case it was linked during insert
        $checkRows = $db->rawQuery("SELECT mp3_library_id FROM library_words WHERE id = ? LIMIT 1", [$lwId]);
        $check = !empty($checkRows) ? $checkRows[0] : null;
        if (!$check || $check['mp3_library_id'] === null) {
            $missing_audio[] = $expected;
        }
    }


    // Link word to category
    $cwRows = $db->rawQuery("SELECT * FROM category_words WHERE category_id = ? AND library_word_id = ? LIMIT 1", [$categoryId, $lwId]);
    $cw = !empty($cwRows) ? $cwRows[0] : null;

    if (!$cw) {
        $ok = $db->insert('category_words', [
            'category_id' => $categoryId,
            'library_word_id' => $lwId,
            'sort_order' => $i,
        ]);
        if ($ok !== false) $linked++;
    } else {
        $db->where('category_id', $categoryId);
        $db->where('library_word_id', $lwId);
        $db->update('category_words', ['sort_order' => $i]);
        $linked++;
    }
}

echo json_encode([
    'status' => 'success',
    'message' => 'Import gennemført',
    'new_words' => $imported,
    'updated_words' => $updated,
    'linked_to_category' => $linked,
    'audio_saved' => $audio_saved,
    'missing_audio' => $missing_audio,
    'errors' => $errors,
]);

} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Serverfejl: ' . $e->getMessage(),
    ]);
} catch (Error $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Serverfejl: ' . $e->getMessage(),
    ]);
}
