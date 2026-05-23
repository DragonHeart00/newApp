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
    echo json_encode(['status' => 'error', 'message' => 'Ord-bibliotek er ikke installeret. Kør setup_word_library.sql.']);
    exit;
}

$name = isset($_POST['name']) ? trim($_POST['name']) : '';
if ($name === '') {
    echo json_encode(['status' => 'error', 'message' => 'Angiv et navn']);
    exit;
}

$description = isset($_POST['description']) ? trim($_POST['description']) : '';
$sort_order = isset($_POST['sort_order']) ? (int)$_POST['sort_order'] : 0;
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$org = (int)$_SESSION['organisation'];

if ($id > 0) {
    $cat = word_library_get_category($db, $id, $org);
    if (!$cat) {
        echo json_encode(['status' => 'error', 'message' => 'Kategori ikke fundet']);
        exit;
    }
    $db->where('id', $id);
    $db->where('organisation_id', $org);
    $ok = $db->update('word_categories', [
        'name' => $name,
        'description' => $description === '' ? null : $description,
        'sort_order' => $sort_order,
    ]);
    echo json_encode(['status' => $ok ? 'success' : 'error', 'id' => $id, 'message' => $ok ? 'Gemt' : $db->getLastError()]);
    exit;
}

$newId = $db->insert('word_categories', [
    'organisation_id' => $org,
    'name' => $name,
    'description' => $description === '' ? null : $description,
    'sort_order' => $sort_order,
    'created_by' => $_SESSION['userid'],
]);

if ($newId !== false) {
    $idOut = is_numeric($newId) ? (int)$newId : (int)$db->getInsertId();
    echo json_encode(['status' => 'success', 'id' => $idOut, 'message' => 'Kategori oprettet']);
} else {
    echo json_encode(['status' => 'error', 'message' => $db->getLastError()]);
}
