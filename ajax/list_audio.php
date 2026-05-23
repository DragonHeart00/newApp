<?php
$uploadDir = '../uploads/audio/';
$filesList = [];

if (is_dir($uploadDir)) {
    $files = scandir($uploadDir);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..') {
            $filesList[] = $file;
        }
    }
}

header('Content-Type: application/json');  
echo json_encode($filesList);
?>