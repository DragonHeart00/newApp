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

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

$categoryId = isset($input['category_id']) ? (int)$input['category_id'] : 0;
$wordIds = isset($input['word_ids']) ? $input['word_ids'] : [];

if ($categoryId < 1 || !is_array($wordIds) || empty($wordIds)) {
    echo json_encode(['status' => 'error', 'message' => 'Angiv kategori og mindst ét ord-id']);
    exit;
}

$org = (int)$_SESSION['organisation'];
$cat = word_library_get_category($db, $categoryId, $org);
if (!$cat) {
    echo json_encode(['status' => 'error', 'message' => 'Kategori ikke fundet']);
    exit;
}

$db->where('category_id', $categoryId);
$maxSort = $db->getValue('category_words', 'MAX(sort_order)');
$sort = $maxSort !== null ? (int)$maxSort : -1;

$added = 0;
foreach ($wordIds as $wid) {
    $wid = (int)$wid;
    if ($wid < 1) {
        continue;
    }
    $db->where('id', $wid);
    $db->where('organisation_id', $org);
    $lw = $db->getOne('library_words');
    if (!$lw) {
        continue;
    }
    $db->where('category_id', $categoryId);
    $db->where('library_word_id', $wid);
    $exists = $db->getOne('category_words');
    if ($exists) {
        continue;
    }
    $sort++;
    $ok = $db->insert('category_words', [
        'category_id' => $categoryId,
        'library_word_id' => $wid,
        'sort_order' => $sort,
    ]);
    if ($ok) {
        $added++;
    }
}

echo json_encode(['status' => 'success', 'added' => $added]);
