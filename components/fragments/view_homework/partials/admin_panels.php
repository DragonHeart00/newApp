<?php
/**
 * view_homework admin panels partial.
 *
 * Opens the homework-content-card / .container wrappers and renders the
 * "tilfoej ord fra ord-biblioteket" admin tool when content is empty.
 */
?>
    <!-- Content Card -->
    <div class="homework-content-card" style="position: relative;">
        <div class="container">
            <!-- Admin: add words from library when content is empty -->
            <?php if(is_admin() && empty($homework_content)): ?>
            <div id="adminAddWordsPanel" style="background: #fff3cd; border: 2px dashed #ffc107; border-radius: 12px; padding: 24px; margin: 24px 0; text-align: center;">
                <h5 style="color: #856404; margin-bottom: 8px;"><i class="fas fa-exclamation-triangle me-2"></i>Ingen indhold i lektien</h5>
                <p style="color: #856404; margin-bottom: 16px;">Tilføj ord fra ord-biblioteket for at gøre lektien tilgængelig for elever.</p>
                <div class="d-flex gap-2 justify-content-center flex-wrap mb-3">
                    <select id="adminWlCatSelect" class="form-select" style="max-width: 280px;">
                        <option value="">Indlæser kategorier...</option>
                    </select>
                    <button type="button" class="btn btn-warning" onclick="adminLoadWlWords()">Indlæs ord</button>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-1" id="adminWlSelectAllRow" style="display:none!important;">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="adminWlToggleAllBtn">
                        <i class="fas fa-check-square me-1"></i>Vælg alle
                    </button>
                    <span id="adminWlSelectedCount" class="text-muted small"></span>
                </div>
                <style>
                .adm-wl-chip{display:inline-flex;flex-direction:column;align-items:center;justify-content:center;padding:10px 14px;margin:4px;border-radius:10px;cursor:pointer;user-select:none;border:2px solid #dee2e6;background:#f8f9fa;transition:all 0.15s ease;}
                .adm-wl-chip.selected{background:#2563eb!important;border-color:#2563eb!important;}
                .adm-wl-chip.selected span{color:#fff!important;}
                .adm-wl-chip[data-has-audio="1"]:hover:not(.selected){border-color:#93c5fd!important;background:#eff6ff!important;}
                .adm-wl-chip[data-has-audio="0"]{opacity:0.45;cursor:not-allowed;}
                </style>
                <div id="adminWlWordsBox" class="border rounded p-2 mb-3" style="max-height:240px;overflow:auto;display:none;flex-wrap:wrap;gap:4px;background:#f8f9fa;"></div>
                <button type="button" class="btn btn-success" id="adminSaveWlBtn" style="display: none;" onclick="adminSaveWlWords()">
                    <i class="fas fa-save me-1"></i>Gem valgte ord i lektien
                </button>
                <div id="adminWlResult" class="mt-2"></div>
            </div>
            <script>
            (function(){
                const catSel = document.getElementById('adminWlCatSelect');
                const wordsBox = document.getElementById('adminWlWordsBox');
                const saveBtn = document.getElementById('adminSaveWlBtn');
                const resultDiv = document.getElementById('adminWlResult');
                const selectAllRow = document.getElementById('adminWlSelectAllRow');
                const toggleAllBtn = document.getElementById('adminWlToggleAllBtn');
                const selCountEl = document.getElementById('adminWlSelectedCount');
                let _words = [];

                function updateAdminToggleBtn() {
                    const all = wordsBox.querySelectorAll('.adm-wl-chip[data-has-audio="1"]');
                    const sel = wordsBox.querySelectorAll('.adm-wl-chip[data-has-audio="1"].selected');
                    const allSelected = all.length > 0 && sel.length === all.length;
                    toggleAllBtn.innerHTML = allSelected
                        ? '<i class="fas fa-square me-1"></i>Fravælg alle'
                        : '<i class="fas fa-check-square me-1"></i>Vælg alle';
                    selCountEl.textContent = sel.length + ' / ' + all.length + ' valgt';
                }

                toggleAllBtn.addEventListener('click', function() {
                    const all = wordsBox.querySelectorAll('.adm-wl-chip[data-has-audio="1"]');
                    const sel = wordsBox.querySelectorAll('.adm-wl-chip[data-has-audio="1"].selected');
                    const shouldSelect = sel.length < all.length;
                    all.forEach(chip => chip.classList.toggle('selected', shouldSelect));
                    updateAdminToggleBtn();
                });

                wordsBox.addEventListener('click', function(e) {
                    const chip = e.target.closest('.adm-wl-chip[data-has-audio="1"]');
                    if (chip) { chip.classList.toggle('selected'); updateAdminToggleBtn(); }
                });

                fetch('ajax/word_library_category_list.php')
                    .then(r => r.json())
                    .then(data => {
                        if (data.status === 'success') {
                            catSel.innerHTML = '<option value="">Vælg kategori...</option>' +
                                data.categories.map(c => '<option value="' + c.id + '">' + c.name + ' (' + c.word_count + ' ord)</option>').join('');
                        } else {
                            catSel.innerHTML = '<option value="">(ingen kategorier)</option>';
                        }
                    }).catch(() => { catSel.innerHTML = '<option value="">(fejl ved indlæsning)</option>'; });

                window.adminLoadWlWords = function() {
                    const cid = catSel.value;
                    if (!cid) { alert('Vælg en kategori'); return; }
                    wordsBox.innerHTML = '<p class="text-muted">Indlæser...</p>';
                    wordsBox.style.display = 'flex';
                    saveBtn.style.display = 'none';
                    selectAllRow.style.setProperty('display', 'none', 'important');
                    fetch('ajax/word_library_category_words.php?category_id=' + encodeURIComponent(cid))
                        .then(r => r.json())
                        .then(data => {
                            if (data.status !== 'success') { wordsBox.innerHTML = '<p class="text-danger">' + (data.message || 'Fejl') + '</p>'; return; }
                            _words = data.words;
                            if (!_words.length) { wordsBox.innerHTML = '<p class="text-muted">Ingen ord i kategorien.</p>'; return; }
                            wordsBox.innerHTML = _words.map((w, i) => {
                                const hasAudio = w.has_audio ? '1' : '0';
                                const selClass = w.has_audio ? ' selected' : '';
                                const noAudioLabel = !w.has_audio ? '<span style="font-size:10px;color:#f59e0b;display:block;margin-top:2px;">mangler lyd</span>' : '';
                                return '<div class="adm-wl-chip' + selClass + '" data-idx="' + i + '" data-has-audio="' + hasAudio + '">'
                                    + '<span dir="rtl" style="font-size:1.4rem;font-family:\'Amiri Quran\',serif;">' + w.arabic_text + '</span>'
                                    + noAudioLabel
                                    + '</div>';
                            }).join('');
                            saveBtn.style.display = 'inline-block';
                            selectAllRow.style.removeProperty('display');
                            updateAdminToggleBtn();
                        }).catch(e => { wordsBox.innerHTML = '<p class="text-danger">Fejl: ' + e.message + '</p>'; });
                };

                window.adminSaveWlWords = function() {
                    const chips = wordsBox.querySelectorAll('.adm-wl-chip[data-has-audio="1"].selected');
                    if (!chips.length) { alert('Vælg mindst ét ord'); return; }
                    const picked = [];
                    chips.forEach(chip => {
                        const w = _words[parseInt(chip.dataset.idx, 10)];
                        if (w && w.has_audio) picked.push({
                            arabic_text: w.arabic_text,
                            mp3_filename: w.expected_filename,
                            mp3_library_id: w.mp3_library_id || null
                        });
                    });
                    if (!picked.length) { alert('Ingen af de valgte ord har lydfil'); return; }
                    saveBtn.disabled = true;
                    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Gemmer...';
                    fetch('ajax/save_excel_words.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ words: picked, homework_id: <?php echo (int)$homework_id; ?> })
                    })
                    .then(r => r.json())
                    .then(d => {
                        if (d.status === 'success') {
                            resultDiv.innerHTML = '<div class="alert alert-success">' + d.saved_count + ' ord gemt i lektien! Siden genindlæses...</div>';
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            resultDiv.innerHTML = '<div class="alert alert-danger">' + (d.message || 'Fejl') + (d.errors && d.errors.length ? '<br><small>' + d.errors.join('<br>') + '</small>' : '') + '</div>';
                            saveBtn.disabled = false;
                            saveBtn.innerHTML = '<i class="fas fa-save me-1"></i>Gem valgte ord i lektien';
                        }
                    }).catch(e => {
                        resultDiv.innerHTML = '<div class="alert alert-danger">Fejl: ' + e.message + '</div>';
                        saveBtn.disabled = false;
                        saveBtn.innerHTML = '<i class="fas fa-save me-1"></i>Gem valgte ord i lektien';
                    });
                };
            })();
            </script>
            <?php endif; ?>
