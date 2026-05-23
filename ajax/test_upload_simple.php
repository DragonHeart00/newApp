<?php
// Simple test to check if config.php works
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

echo "Before config\n";
require_once('../config.php');
echo "After config\n";

echo json_encode([
    'status' => 'test',
    'session_userid' => isset($_SESSION['userid']) ? $_SESSION['userid'] : 'not set',
    'session_organisation' => isset($_SESSION['organisation']) ? $_SESSION['organisation'] : 'not set',
    'db_available' => isset($db) ? 'yes' : 'no'
]);
