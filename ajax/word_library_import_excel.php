<?php
require_once('../config.php');
require_once('../includes/excel_parse_helpers.php');
require_once('../includes/word_library_lib.php');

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
    echo json_encode(['status' => 'error', 'message' => 'Ord-bibliotek er ikke installeret. Kør setup_word_library.sql.']);
    exit;
}

$categoryId = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
$org = (int)$_SESSION['organisation'];

if ($categoryId < 1 || !isset($_FILES['excelFile'])) {
    echo json_encode(['status' => 'error', 'message' => 'Vælg kategori og Excel-fil']);
    exit;
}

$cat = word_library_get_category($db, $categoryId, $org);
if (!$cat) {
    echo json_encode(['status' => 'error', 'message' => 'Kategori ikke fundet']);
    exit;
}

$file = $_FILES['excelFile'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['status' => 'error', 'message' => 'Upload fejlede (kode ' . (int)$file['error'] . ')']);
    exit;
}

$allowed = [
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/octet-stream',
    'text/csv',
    'text/plain',
    'application/csv',
];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($file['type'], $allowed, true) && !in_array($ext, ['xlsx', 'csv', 'xls'], true)) {
    echo json_encode(['status' => 'error', 'message' => 'Filtype ikke tilladt. Brug .xlsx eller .csv']);
    exit;
}

$tmp = $file['tmp_name'];
$data = excel_parse_helpers_parse_any_path($tmp, $file['name'], $file['type']);

if (empty($data)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Kunne ikke læse filen. Kolonne A = lydfilnavn, kolonne B = arabisk tekst (som ved lektie-Excel).',
    ]);
    exit;
}

$imported = 0;
$linked = 0;
$errors = [];

foreach ($data as $i => $row) {
    $expected = $row['c1'];
    $arabic = $row['c2'];
    $mp3Id = word_library_resolve_mp3_library_id($db, $org, $expected);

    $db->where('organisation_id', $org);
    $db->where('expected_filename', $expected);
    $lw = $db->getOne('library_words');

    if ($lw) {
        $upd = ['arabic_text' => $arabic];
        if ($mp3Id) {
            $upd['mp3_library_id'] = $mp3Id;
        }
        $db->where('id', (int)$lw['id']);
        $db->update('library_words', $upd);
        $lwId = (int)$lw['id'];
    } else {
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
        $imported++;
    }

    $db->where('category_id', $categoryId);
    $db->where('library_word_id', $lwId);
    $cw = $db->getOne('category_words');

    if (!$cw) {
        $ok = $db->insert('category_words', [
            'category_id' => $categoryId,
            'library_word_id' => $lwId,
            'sort_order' => $i,
        ]);
        if ($ok !== false) {
            $linked++;
        }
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
    'rows' => count($data),
    'new_words' => $imported,
    'rows_in_category' => $linked,
    'errors' => $errors,
]);
