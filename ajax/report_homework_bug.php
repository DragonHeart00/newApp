<?php
declare(strict_types=1);

require_once('../config.php');

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['userid'])) {
    echo json_encode(['success' => false, 'message' => 'Session er udløbet. Log ind igen.']);
    exit;
}

if (!isset($_SESSION['organisation'])) {
    echo json_encode(['success' => false, 'message' => 'Ugyldig session.']);
    exit;
}

if (!is_student()) {
    echo json_encode(['success' => false, 'message' => 'Adgang nægtet.']);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Ugyldig metode.']);
    exit;
}

$raw = file_get_contents('php://input');
if ($raw === false || strlen($raw) > 200000) {
    echo json_encode(['success' => false, 'message' => 'Rapporten er for stor.']);
    exit;
}

$input = json_decode($raw, true);
if (!is_array($input)) {
    echo json_encode(['success' => false, 'message' => 'Ugyldig JSON.']);
    exit;
}

$homeworkId = isset($input['homework_id']) ? (int) $input['homework_id'] : 0;
if ($homeworkId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Mangler lektie-id.']);
    exit;
}

$message = isset($input['message']) ? trim((string) $input['message']) : '';
if ($message === '') {
    echo json_encode(['success' => false, 'message' => 'Beskeden må ikke være tom.']);
    exit;
}
if (mb_strlen($message, 'UTF-8') > 4000) {
    echo json_encode(['success' => false, 'message' => 'Beskeden er for lang.']);
    exit;
}

$client = isset($input['client']) && is_array($input['client']) ? $input['client'] : [];

global $db;
$db->where('id', $homeworkId);
$homeworkRow = $db->getOne('homework');
if (!$homeworkRow) {
    echo json_encode(['success' => false, 'message' => 'Lektien findes ikke.']);
    exit;
}

if ((int) ($homeworkRow['organisation_id'] ?? 0) !== (int) $_SESSION['organisation']) {
    echo json_encode(['success' => false, 'message' => 'Ingen adgang til denne lektie.']);
    exit;
}

$student = get_student((int) $_SESSION['userid']);
$sessionCourseSet = isset($_SESSION['course']) && $_SESSION['course'] !== '' && $_SESSION['course'] !== null;
$effectiveCourseId = $sessionCourseSet ? (int) $_SESSION['course'] : ($student ? (int) ($student['course'] ?? 0) : 0);

if ($effectiveCourseId > 0 && (int) ($homeworkRow['course_id'] ?? 0) !== $effectiveCourseId) {
    echo json_encode(['success' => false, 'message' => 'Lektien hører ikke til dit aktuelle kursus.']);
    exit;
}

$consoleBuffer = [];
if (!empty($client['consoleBuffer']) && is_array($client['consoleBuffer'])) {
    $consoleBuffer = array_slice($client['consoleBuffer'], -300);
}

$clientForLog = $client;
$clientForLog['consoleBuffer'] = $consoleBuffer;
unset($clientForLog['cookies'], $clientForLog['storage']);

$studentResponseIdClient = isset($clientForLog['studentResponseId']) ? (int) $clientForLog['studentResponseId'] : null;
$studentResponseServer = null;
$res = $db->rawQuery(
    'SELECT id FROM homework_student_response WHERE homework_id = ? AND student_id = ? LIMIT 1',
    [$homeworkId, (int) $_SESSION['userid']]
);
if ($res && isset($res[0]['id'])) {
    $studentResponseServer = (int) $res[0]['id'];
}

$extraPayload = [
    'homework_id' => $homeworkId,
    'student_message' => mb_substr($message, 0, 8000),
    'client_snapshot' => $clientForLog,
    'student_response_id_server' => $studentResponseServer,
    'student_response_id_client' => $studentResponseIdClient,
];

$jsonDump = json_encode($extraPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($jsonDump !== false && strlen($jsonDump) > 150000) {
    $extraPayload['client_snapshot']['consoleBuffer'] = array_slice($consoleBuffer, -80);
    $extraPayload['_truncated'] = true;
}

koran_app_log('student_bug_report', 'Student submitted bug report', $extraPayload);

echo json_encode([
    'success' => true,
    'message' => 'Tak — vi har modtaget din rapport.',
]);
