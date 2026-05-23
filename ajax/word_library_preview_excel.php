<?php
ob_start();
require_once('../config.php');
require_once('../includes/excel_parse_helpers.php');

ob_clean();
header('Content-Type: application/json; charset=utf-8');

function wl_json_error($msg) {
    echo json_encode(['status' => 'error', 'message' => $msg]);
    exit;
}

function wl_table_exists_direct($db, $table) {
    $conn = $db->mysqli();
    $res = $conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($table) . "'");
    $exists = ($res && $res->num_rows > 0);
    if ($res) $res->free();
    return $exists;
}

function wl_raw($db, $sql, $params = []) {
    $conn = $db->mysqli();
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return false;
    }
    if ($params) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result) {
        $stmt->close();
        return [];
    }
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $result->free();
    $stmt->close();
    return $rows;
}

try {

if (!isset($_SESSION['userid']) || !is_admin()) {
    wl_json_error('Ingen adgang');
}

if (!isset($_SESSION['organisation'])) {
    wl_json_error('Organisation ikke sat');
}


$org = (int)$_SESSION['organisation'];
$categoryId = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;

// Check tables exist
if (!wl_table_exists_direct($db, 'word_categories') ||
    !wl_table_exists_direct($db, 'library_words') ||
    !wl_table_exists_direct($db, 'category_words')) {
    wl_json_error('Ord-bibliotek er ikke installeret. Kør setup_word_library.sql.');
}

if ($categoryId < 1 || !isset($_FILES['excelFile'])) {
    wl_json_error('Vælg kategori og Excel-fil');
}

// Check category
$catRows = wl_raw($db, "SELECT * FROM word_categories WHERE id = ? AND organisation_id = ? LIMIT 1", [$categoryId, $org]);
if (empty($catRows)) {
    wl_json_error('Kategori ikke fundet');
}

// Check file upload
$file = $_FILES['excelFile'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    wl_json_error('Upload fejlede (kode ' . (int)$file['error'] . ')');
}

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['xlsx', 'csv', 'xls'], true)) {
    wl_json_error('Filtype ikke tilladt. Brug .xlsx eller .csv');
}

// Parse Excel
$data = excel_parse_helpers_parse_any_path($file['tmp_name'], $file['name'], $file['type']);
if (empty($data)) {
    wl_json_error('Kunne ikke læse filen. Tjek at kolonne A = lydfilnavn og kolonne B = arabisk tekst.');
}

// Analyse each word
$words = [];
$new_count = 0;
$existing_with_audio = 0;
$existing_without_audio = 0;

foreach ($data as $i => $row) {
    $expected = $row['c1'];
    $arabic   = $row['c2'];

    $lwRows = wl_raw($db, "SELECT id, mp3_library_id FROM library_words WHERE organisation_id = ? AND expected_filename = ? LIMIT 1", [$org, $expected]);
    $lw = !empty($lwRows) ? $lwRows[0] : null;

    $status    = 'new';
    $has_audio = false;

    if ($lw) {
        if ($lw['mp3_library_id'] !== null) {
            $status    = 'existing_with_audio';
            $has_audio = true;
            $existing_with_audio++;
        } else {
            $status = 'existing_without_audio';
            $existing_without_audio++;
        }
    } else {
        $new_count++;
    }

    $words[] = [
        'index'             => $i,
        'expected_filename' => $expected,
        'arabic_text'       => $arabic,
        'status'            => $status,
        'has_audio'         => $has_audio,
    ];
}

echo json_encode([
    'status'  => 'success',
    'words'   => $words,
    'summary' => [
        'total'                => count($words),
        'new'                  => $new_count,
        'existing_with_audio'  => $existing_with_audio,
        'existing_without_audio' => $existing_without_audio,
        'needs_audio'          => $new_count + $existing_without_audio,
    ],
]);

} catch (Throwable $e) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Fejl: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')',
    ]);
}
