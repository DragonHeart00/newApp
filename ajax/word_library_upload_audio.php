<?php
require_once('../config.php');
require_once('../includes/word_library_lib.php');
require_once(__DIR__ . '/../includes/audio_format.php');
require_once(__DIR__ . '/../includes/ffmpeg_audio.php');

header('Content-Type: application/json; charset=utf-8');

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

if ($categoryId < 1 || !isset($_FILES['audio_files'])) {
    echo json_encode(['status' => 'error', 'message' => 'Vælg kategori og mindst én lydfil']);
    exit;
}

$cat = word_library_get_category($db, $categoryId, $org);
if (!$cat) {
    echo json_encode(['status' => 'error', 'message' => 'Kategori ikke fundet']);
    exit;
}

$files = $_FILES['audio_files'];
$matched = 0;
$errors = [];

if (!is_array($files['name'])) {
    $files = [
        'name' => [$files['name']],
        'tmp_name' => [$files['tmp_name']],
        'error' => [$files['error']],
    ];
}

$n = count($files['name']);
for ($i = 0; $i < $n; $i++) {
    if ($files['error'][$i] !== UPLOAD_ERR_OK) {
        $errors[] = $files['name'][$i] . ': upload fejl';
        continue;
    }
    $origName = $files['name'][$i];
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, ['mp3', 'wav', 'm4a'], true)) {
        $errors[] = $origName . ': kun mp3, wav, m4a';
        continue;
    }
    $uploadBasename = strtolower(basename($origName));
    $uploadBase = strtolower(pathinfo($origName, PATHINFO_FILENAME));

    $sql = "SELECT lw.id, lw.expected_filename
            FROM library_words lw
            INNER JOIN category_words cw ON cw.library_word_id = lw.id AND cw.category_id = ?
            WHERE lw.organisation_id = ?";
    $candidates = $db->rawQuery($sql, [$categoryId, $org]);

    $lwRow = null;
    if ($candidates) {
        foreach ($candidates as $c) {
            $exp = strtolower($c['expected_filename']);
            $expBase = strtolower(pathinfo($c['expected_filename'], PATHINFO_FILENAME));
            if ($exp === $uploadBasename || $expBase === $uploadBase) {
                $lwRow = $c;
                break;
            }
        }
    }

    if (!$lwRow) {
        $errors[] = $origName . ': intet matchende ord i kategorien (filnavn skal stemme overens med kolonne A i Excel)';
        continue;
    }

    $targetFilename = $lwRow['expected_filename'];
    $lwId = (int)$lwRow['id'];

    $file_content = file_get_contents($files['tmp_name'][$i]);
    if ($file_content === false) {
        $errors[] = $origName . ': kunne ikke læse fil';
        continue;
    }

    // Sniff mime for fallback if FFmpeg is unavailable or fails.
    $mime_type = 'audio/mpeg';
    if ($ext === 'm4a') {
        $mime_type = 'audio/mp4';
    } elseif ($ext === 'wav') {
        $mime_type = 'audio/wav';
    }
    $sniffed = koran_audio_sniff($file_content);
    if (!empty($sniffed['mime'])) {
        $mime_type = $sniffed['mime'];
    }

    // Re-encode to MP3 so all browsers decode reliably (fixes quirky M4A/AAC sources).
    koran_mp3_library_normalize_for_storage($file_content, $targetFilename, $mime_type);
    $file_size = strlen($file_content);

    // Look up existing row after normalization (.mp3); fall back to legacy alternate extension.
    $db->where('organisation_id', $org);
    $db->where('filename', $targetFilename);
    $existing_mp3 = $db->getOne('mp3_library', 'id');

    if (!$existing_mp3) {
        $baseNameOnly = pathinfo($targetFilename, PATHINFO_FILENAME);
        foreach (['.m4a', '.mp3', '.wav', '.mp4'] as $suffix) {
            $other = $baseNameOnly . $suffix;
            if (strcasecmp($other, $targetFilename) === 0) {
                continue;
            }
            $db->where('organisation_id', $org);
            $db->where('filename', $other);
            $existing_mp3 = $db->getOne('mp3_library', 'id');
            if ($existing_mp3) {
                break;
            }
        }
    }

    if ($existing_mp3) {
        $library_id = (int)$existing_mp3['id'];
        $db->where('id', $library_id);
        $db->update('mp3_library', [
            'filename' => $targetFilename,
            'file_data' => $file_content,
            'file_size' => $file_size,
            'mime_type' => $mime_type,
            'uploaded_at' => $db->now(),
            'uploaded_by' => $_SESSION['userid'],
        ]);
    } else {
        $ins = $db->insert('mp3_library', [
            'organisation_id' => $org,
            'filename' => $targetFilename,
            'file_data' => $file_content,
            'file_size' => $file_size,
            'mime_type' => $mime_type,
            'uploaded_by' => $_SESSION['userid'],
        ]);
        if ($ins === false) {
            $errors[] = $origName . ': kunne ikke gemme i mp3_library';
            continue;
        }
        $library_id = is_numeric($ins) ? (int)$ins : (int)$db->getInsertId();
        if ($library_id < 1) {
            $errors[] = $origName . ': kunne ikke få lyd-id';
            continue;
        }
    }

    $db->where('id', $lwId);
    $db->where('organisation_id', $org);
    $db->update('library_words', ['mp3_library_id' => (int)$library_id]);
    $matched++;
}

echo json_encode([
    'status' => ($matched > 0) ? 'success' : 'error',
    'matched' => $matched,
    'errors' => $errors,
    'message' => $matched > 0 ? "{$matched} lydfil(er) knyttet" : 'Ingen filer matchet',
]);
