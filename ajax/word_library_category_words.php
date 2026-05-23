<?php
ob_start();
require_once('../config.php');
ob_clean();
header('Content-Type: application/json; charset=utf-8');

function wl_cw_raw($db, $sql, $params = []) {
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

try {
    if (!isset($_SESSION['userid']) || !is_admin()) { echo json_encode(['status'=>'error','message'=>'Ingen adgang']); exit; }
    if (!isset($_SESSION['organisation'])) { echo json_encode(['status'=>'error','message'=>'Organisation ikke sat']); exit; }

    $categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
    $org = (int)$_SESSION['organisation'];

    if ($categoryId < 1) { echo json_encode(['status'=>'error','message'=>'Mangler category_id']); exit; }

    $catRows = wl_cw_raw($db, "SELECT * FROM word_categories WHERE id = ? AND organisation_id = ? LIMIT 1", [$categoryId, $org]);
    if (empty($catRows)) { echo json_encode(['status'=>'error','message'=>'Kategori ikke fundet']); exit; }
    $cat = $catRows[0];

    $rows = wl_cw_raw($db, "SELECT lw.id, lw.arabic_text, lw.expected_filename, lw.mp3_library_id, cw.sort_order FROM category_words cw INNER JOIN library_words lw ON lw.id = cw.library_word_id WHERE cw.category_id = ? AND lw.organisation_id = ? ORDER BY cw.sort_order ASC, lw.id ASC", [$categoryId, $org]);

    $words = [];
    foreach ($rows as $r) {
        $words[] = [
            'id' => (int)$r['id'],
            'arabic_text' => $r['arabic_text'],
            'expected_filename' => $r['expected_filename'],
            'mp3_library_id' => $r['mp3_library_id'] !== null ? (int)$r['mp3_library_id'] : null,
            'has_audio' => $r['mp3_library_id'] !== null,
            'sort_order' => (int)$r['sort_order'],
        ];
    }

    echo json_encode(['status'=>'success','category'=>['id'=>(int)$cat['id'],'name'=>$cat['name'],'description'=>$cat['description']],'words'=>$words]);

} catch (Throwable $e) {
    echo json_encode(['status'=>'error','message'=>'Fejl: '.$e->getMessage()]);
}
