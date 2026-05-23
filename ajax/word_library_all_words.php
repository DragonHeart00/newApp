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

$org = (int)$_SESSION['organisation'];
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$excludeCategoryId = isset($_GET['exclude_category_id']) ? (int)$_GET['exclude_category_id'] : 0;

$sql = "SELECT lw.id, lw.arabic_text, lw.expected_filename, lw.mp3_library_id
        FROM library_words lw
        WHERE lw.organisation_id = ? ";
$params = [$org];

if ($q !== '') {
    $sql .= " AND (lw.arabic_text LIKE ? OR lw.expected_filename LIKE ?) ";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}

if ($excludeCategoryId > 0) {
    $sql .= " AND lw.id NOT IN (
        SELECT cw.library_word_id FROM category_words cw WHERE cw.category_id = ?
    ) ";
    $params[] = $excludeCategoryId;
}

$sql .= " ORDER BY lw.expected_filename ASC LIMIT 500";

$rows = $db->rawQuery($sql, $params);

$words = [];
foreach ($rows as $r) {
    $words[] = [
        'id' => (int)$r['id'],
        'arabic_text' => $r['arabic_text'],
        'expected_filename' => $r['expected_filename'],
        'has_audio' => $r['mp3_library_id'] !== null,
    ];
}

echo json_encode(['status' => 'success', 'words' => $words]);
