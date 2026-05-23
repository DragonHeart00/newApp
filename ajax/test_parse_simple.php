<?php
// Ultra simple test - no config, no nothing
header('Content-Type: application/json');
echo json_encode(['status' => 'test', 'message' => 'Basic response works']);
?>
