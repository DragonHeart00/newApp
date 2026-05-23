<?php
/**
 * view_homework bootstrap.
 *
 * Handles auth gate, browser detection, includes for Quran/recitations data,
 * and loads the data the rest of the components need:
 *   $homework, $homework_id, $homework_content, $feedbacks,
 *   $homework_approved, $existing_response,
 *   $koran_student_submission_audio_url, $koran_student_response_id,
 *   $ios, $Browser, $useragent, $result.
 */

// Debug: Check if fragment is being loaded
echo "<!-- Debug: view_homework fragment loaded -->";

// Check if user is logged in and has required session variables - removed course requirement
if (!isset($_SESSION['userid']) || !isset($_SESSION['organisation'])) {
    header('Location: login.php');
    exit;
}

// Check useragent to see if it is a webkit based browser or iOS
$ios = preg_match('/(iPad|iPhone|iPod)/i', $_SERVER['HTTP_USER_AGENT']);

include 'includes/BrowserDetection.php';
$Browser = new foroco\BrowserDetection();
$useragent = $_SERVER['HTTP_USER_AGENT'];
$result = $Browser->getAll($useragent);
$ios = false;
if ($result['browser_name'] == 'Safari' || $result['os_family'] == 'macintosh') {
    $ios = true;
}

if ($ios) {
    include 'includes/quran_uthmani.php';
} else {
    include 'includes/quran_uthmani_tajweed.php';
}

include 'includes/recitations_content.php';

$homework_id = $_GET['id'];
$homework = get_homework($homework_id);

// Get feedbacks for this homework and student (for use in modals)
$feedbacks = [];
if (is_student()) {
    $feedbacks = get_feedbacks_homeworkid_studentid_unknownteacher($homework_id, $_SESSION['userid']);
}

// Check if student has already submitted and if it's approved (for students only)
$homework_approved = false;
$existing_response = null;
if (is_student()) {
    $existing_response = get_homework_response_latest($homework_id, $_SESSION['userid']);
    if ($existing_response && $existing_response['passed'] == 1) {
        $homework_approved = true;
    }
}
$koran_student_submission_audio_url = null;
$koran_student_response_id = null;
if (is_student() && !$homework_approved && $existing_response && !empty($existing_response['audio_file'])) {
    $koran_student_submission_audio_url = koran_assignment_audio_url_for_response_id((int) $existing_response['id']);
    $koran_student_response_id = (int) $existing_response['id'];
}

$homework_content = get_homework_content($homework_id);
$homework_content = homework_content_apply_alphabetical_sort_for_letter_homework($homework_content);

$homework_response = null;
if (is_student()) {
    $homework_response = get_homework_response_latest($homework_id, $_SESSION['userid']);
}

$afleveringshistorik = [];
if ($homework_response) {
    $afleveringshistorik = get_student_responses_homeworkid($homework_id);
}
