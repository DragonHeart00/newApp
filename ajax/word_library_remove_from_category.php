<?php
require_once('../config.php');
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
    echo json_encode(['status' => 'error', 'message' => 'Ord-bibliotek er ikke installeret.']);
    exit;
}

$categoryId = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
$libraryWordId = isset($_POST['library_word_id']) ? (int)$_POST['library_word_id'] : 0;
$org = (int)$_SESSION['organisation'];

if ($categoryId < 1 || $libraryWordId < 1) {
    echo json_encode(['status' => 'error', 'message' => 'Ugyldige id']);
    exit;
}

$cat = word_library_get_category($db, $categoryId, $org);
if (!$cat) {
    echo json_encode(['status' => 'error', 'message' => 'Kategori ikke fundet']);
    exit;
}

$db->where('id', $libraryWordId);
$db->where('organisation_id', $org);
$lw = $db->getOne('library_words');
if (!$lw) {
    echo json_encode(['status' => 'error', 'message' => 'Ord ikke fundet']);
    exit;
}

$db->where('category_id', $categoryId);
$db->where('library_word_id', $libraryWordId);
$ok = $db->delete('category_words');

echo json_encode(['status' => $ok ? 'success' : 'error', 'message' => $ok ? 'Fjernet fra kategori' : $db->getLastError()]);
