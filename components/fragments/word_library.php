<?php
if (!is_admin()) {
    echo '<div class="container py-4"><div class="alert alert-danger">Ingen adgang.</div></div>';
    return;
}
require_once __DIR__ . '/../../includes/word_library_lib.php';
$tablesOk = word_library_tables_exist($db);
?>
<div class="container py-4" style="max-width: 960px;">
    <h1 class="h3 mb-2">Ord-bibliotek</h1>
    <p class="text-muted mb-3">Her opretter du kategorier, importerer Excel (kolonne A = lydfil, B = arabisk), uploader lydfiler og samler ord. Det er <strong>administration</strong> for din organisation — alle lærere deler det samme bibliotek.</p>
    <div class="alert alert-info py-2 small mb-4">
        Når ordene ligger her, vælger du dem under <strong>Opret enkelt lektion → Ord fra bibliotek</strong> i stedet for gammel Excel-upload til lektionen.
    </div>

    <?php if (!$tablesOk): ?>
        <div class="alert alert-warning">
            <strong>Database:</strong> Kør <code>setup_word_library.sql</code> i MySQL for at aktivere ord-biblioteket.
        </div>
    <?php else: ?>

    <div class="d-flex flex-wrap gap-2 mb-4">
        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalNewCategory">
            <i class="fas fa-folder-plus me-1"></i> Opret kategori
        </button>
    </div>

    <div id="categoryListMessage" class="mb-3"></div>
    <div id="categoryList" class="list-group shadow-sm">
        <p class="text-muted">Indlæser…</p>
    </div>

    <div class="modal fade" id="modalNewCategory" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ny kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Navn</label>
                        <input type="text" class="form-control" id="newCatName" required placeholder="Fx Niveau 2 – vokaler">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Beskrivelse (valgfri)</label>
                        <textarea class="form-control" id="newCatDesc" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuller</button>
                    <button type="button" class="btn btn-primary" id="btnSaveNewCategory">Opret</button>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function() {
    function escapeHtml(s) {
        const d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    }
    function loadCategories() {
        fetch('ajax/word_library_category_list.php')
            .then(r => r.json())
            .then(data => {
                const box = document.getElementById('categoryList');
                const msg = document.getElementById('categoryListMessage');
                msg.innerHTML = '';
                if (data.status !== 'success') {
                    box.innerHTML = '<p class="text-danger">' + (data.message || 'Fejl') + '</p>';
                    return;
                }
                if (!data.categories.length) {
                    box.innerHTML = '<p class="text-muted">Ingen kategorier endnu. Klik <strong>Opret kategori</strong>.</p>';
                    return;
                }
                box.innerHTML = data.categories.map(c => {
                    const miss = c.missing_audio > 0
                        ? '<span class="badge bg-warning text-dark ms-2">' + c.missing_audio + ' uden lyd</span>'
                        : '<span class="badge bg-success ms-2">Alle har lyd</span>';
                    return '<div class="list-group-item list-group-item-action d-flex align-items-center gap-2">' +
                        '<a href="index.php?page=word_library_category&id=' + c.id + '" class="flex-grow-1 text-decoration-none text-body">' +
                        '<div><strong>' + escapeHtml(c.name) + '</strong>' + miss +
                        '<div class="small text-muted">' + c.word_count + ' ord</div></div></a>' +
                        '<button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0 btn-delete-category-list" data-id="' + c.id + '" title="Slet kategori">' +
                        '<i class="fas fa-trash-alt"></i></button>' +
                        '<a href="index.php?page=word_library_category&id=' + c.id + '" class="text-muted flex-shrink-0" title="Åbn"><i class="fas fa-chevron-right"></i></a>' +
                        '</div>';
                }).join('');
            })
            .catch(() => {
                document.getElementById('categoryList').innerHTML = '<p class="text-danger">Netværksfejl</p>';
            });
    }
    document.getElementById('categoryList').addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-delete-category-list');
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();
        const id = btn.getAttribute('data-id');
        const msg = 'Slette denne kategori?\n\nKategorien fjernes, og ordene kobles fra kategorien. Ord og lydfiler forbliver i organisationens bibliotek — intet slettes fra filarkivet.';
        if (!confirm(msg)) return;
        const fd = new FormData();
        fd.append('id', id);
        fetch('ajax/word_library_category_delete.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    loadCategories();
                } else {
                    alert(data.message || 'Kunne ikke slette');
                }
            })
            .catch(() => alert('Netværksfejl'));
    });
    document.getElementById('btnSaveNewCategory').addEventListener('click', function() {
        const name = document.getElementById('newCatName').value.trim();
        if (!name) { alert('Angiv et navn'); return; }
        const fd = new FormData();
        fd.append('name', name);
        fd.append('description', document.getElementById('newCatDesc').value.trim());
        fetch('ajax/word_library_category_save.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success' && data.id) {
                    bootstrap.Modal.getInstance(document.getElementById('modalNewCategory')).hide();
                    window.location.href = 'index.php?page=word_library_category&id=' + data.id;
                } else {
                    alert(data.message || 'Kunne ikke oprette');
                }
            });
    });
    loadCategories();
    })();
    </script>
    <?php endif; ?>
</div>
