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

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$org = (int)$_SESSION['organisation'];

if ($id < 1) {
    echo json_encode(['status' => 'error', 'message' => 'Ugyldigt id']);
    exit;
}

$cat = word_library_get_category($db, $id, $org);
if (!$cat) {
    echo json_encode(['status' => 'error', 'message' => 'Kategori ikke fundet']);
    exit;
}

$db->where('category_id', $id);
$db->delete('category_words');

$db->where('id', $id);
$db->where('organisation_id', $org);
$ok = $db->delete('word_categories');

echo json_encode(['status' => $ok ? 'success' : 'error', 'message' => $ok ? 'Kategori slettet' : $db->getLastError()]);
