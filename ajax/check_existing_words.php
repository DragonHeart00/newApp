<?php
require_once('../config.php');

header('Content-Type: application/json');

// Check admin access
if(!is_admin()){
    echo json_encode(['status' => 'error', 'message' => 'Du har ikke adgang til denne side']);
    exit;
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['words'])) {
        echo json_encode(['status' => 'error', 'message' => 'Ingen ord data modtaget']);
        exit;
    }
    
    $words = $input['words'];
    $homework_id = $input['homework_id'] ?? $_SESSION['current_homework_id'] ?? null;
    
    $result = [];
    $mp3_usage = []; // Track MP3 filename usage within this batch
    $existing_mp3_usage = []; // Track existing MP3 usage in database
    
    // First, get all existing MP3 files and their associated Arabic texts
    $existing_mp3s = $db->get('homework_content', null, 'audio_file, text');
    foreach ($existing_mp3s as $existing) {
        if (!empty($existing['audio_file'])) {
            if (!isset($existing_mp3_usage[$existing['audio_file']])) {
                $existing_mp3_usage[$existing['audio_file']] = [];
            }
            $existing_mp3_usage[$existing['audio_file']][] = $existing['text'];
        }
    }
    
    foreach ($words as $word) {
        $arabic_text = $word['c2'] ?? $word['arabic_text'] ?? '';
        $mp3_filename = $word['c1'] ?? $word['mp3_filename'] ?? '';
        
        if (empty($arabic_text) || empty($mp3_filename)) {
            continue;
        }
        
        // Check if word exists in homework_content table
        $existing_word = $db->where('text', $arabic_text)
                           ->where('audio_file', $mp3_filename)
                           ->getOne('homework_content');
        
        // Check if audio file exists in mp3_library table (organisation-specific)
        // Try exact match first
        $db->where('organisation_id', $_SESSION['organisation']);
        $db->where('filename', $mp3_filename);
        $mp3_in_library = $db->getOne('mp3_library', 'id, filename');
        
        // If not found, try alternative extensions (.mp3 <-> .m4a)
        if (!$mp3_in_library) {
            $base_name = pathinfo($mp3_filename, PATHINFO_FILENAME);
            $extension = strtolower(pathinfo($mp3_filename, PATHINFO_EXTENSION));
            
            // Try opposite extension
            $alternative_ext = ($extension === 'mp3') ? 'm4a' : 'mp3';
            $alternative_filename = $base_name . '.' . $alternative_ext;
            
            $db->where('organisation_id', $_SESSION['organisation']);
            $db->where('filename', $alternative_filename);
            $mp3_in_library = $db->getOne('mp3_library', 'id, filename');
        }
        
        // Audio exists if it's in library (with any extension)
        $audio_exists = ($mp3_in_library !== null);
        
        // Check for duplicate MP3 usage within this batch
        if (isset($mp3_usage[$mp3_filename])) {
            $mp3_usage[$mp3_filename][] = $arabic_text;
        } else {
            $mp3_usage[$mp3_filename] = [$arabic_text];
        }
        
        // Determine status
        if ($existing_word && $audio_exists) {
            $status = 'exists';
        } elseif (!$audio_exists) {
            $status = 'missing_mp3';
        } else {
            $status = 'new';
        }
        
        // Check for conflicts with existing database entries
        $conflict_with_existing = false;
        $conflicting_texts = [];
        
        if (isset($existing_mp3_usage[$mp3_filename])) {
            $existing_texts = $existing_mp3_usage[$mp3_filename];
            // Check if this Arabic text is different from existing ones
            if (!in_array($arabic_text, $existing_texts)) {
                $conflict_with_existing = true;
                $conflicting_texts = $existing_texts;
            }
        }
        
        // Check if this MP3 is used for multiple different Arabic texts in this batch
        $duplicate_mp3_in_batch = count($mp3_usage[$mp3_filename]) > 1;
        
        $result[] = [
            'arabic_text' => $arabic_text,
            'mp3_filename' => $mp3_filename,
            'status' => $status,
            'existing_word_id' => $existing_word ? $existing_word['id'] : null,
            'duplicate_mp3' => $duplicate_mp3_in_batch,
            'conflict_with_existing' => $conflict_with_existing,
            'mp3_used_for' => $mp3_usage[$mp3_filename],
            'conflicting_existing_texts' => $conflicting_texts
        ];
    }
    
    // Count duplicates and conflicts
    $duplicate_mp3_count = count(array_filter($result, function($w) { return $w['duplicate_mp3']; }));
    $conflict_with_existing_count = count(array_filter($result, function($w) { return $w['conflict_with_existing']; }));
    
    echo json_encode([
        'status' => 'success',
        'words' => $result,
        'total_count' => count($result),
        'exists_count' => count(array_filter($result, function($w) { return $w['status'] === 'exists'; })),
        'missing_mp3_count' => count(array_filter($result, function($w) { return $w['status'] === 'missing_mp3'; })),
        'new_count' => count(array_filter($result, function($w) { return $w['status'] === 'new'; })),
        'duplicate_mp3_count' => $duplicate_mp3_count,
        'conflict_with_existing_count' => $conflict_with_existing_count
    ]);
    
} catch (Exception $e) {
    error_log("Error in check_existing_words.php: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Der skete en fejl: ' . $e->getMessage()]);
}
?>
