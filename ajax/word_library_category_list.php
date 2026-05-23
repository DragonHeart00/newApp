<?php
ob_start();
require_once('../config.php');

ob_clean();
header('Content-Type: application/json; charset=utf-8');

function wl_list_raw($db, $sql, $params = []) {
    $conn = $db->mysqli();
    $stmt = $conn->prepare($sql);
    if (!$stmt) return [];
    if ($params) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result) { $stmt->close(); return []; }
    $rows = [];
    while ($row = $result->fetch_assoc()) $rows[] = $row;
    $result->free();
    $stmt->close();
    return $rows;
}

function wl_list_table_exists($db, $table) {
    $conn = $db->mysqli();
    $res = $conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($table) . "'");
    $exists = ($res && $res->num_rows > 0);
    if ($res) $res->free();
    return $exists;
}

try {

if (!isset($_SESSION['userid']) || !is_admin()) {
    echo json_encode(['status' => 'error', 'message' => 'Ingen adgang']);
    exit;
}

if (!isset($_SESSION['organisation'])) {
    echo json_encode(['status' => 'error', 'message' => 'Organisation ikke sat']);
    exit;
}

if (!wl_list_table_exists($db, 'word_categories')) {
    echo json_encode(['status' => 'error', 'message' => 'Ord-bibliotek er ikke installeret. Kør setup_word_library.sql.']);
    exit;
}

$org = (int)$_SESSION['organisation'];

$sql = "SELECT wc.id, wc.name, wc.description, wc.sort_order, wc.created_at, (SELECT COUNT(*) FROM category_words cw WHERE cw.category_id = wc.id) AS word_count, (SELECT COUNT(*) FROM category_words cw INNER JOIN library_words lw ON lw.id = cw.library_word_id WHERE cw.category_id = wc.id AND lw.mp3_library_id IS NOT NULL) AS with_audio FROM word_categories wc WHERE wc.organisation_id = ? ORDER BY wc.sort_order ASC, wc.name ASC";

$rows = wl_list_raw($db, $sql, [$org]);

$out = [];
foreach ($rows as $r) {
    $wc = (int)$r['word_count'];
    $wa = (int)$r['with_audio'];
    $out[] = [
        'id'            => (int)$r['id'],
        'name'          => $r['name'],
        'description'   => $r['description'],
        'sort_order'    => (int)$r['sort_order'],
        'word_count'    => $wc,
        'with_audio'    => $wa,
        'missing_audio' => max(0, $wc - $wa),
        'created_at'    => $r['created_at'],
    ];
}

echo json_encode(['status' => 'success', 'categories' => $out]);

} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => 'Fejl: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')']);
}
