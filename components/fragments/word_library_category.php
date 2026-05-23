<?php
if (!is_admin()) {
    echo '<div class="container py-4"><div class="alert alert-danger">Ingen adgang.</div></div>';
    return;
}
require_once __DIR__ . '/../../includes/word_library_lib.php';
$tablesOk = word_library_tables_exist($db);
$categoryId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$org = isset($_SESSION['organisation']) ? (int)$_SESSION['organisation'] : 0;
$category = null;
if ($tablesOk && $categoryId > 0 && $org) {
    $category = word_library_get_category($db, $categoryId, $org);
}
?>
<div class="container py-4" style="max-width: 1000px;">
    <?php if (!$tablesOk): ?>
        <div class="alert alert-warning">Kør <code>setup_word_library.sql</code> først.</div>
    <?php elseif (!$category): ?>
        <div class="alert alert-danger">Kategori ikke fundet. <a href="index.php?page=word_library">Tilbage</a></div>
    <?php else: ?>

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php?page=word_library">Ord-bibliotek</a></li>
            <li class="breadcrumb-item active"><?php echo htmlspecialchars($category['name']); ?></li>
        </ol>
    </nav>

    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
        <h1 class="h4 mb-0"><?php echo htmlspecialchars($category['name']); ?></h1>
        <button type="button" class="btn btn-outline-danger btn-sm" id="btnDeleteWordCategory">
            <i class="fas fa-trash-alt me-1"></i> Slet kategori
        </button>
    </div>
    <p class="small text-muted mb-3">Gælder hele organisationen — alle lærere med adgang deler denne kategori.</p>
    <?php if (!empty($category['description'])): ?>
        <p class="text-muted"><?php echo nl2br(htmlspecialchars($category['description'])); ?></p>
    <?php endif; ?>

    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <h2 class="h6">Importér Excel</h2>
            <p class="small text-muted mb-2">Kolonne A = lydfilnavn (fx 10D2.mp3), kolonne B = arabisk tekst.</p>
            <form id="formExcel" class="row g-2 align-items-end">
                <input type="hidden" name="category_id" value="<?php echo (int)$categoryId; ?>">
                <div class="col-md-8">
                    <input type="file" class="form-control" name="excelFile" accept=".xlsx,.csv,.xls" required>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-success w-100" id="btnExcel">
                        <i class="fas fa-file-excel me-1"></i> Upload og importér
                    </button>
                </div>
            </form>
            <div id="excelResult" class="small mt-2"></div>
        </div>
    </div>

    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <h2 class="h6">Upload lydfiler</h2>
            <p class="small text-muted mb-2">Filnavne skal matche ordene i kategorien (kolonne A i Excel).</p>
            <form id="formAudio" class="row g-2 align-items-end">
                <input type="hidden" name="category_id" value="<?php echo (int)$categoryId; ?>">
                <div class="col-md-8">
                    <input type="file" class="form-control" name="audio_files[]" multiple accept=".mp3,.wav,.m4a">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100" id="btnAudio">
                        <i class="fas fa-volume-up me-1"></i> Upload lyd
                    </button>
                </div>
            </form>
            <div id="audioResult" class="small mt-2"></div>
        </div>
    </div>

    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 mb-0">Tilføj eksisterende ord fra biblioteket</h2>
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalAddWords">Vælg ord…</button>
            </div>
            <p class="small text-muted mb-0">Ord der allerede findes i organisationens bibliotek kan tilføjes uden ny Excel.</p>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <h2 class="h6 mb-3">Ord i kategorien</h2>
            <div id="wordsTableWrap"><p class="text-muted">Indlæser…</p></div>
        </div>
    </div>

    <div class="modal fade" id="modalAddWords" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tilføj ord</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="search" class="form-control mb-3" id="addWordsSearch" placeholder="Søg arabisk eller filnavn…">
                    <div id="addWordsList" style="max-height: 360px; overflow: auto;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Luk</button>
                    <button type="button" class="btn btn-primary" id="btnConfirmAddWords">Tilføj valgte</button>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function() {
    const CATEGORY_ID = <?php echo (int)$categoryId; ?>;
    const CATEGORY_NAME = <?php echo json_encode($category['name'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    let addWordsSelected = new Set();

    function escapeHtml(s) {
        const d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    }

    function loadWords() {
        fetch('ajax/word_library_category_words.php?category_id=' + CATEGORY_ID)
            .then(r => r.json())
            .then(data => {
                const wrap = document.getElementById('wordsTableWrap');
                if (data.status !== 'success') {
                    wrap.innerHTML = '<p class="text-danger">' + (data.message || 'Fejl') + '</p>';
                    return;
                }
                if (!data.words.length) {
                    wrap.innerHTML = '<p class="text-muted">Ingen ord endnu. Importér Excel eller tilføj fra biblioteket.</p>';
                    return;
                }
                let html = '<div class="table-responsive"><table class="table table-sm table-bordered align-middle"><thead><tr><th>#</th><th>Arabisk</th><th>Lydfil</th><th>Lyd</th><th></th></tr></thead><tbody>';
                data.words.forEach((w, i) => {
                    const aud = w.has_audio ? '<span class="text-success">Ja</span>' : '<span class="text-warning">Nej</span>';
                    html += '<tr><td>' + (i+1) + '</td><td dir="rtl" style="font-size:1.25rem">' + escapeHtml(w.arabic_text) + '</td><td><code>' + escapeHtml(w.expected_filename) + '</code></td><td>' + aud + '</td><td><button type="button" class="btn btn-sm btn-outline-danger btn-remove-word" data-id="' + w.id + '">Fjern</button></td></tr>';
                });
                html += '</tbody></table></div>';
                wrap.innerHTML = html;
                wrap.querySelectorAll('.btn-remove-word').forEach(btn => {
                    btn.addEventListener('click', function() {
                        if (!confirm('Fjern ordet fra denne kategori? (Ordet bliver i biblioteket.)')) return;
                        const fd = new FormData();
                        fd.append('category_id', CATEGORY_ID);
                        fd.append('library_word_id', this.getAttribute('data-id'));
                        fetch('ajax/word_library_remove_from_category.php', { method: 'POST', body: fd })
                            .then(r => r.json())
                            .then(() => { loadWords(); });
                    });
                });
            });
    }

    document.getElementById('formExcel').addEventListener('submit', function(e) {
        e.preventDefault();
        const fd = new FormData(this);
        const btn = document.getElementById('btnExcel');
        btn.disabled = true;
        document.getElementById('excelResult').textContent = 'Uploader…';
        fetch('ajax/word_library_import_excel.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                btn.disabled = false;
                const el = document.getElementById('excelResult');
                if (data.status === 'success') {
                    el.innerHTML = '<span class="text-success">' + (data.message || 'OK') + '</span> — ' + (data.rows || 0) + ' rækker, ' + (data.new_words || 0) + ' nye ord i biblioteket, ' + (data.rows_in_category || 0) + ' rækker knyttet til kategorien.';
                    if (data.errors && data.errors.length) el.innerHTML += '<br><span class="text-warning">' + data.errors.join('<br>') + '</span>';
                } else {
                    el.innerHTML = '<span class="text-danger">' + (data.message || 'Fejl') + '</span>';
                }
                loadWords();
            })
            .catch(() => { btn.disabled = false; document.getElementById('excelResult').textContent = 'Netværksfejl'; });
    });

    document.getElementById('formAudio').addEventListener('submit', function(e) {
        e.preventDefault();
        const fd = new FormData();
        fd.append('category_id', CATEGORY_ID);
        const inp = this.querySelector('input[type=file]');
        for (let i = 0; i < inp.files.length; i++) {
            fd.append('audio_files[]', inp.files[i]);
        }
        if (inp.files.length === 0) { alert('Vælg filer'); return; }
        const btn = document.getElementById('btnAudio');
        btn.disabled = true;
        document.getElementById('audioResult').textContent = 'Uploader…';
        fetch('ajax/word_library_upload_audio.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                btn.disabled = false;
                let html = '';
                if (data.matched > 0) html += '<span class="text-success">' + data.message + '</span>';
                else html += '<span class="text-danger">' + (data.message || 'Ingen match') + '</span>';
                if (data.errors && data.errors.length) html += '<br><small class="text-warning">' + data.errors.join('<br>') + '</small>';
                document.getElementById('audioResult').innerHTML = html;
                loadWords();
            })
            .catch(() => { btn.disabled = false; document.getElementById('audioResult').textContent = 'Netværksfejl'; });
    });

    function loadAddWordsList() {
        const q = document.getElementById('addWordsSearch').value.trim();
        fetch('ajax/word_library_all_words.php?exclude_category_id=' + CATEGORY_ID + '&q=' + encodeURIComponent(q))
            .then(r => r.json())
            .then(data => {
                const box = document.getElementById('addWordsList');
                if (data.status !== 'success') { box.innerHTML = '<p class="text-danger">Fejl</p>'; return; }
                if (!data.words.length) { box.innerHTML = '<p class="text-muted">Ingen ord at tilføje (eller alle er allerede i kategorien).</p>'; return; }
                box.innerHTML = data.words.map(w => {
                    const checked = addWordsSelected.has(w.id) ? 'checked' : '';
                    return '<label class="d-flex align-items-center gap-2 border rounded p-2 mb-1"><input type="checkbox" class="add-word-cb" data-id="' + w.id + '" ' + checked + '><span dir="rtl" style="font-size:1.2rem">' + escapeHtml(w.arabic_text) + '</span><code class="ms-auto small">' + escapeHtml(w.expected_filename) + '</code></label>';
                }).join('');
                box.querySelectorAll('.add-word-cb').forEach(cb => {
                    cb.addEventListener('change', function() {
                        const id = parseInt(this.getAttribute('data-id'), 10);
                        if (this.checked) addWordsSelected.add(id); else addWordsSelected.delete(id);
                    });
                });
            });
    }

    document.getElementById('addWordsSearch').addEventListener('input', function() {
        clearTimeout(window._addWordsT);
        window._addWordsT = setTimeout(loadAddWordsList, 300);
    });
    document.getElementById('modalAddWords').addEventListener('shown.bs.modal', function() {
        addWordsSelected = new Set();
        document.getElementById('addWordsSearch').value = '';
        loadAddWordsList();
    });
    document.getElementById('btnDeleteWordCategory').addEventListener('click', function() {
        var msg = 'Vil du slette kategorien «' + CATEGORY_NAME + '»?\n\n' +
            'Kategorien fjernes, og ordene kobles fra kategorien. Ord og lydfiler forbliver i organisationens bibliotek — intet slettes fra filarkivet.';
        if (!confirm(msg)) return;
        var fd = new FormData();
        fd.append('id', String(CATEGORY_ID));
        fetch('ajax/word_library_category_delete.php', { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.status === 'success') {
                    window.location.href = 'index.php?page=word_library';
                } else {
                    alert(data.message || 'Kunne ikke slette kategorien');
                }
            })
            .catch(function() { alert('Netværksfejl'); });
    });

    document.getElementById('btnConfirmAddWords').addEventListener('click', function() {
        const ids = Array.from(addWordsSelected);
        if (!ids.length) { alert('Vælg mindst ét ord'); return; }
        fetch('ajax/word_library_add_existing.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ category_id: CATEGORY_ID, word_ids: ids })
        })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    bootstrap.Modal.getInstance(document.getElementById('modalAddWords')).hide();
                    loadWords();
                } else {
                    alert(data.message || 'Fejl');
                }
            });
    });

    loadWords();
    })();
    </script>
    <?php endif; ?>
</div>
