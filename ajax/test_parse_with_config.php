<?php
// Test with config
require_once('../config.php');

header('Content-Type: application/json');
echo json_encode([
    'status' => 'test', 
    'message' => 'Config loaded',
    'session_userid' => isset($_SESSION['userid']) ? $_SESSION['userid'] : 'not set',
    'session_org' => isset($_SESSION['organisation']) ? $_SESSION['organisation'] : 'not set'
]);
?>
