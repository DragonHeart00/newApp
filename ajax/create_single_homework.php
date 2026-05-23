<?php
/**
 * Opret enkeltlektie (JSON). Samme felter som sidste kendt gode commit + sikre stier (dirname).
 */

function homework_create_json_out(array $data): void {
    $flags = JSON_UNESCAPED_UNICODE;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
    }
    $s = json_encode($data, $flags);
    if ($s === false) {
        $s = '{"status":"error","message":"Kunne ikke lave JSON-svar (tegnsæt)."}';
    }
    echo $s;
}

ob_start();
try {
    require_once dirname(__DIR__) . '/config.php';
} catch (Throwable $e) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    error_log('create_single_homework require config: ' . $e->getMessage());
    homework_create_json_out(['status' => 'error', 'message' => 'Serverkonfiguration fejlede.']);
    exit;
}

// Som HEAD: ryd buffer fra includes, behold aktiv output buffering til JSON
ob_clean();
header('Content-Type: application/json; charset=utf-8');

try {
    if (!is_admin()) {
        homework_create_json_out(['status' => 'error', 'message' => 'Du har ikke adgang til denne side']);
        exit;
    }

    if (!isset($_POST['submit_homework'])) {
        homework_create_json_out(['status' => 'error', 'message' => 'Ingen form data modtaget']);
        exit;
    }

    $homework_name = isset($_POST['homework_name']) ? (string)$_POST['homework_name'] : '';
    $description = isset($_POST['description']) ? (string)$_POST['description'] : '';
    $recitation_id = isset($_POST['recitation_id']) ? $_POST['recitation_id'] : '';

    if ($homework_name === '') {
        homework_create_json_out(['status' => 'error', 'message' => 'Titel er påkrævet']);
        exit;
    }
    if ($recitation_id === '' || $recitation_id === null) {
        homework_create_json_out(['status' => 'error', 'message' => 'Vælg qari (recitation)']);
        exit;
    }

    $flex_width = isset($_POST['flex_width']) ? (int)$_POST['flex_width'] : 0;
    if ($flex_width < 0 || $flex_width > 5) {
        $flex_width = 0;
    }

    $data = [
        'homework_name'   => $homework_name,
        'short_desc'      => $description,
        'rtl'             => isset($_POST['homework_rtl']) ? 1 : 0,
        'tajweed'         => isset($_POST['homework_tajweed']) ? 1 : 0,
        'course_id'       => $_SESSION['course'] ?? 0,
        'organisation_id' => $_SESSION['organisation'] ?? 0,
        'recitation_id'   => $recitation_id,
        'flex_width'      => $flex_width,
    ];

    if (isset($_POST['start_date']) && $_POST['start_date'] !== '') {
        $data['start_date'] = $_POST['start_date'] . ' 00:00:00';
    }
    if (isset($_POST['deadline']) && $_POST['deadline'] !== '') {
        $data['deadline'] = $_POST['deadline'] . ' 23:59:59';
    }

    $data['display_id'] = 1;
    $data['status'] = 1;

    $homework_id = $db->insert('homework', $data);

    if ($homework_id) {
        $_SESSION['current_homework_id'] = $homework_id;

        if (isset($_POST['homework_text']) && is_array($_POST['homework_text'])) {
            foreach ($_POST['homework_text'] as $index => $text) {
                if (!empty($text)) {
                    $audio = isset($_FILES['homework_audio']['name'][$index])
                        ? $_FILES['homework_audio']['name'][$index]
                        : '';

                    $content_data = [
                        'homework_id'   => $homework_id,
                        'content_order' => $index,
                        'text'          => $text,
                        'audio_file'    => $audio,
                        'multiple'      => 0,
                        'type'          => 0,
                    ];

                    $content_id = $db->insert('homework_content', $content_data);

                    if ($content_id && isset($_FILES['homework_audio']['tmp_name'][$index]) && !empty($_FILES['homework_audio']['tmp_name'][$index])) {
                        $targetDirectory = dirname(__DIR__) . '/uploads/lektie/' . $_SESSION['organisation'] . '/' . $_SESSION['course'] . '/' . $content_id . '/';
                        $tempFile = $_FILES['homework_audio']['tmp_name'][$index];
                        $targetFile = $targetDirectory . basename($audio);

                        if (!is_dir($targetDirectory)) {
                            mkdir($targetDirectory, 0755, true);
                        }

                        move_uploaded_file($tempFile, $targetFile);
                    }
                }
            }
        }

        homework_create_json_out([
            'status' => 'success',
            'message' => 'Lektie oprettet med succes!',
            'homework_id' => $homework_id,
        ]);
        exit;
    }

    error_log('Failed to create single assignment: ' . $db->getLastError());
    homework_create_json_out([
        'status' => 'error',
        'message' => 'Fejl ved oprettelse af lektie: ' . $db->getLastError(),
    ]);
    exit;
} catch (Throwable $e) {
    error_log('create_single_homework: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    homework_create_json_out([
        'status' => 'error',
        'message' => 'Der opstod en serverfejl. Prøv igen eller kontakt support.',
    ]);
    exit;
}
