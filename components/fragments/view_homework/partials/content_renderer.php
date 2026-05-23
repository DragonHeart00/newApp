<?php
/**
 * view_homework main content renderer partial.
 *
 * Loops over $homework_content and renders ayah view, page view,
 * letter cards or generic homework text. Closes the mushaf-main-container
 * and surrounding wrappers.
 */
?>
            <!-- Clean container for Mushaf layout -->
            <div class="mushaf-main-container" style="position: relative;">
            
            <div class="col">
            <?php 
            //check if there is quran 
            $containsquran = false;
            foreach($homework_content as $content){

                //check if the string $content['text'] has the characters { } or PAGE: format
                if(strpos($content['text'], '{') !== false || strpos($content['text'], 'PAGE:') !== false){
            //found quran
                    $containsquran = true;
                    break;
                }else{
                    //no quran found
                }
            }
            
            if($containsquran){
                ?>
                            <div class="col" style="text-align: center;">
                            <!-- Intention reminder instead of Bismillah -->
                            <div style="padding: 15px; background: linear-gradient(135deg, #f8f9fa, #e9ecef); border-radius: 12px; border-left: 4px solid #28a745; margin: 10px 0;">
                                <p style="margin: 0; color: #2c5530; font-size: 16px; font-weight: 600; text-align: center;">
                                    Start med din niyyah (intention), og sig først istiʿādhah og derefter basmala, før du begynder din recitation 📖.
                                </p>
                            </div>
                            </div>
                <!-- Clean content container -->
                <div class="homework-content-container" style="margin-top: 30px;">
                <?php
            }else{ ?>
<style> .explanatory-box{display:none;} </style>
<!-- Clean content container for non-Quran content -->
<div class="homework-content-container" style="margin-top: 30px;">

            <?php

            } 
            
            ?>
            
                    <?php 
                   // d($recitations['recitations_1']);
                    
                    // First, collect all ayah-based content entries and group them together
                    $allAyahs = [];
                    $nonAyahContent = [];
                    
                    foreach($homework_content as $content) {
                        // Check if this is ayah-based content
                        if(strpos($content['text'], '{') !== false || strpos($content['text'], ':') !== false) {
                            // Skip PAGE: based content
                            if(strpos($content['text'], 'PAGE:') !== 0) {
                                // This is ayah-based content - collect the ayahs
                                $qurantext = $content['text'];
                                $qurantext = str_replace(["{", "}"], "", $qurantext);
                                
                                // Check if it's comma-separated or single
                                if(strpos($qurantext, ',') !== false) {
                                    $ayahs = explode(',', $qurantext);
                                    foreach($ayahs as $ayah) {
                                        $allAyahs[] = trim($ayah);
                                    }
                                } else {
                                    $allAyahs[] = trim($qurantext);
                                }
                            }
                        }
                    }
                    
                    // Remove duplicates and sort ayahs
                    $allAyahs = array_unique($allAyahs);
                    
                    // Now process content normally but skip individual ayah entries if we collected them
                    $ayahsDisplayed = false;
                    
                    foreach($homework_content as $content){

                        $audiofilename = $content['audio_file'];
                        
                        // Check if content uses mp3_library (new system)
                        if (isset($content['uses_mp3_library']) && $content['uses_mp3_library'] == 1 && !empty($content['mp3_library_id'])) {
                            // NEW: Get audio from mp3_library database
                            $audioFullPath = "serve_mp3.php?id=" . $content['mp3_library_id'];
                            $audiopath = ""; // Not used for mp3_library
                        } else {
                            // OLD: Get audio from filesystem (legacy support)
                        $audiopath = "uploads/lektie/". $_SESSION['organisation']."/". $_SESSION['course'] . "/". $content['id'] ."/";
                        //check if the file has an extension or not
                        if(strpos($audiofilename, '.') === false){
                            //find the file in the folder without knowing the extension
                            $files = glob($audiopath . $audiofilename . ".*");
                            if(count($files) > 0){
                                $audiofilename = basename($files[0]);
                            }else{
                                $audiofilename = $audiofilename . ".mp3";
                            }
                            }
                            $audioFullPath = $audiopath . $audiofilename;
                        }


                        //check if the string $content['text'] has the characters { }

                        if(strpos($content['text'], '{') !== false || strpos($content['text'], ':') !== false){

                            // Handle different text formats
                            if(strpos($content['text'], 'PAGE:') === 0) {
                                // Page-based content - show actual Quran text (full width)
                                $pageRange = str_replace('PAGE:', '', $content['text']);
                                $pages = explode('-', $pageRange);
                                $startPage = (int)$pages[0];
                                $endPage = isset($pages[1]) ? (int)$pages[1] : $startPage;
                                
                                // Controls toolbar (Qari, Play, Zoom) - compact and at top
                                echo "<div style='display: flex; gap: 10px; align-items: center; justify-content: center; flex-wrap: wrap; padding: 15px; background: rgba(212,175,55,0.05); border-bottom: 1px solid rgba(212,175,55,0.2); margin-bottom: 20px;'>";
                                
                                // Qari selector for students
                                    if(!is_admin()) {
                                echo "<div style='display: flex; align-items: center; gap: 8px;'>";
                                    echo "<label for='qariSelect' style='color: #6c757d; font-size: 13px; margin: 0;'>Qari:</label>";
                                    echo "<select id='qariSelect' onchange='updateQari(this.value)' style='padding: 5px 10px; border: 1px solid #dee2e6; border-radius: 6px; background: white; color: #2c5530; font-size: 13px; cursor: pointer;'>";
                                    
                                    // Must match recitations_content.php + getUpdatedAudioUrl() (same IDs as qariSelectAyah)
                                    echo "<option value='1' " . ($homework['recitation_id'] == 1 ? 'selected' : '') . ">Abdul Basit (Mujawwad)</option>";
                                    echo "<option value='2' " . ($homework['recitation_id'] == 2 ? 'selected' : '') . ">Abdul Basit (Murattal)</option>";
                                    echo "<option value='3' " . ($homework['recitation_id'] == 3 ? 'selected' : '') . ">Abdur-Rahman As-Sudais</option>";
                                    echo "<option value='4' " . ($homework['recitation_id'] == 4 ? 'selected' : '') . ">Abu Bakr Al-Shatri</option>";
                                    echo "<option value='5' " . ($homework['recitation_id'] == 5 ? 'selected' : '') . ">Hani Ar-Rifai</option>";
                                    echo "<option value='6' " . ($homework['recitation_id'] == 6 ? 'selected' : '') . ">Mahmoud Khalil Al-Husary</option>";
                                    echo "<option value='7' " . ($homework['recitation_id'] == 7 ? 'selected' : '') . ">Mishary Rashid Alafasy</option>";
                                    echo "<option value='8' " . ($homework['recitation_id'] == 8 ? 'selected' : '') . ">Mohamed Siddiq Al-Minshawi (Mujawwad)</option>";
                                    echo "<option value='9' " . ($homework['recitation_id'] == 9 ? 'selected' : '') . ">Mohamed Siddiq Al-Minshawi (Murattal)</option>";
                                    echo "<option value='10' " . ($homework['recitation_id'] == 10 ? 'selected' : '') . ">Sa'ud Ash-Shuraym</option>";
                                    echo "<option value='11' " . ($homework['recitation_id'] == 11 ? 'selected' : '') . ">Mohamed Al-Tablawi</option>";
                                    echo "<option value='12' " . ($homework['recitation_id'] == 12 ? 'selected' : '') . ">Mahmoud Khalil Al-Husary (Muallim)</option>";
                                        
                                        echo "</select>";
                                        echo "</div>";
                                    }
                                
                                // Play button
                                echo '<button class="btn" onclick="playWholePage(' . json_encode(range($startPage, $endPage)) . ')" style="background: linear-gradient(145deg, #d4af37, #b8941f); border: 1px solid #9d7c1a; color: white; font-size: 12px; padding: 6px 15px; border-radius: 15px; font-weight: 600; box-shadow: 0 2px 6px rgba(212,175,55,0.3);">';
                                echo "<i class='fas fa-play me-1'></i>Afspil";
                                echo "</button>";
                                
                                // Zoom controls
                                echo "<div style='display: flex; gap: 5px; align-items: center; background: rgba(212,175,55,0.1); padding: 4px 10px; border-radius: 12px; border: 1px solid rgba(212,175,55,0.3);'>";
                                echo '<button onclick="zoomOut()" style="background: #6c757d; border: none; color: white; font-size: 11px; padding: 5px 8px; border-radius: 8px; cursor: pointer;">';
                                echo "<i class=\"fas fa-search-minus\"></i>";
                                echo "</button>";
                                echo "<span id='zoomLevel' style='color: #d4af37; font-size: 11px; font-weight: 600; min-width: 35px; text-align: center;'>100%</span>";
                                echo '<button onclick="zoomIn()" style="background: #6c757d; border: none; color: white; font-size: 11px; padding: 5px 8px; border-radius: 8px; cursor: pointer;">';
                                echo "<i class=\"fas fa-search-plus\"></i>";
                                echo "</button>";
                                echo "</div>";
                                
                                echo "</div>"; // End controls toolbar
                                
                                // Get all ayahs for the page range (single query) + grouped by page
                                $allAyahsByPage = getAyahsForPageRangeGrouped($startPage, $endPage);
                                $allAyahs = [];
                                for ($currentPage = $startPage; $currentPage <= $endPage; $currentPage++) {
                                    if (!empty($allAyahsByPage[$currentPage])) {
                                        $allAyahs = array_merge($allAyahs, $allAyahsByPage[$currentPage]);
                                    }
                                }
                                
                                
                                
                                if (!empty($allAyahs)) {
                                    // Traditional Quran text layout - full width, no extra containers
                                    echo "<div class='mushaf-text-area' style='
                                        text-align: justify;
                                        direction: rtl;
                                        line-height: 2.8;
                                        padding: 25px 15px;
                                        background: transparent;
                                        position: relative;
                                        word-spacing: -0.05em;
                                        width: 100%;
                                        box-sizing: border-box;
                                    '>";
                                    
                                    // Group by page for proper organization
                                    for ($currentPage = $startPage; $currentPage <= $endPage; $currentPage++) {
                                        $pageAyahs = $allAyahsByPage[$currentPage] ?? [];
                                        
                                        
                                        if (!empty($pageAyahs)) {
                                            // Page number in traditional style (if multiple pages)
                                            if ($endPage != $startPage) {
                                                echo "<div class='page-number' style='
                                                    text-align: center;
                                                    margin: 25px 0;
                                                    font-family: \"Amiri Quran\", serif;
                                                    font-size: 16px;
                                                    font-weight: 600;
                                                    color: #d4af37;
                                                    border-bottom: 1px solid rgba(212,175,55,0.3);
                                                    padding-bottom: 10px;
                                                '>— {$currentPage} —</div>";
                                            }
                                            
                                            foreach ($pageAyahs as $ayahKey) {
                                                // Use same method as ayah-based homework for consistent formatting
                                                if($ios){
                                                    $qurantext = get_verse_by_key_standard($quran_uthmani, $ayahKey);
                                                }else{
                                                    $qurantext = get_verse_by_key($quran_uthmani_tajweed, $ayahKey);
                                                }
                                                
                                                $qurantext = get_tanzil_quran_by_key($ayahKey);
                                                $quranmp3url = get_quran_mp3_full_url($recitations, $homework['recitation_id'], $ayahKey);
                                                
                                                
                                                // Display ayah inline for Mushaf-style layout
                                                echo "<span class='amiri-quran-regular homework_text page-ayah mushaf-ayah quran-font-adjustable page-ayah-span' data-audio='$quranmp3url' data-ayah='$ayahKey' onclick='playMushafAyahAudio(this);'>";
                                                echo $qurantext;
                                                echo "</span>";
                                                
                                                // Add traditional ayah logo after each ayah in page-based display
                                                $ayahNumber = explode(':', $ayahKey)[1];
                                                echo " <span class='ayah-logo-inline ayah-number-marker'>";
                                                echo "<span class='ayah-number-inner'></span>";
                                                echo "<span class='ayah-number-text'>" . $ayahNumber . "</span>";
                                                echo "</span> "; // Space after ayah marker
                                            }
                                        }
                                    }
                                    
                                    echo "</div>"; // End mushaf-text-area
                                } else {
                                    echo "<div class='alert alert-warning' style='margin: 20px;'>لا توجد بيانات للصفحة {$startPage}" . ($endPage != $startPage ? "-{$endPage}" : "") . "</div>";
                                }
                                
                                echo "</div>";
                                
                            } else {
                                // Ayah-based content - only display once for ALL collected ayahs
                                if (!$ayahsDisplayed && count($allAyahs) > 0) {
                                    $ayahs = $allAyahs;
                                $ayahCount = count($ayahs);
                                    $ayahsDisplayed = true; // Mark as displayed so we don't show again
                                
                                // Parse and group ayahs into ranges
                                $ranges = [];
                                $currentRange = null;
                                
                                foreach($ayahs as $ayah) {
                                    $ayah = trim($ayah);
                                    if($ayah) {
                                        $quran_ayah = str_replace(["{", "}"], "", $ayah);
                                        $parts = explode(':', $quran_ayah);
                                        $surah = (int)$parts[0];
                                        $ayahNum = (int)$parts[1];
                                        
                                        if (!$currentRange || 
                                            $currentRange['surah'] != $surah || 
                                            $ayahNum != $currentRange['end_ayah'] + 1) {
                                            // Start new range
                                            if ($currentRange) {
                                                $ranges[] = $currentRange;
                                            }
                                            $currentRange = [
                                                'surah' => $surah,
                                                'start_ayah' => $ayahNum,
                                                'end_ayah' => $ayahNum,
                                                'ayahs' => [$quran_ayah]
                                            ];
                                        } else {
                                            // Extend current range
                                            $currentRange['end_ayah'] = $ayahNum;
                                            $currentRange['ayahs'][] = $quran_ayah;
                                        }
                                    }
                                }
                                if ($currentRange) {
                                    $ranges[] = $currentRange;
                                }
                                
                                // Display all collected ayahs together - Optimized compact layout
                                echo "<div class='multiple-ayahs-container' style='width: 100%; padding: 8px; background: transparent; border-radius: 4px; margin: 5px 0;'>";
                                
                                    // Global controls at the top (Qari selector + Zoom)
                                    echo "<div style='display: flex; gap: 12px; align-items: center; justify-content: center; flex-wrap: wrap; width: 100%; margin-bottom: 12px; padding: 10px; background: white; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,0.08);'>";

                                    // Qari selector for ayah-based view (students only)
                                    if(!is_admin()) {
                                        echo "<div style='display: flex; align-items: center; gap: 8px;'>";
                                        echo "<label for='qariSelectAyah' style='color: #6c757d; font-size: 13px; margin: 0; font-weight: 500;'>Vælg Qari:</label>";
                                        echo "<select id='qariSelectAyah' onchange='updateQari(this.value)' style='padding: 6px 12px; border: 1px solid #dee2e6; border-radius: 6px; background: white; color: #2c5530; font-size: 13px; cursor: pointer; transition: all 0.2s ease;'>";
                                        // Add Qari options
                                        echo "<option value='1' " . ($homework['recitation_id'] == 1 ? 'selected' : '') . ">Abdul Basit (Mujawwad)</option>";
                                        echo "<option value='2' " . ($homework['recitation_id'] == 2 ? 'selected' : '') . ">Abdul Basit (Murattal)</option>";
                                        echo "<option value='3' " . ($homework['recitation_id'] == 3 ? 'selected' : '') . ">Abdur-Rahman As-Sudais</option>";
                                        echo "<option value='4' " . ($homework['recitation_id'] == 4 ? 'selected' : '') . ">Abu Bakr Al-Shatri</option>";
                                        echo "<option value='5' " . ($homework['recitation_id'] == 5 ? 'selected' : '') . ">Hani Ar-Rifai</option>";
                                        echo "<option value='6' " . ($homework['recitation_id'] == 6 ? 'selected' : '') . ">Mahmoud Khalil Al-Husary</option>";
                                        echo "<option value='7' " . ($homework['recitation_id'] == 7 ? 'selected' : '') . ">Mishary Rashid Alafasy</option>";
                                        echo "<option value='8' " . ($homework['recitation_id'] == 8 ? 'selected' : '') . ">Mohamed Siddiq Al-Minshawi (Mujawwad)</option>";
                                        echo "<option value='9' " . ($homework['recitation_id'] == 9 ? 'selected' : '') . ">Mohamed Siddiq Al-Minshawi (Murattal)</option>";
                                        echo "<option value='10' " . ($homework['recitation_id'] == 10 ? 'selected' : '') . ">Sa'ud Ash-Shuraym</option>";
                                        echo "<option value='11' " . ($homework['recitation_id'] == 11 ? 'selected' : '') . ">Mohamed Al-Tablawi</option>";
                                        echo "<option value='12' " . ($homework['recitation_id'] == 12 ? 'selected' : '') . ">Mahmoud Khalil Al-Husary (Muallim)</option>";
                                        echo "</select>";
                                    echo "</div>";
                                    }
                                    
                                    // Zoom controls
                                    echo "<div style='display: flex; gap: 5px; align-items: center; background: rgba(40,167,69,0.1); padding: 6px 10px; border-radius: 12px; border: 1px solid rgba(40,167,69,0.3);'>";
                                    echo "<button onclick='zoomOut()' style='
                                        background: linear-gradient(145deg, #6c757d, #5a6268);
                                        border: 1px solid #495057;
                                        color: white;
                                        font-size: 11px;
                                        padding: 5px 10px;
                                        border-radius: 8px;
                                        font-weight: 600;
                                        transition: all 0.2s ease;
                                        cursor: pointer;
                                    ' onmouseover='this.style.transform=\"scale(1.05)\"; this.style.boxShadow=\"0 2px 4px rgba(0,0,0,0.2)\";' onmouseout='this.style.transform=\"scale(1)\"; this.style.boxShadow=\"none\";'>";
                                    echo "<i class=\"fas fa-search-minus\"></i>";
                                    echo "</button>";
                                    
                                    echo "<span id='zoomLevelAyah' style='color: #28a745; font-size: 11px; font-weight: 600; min-width: 35px; text-align: center;'>100%</span>";
                                    
                                    echo "<button onclick='zoomIn()' style='
                                        background: linear-gradient(145deg, #6c757d, #5a6268);
                                        border: 1px solid #495057;
                                        color: white;
                                        font-size: 11px;
                                        padding: 5px 10px;
                                        border-radius: 8px;
                                        font-weight: 600;
                                        transition: all 0.2s ease;
                                        cursor: pointer;
                                    ' onmouseover='this.style.transform=\"scale(1.05)\"; this.style.boxShadow=\"0 2px 4px rgba(0,0,0,0.2)\";' onmouseout='this.style.transform=\"scale(1)\"; this.style.boxShadow=\"none\";'>";
                                    echo "<i class=\"fas fa-search-plus\"></i>";
                                    echo "</button>";
                                    
                                    echo "</div>"; // end zoom controls
                                    echo "</div>"; // end global controls
                                
                                foreach($ranges as $range) {
                                    // Create range display text
                                    if ($range['start_ayah'] == $range['end_ayah']) {
                                        $rangeText = $range['surah'] . ":" . $range['start_ayah'];
                                    } else {
                                        $rangeText = $range['surah'] . ":" . $range['start_ayah'] . "-" . $range['end_ayah'];
                                    }
                                    
                                    echo "<div class='ayah-range-container' style='width: 100%; margin-bottom: 15px; padding: 12px; background: white; border-radius: 6px; border-left: 3px solid #28a745; box-shadow: 0 1px 3px rgba(0,0,0,0.06);'>";
                                    
                                    // Range header (just title and audio hint) - More compact
                                    echo "<div class='range-header' style='margin-bottom: 10px;'>";
                                    echo "<div class='range-title' style='font-size: 14px; font-weight: 600; color: #28a745; margin-bottom: 4px;'>";
                                    echo "📖 " . $rangeText . " (" . count($range['ayahs']) . " ayah" . (count($range['ayahs']) > 1 ? 's' : '') . ")";
                                    echo "</div>";
                                    
                                    echo "<div class='audio-hint' style='font-size: 11px; color: #6c757d; font-style: italic;'>";
                                    echo "🎵 Klik på ayah for at afspille";
                                    echo "</div>";
                                    echo "</div>";
                                    
                                    // Loop through ayahs directly (no extra container needed)
                                    foreach($range['ayahs'] as $index => $quran_ayah) {
                                        if($ios){
                                            $qurantext = get_verse_by_key_standard($quran_uthmani, $quran_ayah);
                                        }else{
                                            $qurantext = get_verse_by_key($quran_uthmani_tajweed, $quran_ayah);
                                        }

                                        $qurantext = get_tanzil_quran_by_key($quran_ayah);
                                        $quranmp3url = get_quran_mp3_full_url($recitations, $homework['recitation_id'], $quran_ayah);
                                        
                                        // Get homework metadata - brug deadline i stedet for due_date
                                        $due_date = $homework['due_date'] ?? $homework['deadline'] ?? null;
                                        $homework_date = $due_date ? date('Y-m-d', strtotime($due_date)) : date('Y-m-d');
                                        $homework_status = isset($homework['status']) ? $homework['status'] : 'pending';
                                        $student_id = isset($homework['student_id']) ? $homework['student_id'] : '';
                                        $chapter = explode(':', $quran_ayah)[0];
                                        
                                        // Individual ayah container - Compact design, less padding
                                        echo "<div class='single-verse-container' 
                                            data-date='{$homework_date}'
                                            data-status='{$homework_status}'
                                            data-student='{$student_id}'
                                            data-chapter='{$chapter}'
                                            data-audio='$quranmp3url'
                                            data-ayah='$quran_ayah'
                                            style='margin-bottom: 8px; padding: 10px; background: transparent; border: none; border-bottom: 1px solid #f0f0f0; border-radius: 3px; cursor: pointer; transition: all 0.2s ease;'
                                            onmouseover='this.style.background=\"#f8fffe\"; this.style.transform=\"translateX(-4px)\";'
                                            onmouseout='this.style.background=\"transparent\"; this.style.transform=\"translateX(0)\";'
                                            onclick='toggleAyahPlayback(this);'
                                            title='🎵 Klik for at afspille/pause denne ayah'>";
                                            
                                        // Hidden info spans for JavaScript
                                        echo "<span class='date-info' style='display: none;'>{$homework_date}</span>";
                                        echo "<span class='status-info' style='display: none;'>{$homework_status}</span>";
                                        echo "<span class='student-info' style='display: none;'>{$student_id}</span>";
                                        echo "<span class='chapter-info' style='display: none;'>{$chapter}</span>";
                                        
                                        // Display Surah:Ayah info in top left corner - Smaller and more compact
                                        echo "<div style='font-size: 11px; color: #999; margin-bottom: 5px; font-weight: 500;'>";
                                        echo "Surah:Ayah - " . $quran_ayah;
                                        echo "</div>";
                                        
                                        // Arabic text - clean and minimal design, optimized spacing
                                        echo "<div class='verse-text' style='text-align: right;'>";
                                        echo "<span class='amiri-quran-regular homework_text ayah-verse' data-audio='$quranmp3url' data-ayah='$quran_ayah' style='font-size: 28px; word-spacing: 0; letter-spacing: 0; display: block; line-height: 1.7; position: relative;'>";
                                        echo $qurantext;
                                        echo "</span>";
                                        echo "</div>";
                                        
                                        echo "</div>"; // End single-verse-container
                                    }
                                    
                                    echo "</div>"; // End ayah-range-container
                                }
                                
                                echo "</div>"; // End multiple-ayahs-container
                                
                            } else {
                                    // Skip this ayah content - already displayed
                                    continue;
                                }
                            }

                            }else{
                        // Non-Quran content (Excel uploaded content - letters/words)
                        // $audioFullPath is already set above based on mp3_library or filesystem
                        
                        // Check if we're starting a new homework (first content item)
                        static $contentOutputStarted = false;

                        if (!$contentOutputStarted) {
                            // Add container for all content
                            echo "<div class='excel-homework-container' style='width: 100%; padding: 20px; background: white; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin: 20px 0;'>";
                            
                            // Header with instructions (NO Qari selector - manual audio files)
                            echo "<div style='text-align: center; margin-bottom: 30px; padding: 20px; background: linear-gradient(135deg, #f8f9fa, #e9ecef); border-radius: 10px; border-left: 4px solid #28a745;'>";
                            echo "<h4 style='color: #2c5530; margin-bottom: 10px; font-weight: 600;'>";
                            echo "<i class='fas fa-book-open' style='color: #28a745; margin-right: 10px;'></i>";
                            echo $homework['homework_name'];
                            echo "</h4>";
                            echo "<p style='color: #6c757d; font-size: 14px; margin: 0;'>";
                            echo "🎵 Klik på hvert bogstav/ord for at høre udtalen";
                            echo "</p>";
                            echo "</div>";
                            
                            // Ord-bibliotek grid: kun flex_width (1–5 kolonner); 0 = standard 4 kolonner
                            $flexW = isset($homework['flex_width']) ? (int)$homework['flex_width'] : 0;
                            $gridCols = ($flexW >= 1 && $flexW <= 5) ? $flexW : 4;
                            
                            echo "<div class='letters-grid' style='--wl-cols: " . (int)$gridCols . "; display: grid; grid-template-columns: repeat(" . (int)$gridCols . ", 1fr); gap: 15px; padding: 10px;'>";
                            
                            $contentOutputStarted = true;
                        }
                        
                        // Individual letter/word card
                        echo "<div class='letter-card' data-audio='{$audioFullPath}' style='background: linear-gradient(135deg, #ffffff, #f8f9fa); border: 2px solid #e9ecef; border-radius: 12px; padding: 25px 15px; text-align: center; cursor: pointer; transition: all 0.3s ease; position: relative; box-shadow: 0 2px 4px rgba(0,0,0,0.05);' onclick='playLetterAudio(\"{$audioFullPath}\", this);' onmouseover='this.style.transform=\"translateY(-5px)\"; this.style.borderColor=\"#28a745\"; this.style.boxShadow=\"0 6px 12px rgba(40,167,69,0.2)\";' onmouseout='if(!this.classList.contains(\"playing\")) { this.style.transform=\"translateY(0)\"; this.style.borderColor=\"#e9ecef\"; this.style.boxShadow=\"0 2px 4px rgba(0,0,0,0.05)\"; }'>";
                            
                        // Audio icon indicator
                        echo "<div style='position: absolute; top: 8px; right: 8px; color: #28a745; font-size: 14px; opacity: 0.7;'>";
                        echo "<i class='fas fa-volume-up'></i>";
                            echo "</div>";
                            
                        // Arabic text (large and centered)
                        echo "<div class='amiri-quran-regular' style='font-size: 48px; color: #2c3e50; margin: 10px 0; font-weight: 500;'>";
                        echo $content['text'];
                            echo "</div>";
                            
                        // Audio filename as hint (optional)
                        echo "<div style='font-size: 10px; color: #adb5bd; margin-top: 5px;'>";
                        echo htmlspecialchars($audiofilename);
                            echo "</div>";
                        
                        echo "</div>"; // end letter-card
                        
                        // Check if this is the last content item
                        static $totalContent = null;
                        static $processedContent = 0;
                        
                        if ($totalContent === null) {
                            $totalContent = count($homework_content);
                        }
                        
                        $processedContent++;
                        
                        if ($processedContent >= $totalContent) {
                            echo "</div>"; // end letters-grid
                            echo "</div>"; // end excel-homework-container
                            
                            // Reset static variables for next homework
                            $contentOutputStarted = false;
                            $totalContent = null;
                            $processedContent = 0;
                        }
                        }



                        //$targetDirectory = "uploads/lektie/". $_SESSION['organisation']."/". $_SESSION['course'] . "/". $id ."/"; // Set the upload directory

                    }
                    ?>
                </div>
                    <div class="audio-controls" style="visibility:hidden">
                        <!-- Existing buttons -->
                        <button id="btnPlay" class="btn btn-info btn-lg m-2">
                            <i class="fas fa-play"></i> <span class="audio-controls-span">Afspil </span>
                        </button>
                        <!-- New Play Button -->
                        <button id="btnPause" class="btn btn-primary btn-lg m-2">
                            <i class="fas fa-pause"></i> <span class="audio-controls-span">Pause </span>
                        </button>
                        <button id="btnStop" class="btn btn-danger btn-lg m-2">
                            <i class="fas fa-stop"></i> <span class="audio-controls-span">Stop </span>
                        </button>
                        <button id="btnSpeedDown" class="btn btn-warning btn-lg m-2">
                            <i class="fas fa-backward"></i> <span class="audio-controls-span">Langsom 0.5x </span>
                        </button>
                        <button id="btnNormalSpeed" class="btn btn-success btn-lg m-2">
                            <i class="fas fa-forward"></i> <span class="audio-controls-span">Normal 1x </span>
                        </button>
                        <!-- Visual Timer -->
                        <div id="ayahPlayerAudioTimer" class="text-lg m-2">0:00</div>
                    </div>


                    
            </div>
            <div class="row">
                <div class="col">

                </div>
             <?php if($homework['tajweed'] !== 0 && $ios == false){ ?>
                <div class="row">
                <div class="col">

                <div class="explanatory-box">
        <tajweed class="color-box ham_wasl">■</tajweed>
        <div class="description">Hamzatul Wasl</div>
    </div>
    <div class="explanatory-box">
        <tajweed class="color-box slnt">■</tajweed>
        <div class="description">Stum<br><br></div>
    </div>
    <div class="explanatory-box">
        <tajweed class="color-box laam_shamsiyah">■</tajweed>
        <div class="description">Laam Shamsiyah</div>
    </div>
    <div class="explanatory-box">
        <tajweed class="color-box madda_normal">■</tajweed>
        <div class="description">Madda Normal</div>
    </div>
    <div class="explanatory-box">
        <tajweed class="color-box madda_permissible">■</tajweed>
        <div class="description">Madda Tilladt</div>
    </div>
    <div class="explanatory-box">
        <tajweed class="color-box madda_necessary">■</tajweed>
        <div class="description">Madda Nødvendig</div>
    </div>
                <div class="explanatory-box">
        <tajweed class="color-box madda_obligatory">■</tajweed>
        <div class="description">Madda Obligatorisk</div>
    </div><div class="explanatory-box">
        <tajweed class="color-box qalaqah">■</tajweed>
        <div class="description">Qalaqah <br> </div>
    </div><div class="explanatory-box">
        <tajweed class="color-box ghunnah">■</tajweed>
        
    <div class="description">Ghunnah<br><br></div></div></div>

<div class="col">
    
    
    <div class="explanatory-box">
        <tajweed class="color-box ikhafa_shafawi">■</tajweed>
        
    <div class="description">Ikhafa Shafawi<br></div></div>
    <div class="explanatory-box">
        <tajweed class="color-box ikhafa">■</tajweed>
        
    <div class="description">Ikhafa <br> </div></div>
    <div class="explanatory-box">
        <tajweed class="color-box iqlab">■</tajweed>
        
    <div class="description">Iqlab  <br> </div></div>
    <div class="explanatory-box">
        <tajweed class="color-box idgham_shafawi">■</tajweed>
        
    <div class="description">Idgham Shafawi</div></div>
    <div class="explanatory-box">
        <tajweed class="color-box idgham_ghunnah">■</tajweed>
        
    <div class="description">Idgham m. Ghunnah</div></div>
    <div class="explanatory-box">
        <tajweed class="color-box idgham_wo_ghunnah">■</tajweed>
        
    <div class="description">Idgham u. Ghunnah</div></div>
    <div class="explanatory-box">
        <tajweed class="color-box idgham_mutajanisayn">■</tajweed>
        
    <div class="description">Idgham Mutajanisayn</div></div>
    <div class="explanatory-box">
        <tajweed class="color-box idgham_mutaqaribayn">■</tajweed>
        
    <div class="description">Idgham Mutaqaribayn</div></div>
    


                </div>
            </div> <?php } ?>
            </div>
        </div>
    </div>
    <audio id="audioPlayback" controls style="display:none;"></audio>
