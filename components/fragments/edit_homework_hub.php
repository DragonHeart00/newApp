<?php
/**
 * Fuldside redigering af lektie — enkelt eller gentagende gruppe (planlægning som schedule_repeating_homework).
 */
if (!is_admin()) {
    echo 'Du har ikke adgang';
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/../../includes/homework_content_type.php';

$homework_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($homework_id <= 0) {
    header('Location: index.php?page=teacher_homework');
    exit;
}

$hw_row = get_homework($homework_id);
if (!$hw_row || (int) $hw_row['organisation_id'] !== (int) $_SESSION['organisation']) {
    header('Location: index.php?page=teacher_homework');
    exit;
}

$updated_flash = '';

// Enkeltlektie — gem metadata (traditionelt POST fra hub)
if (empty($hw_row['repeating_group_id']) && isset($_POST['submit_single_metadata'])) {
    $deadline = ($_POST['deadline'] ?? '') . ' 23:59:59';
    $start_date = ($_POST['start_date'] ?? '') . ' 00:00:00';
    $data = [
        'homework_name' => $_POST['homework_name'] ?? '',
        'short_desc' => $_POST['description'] ?? '',
        'rtl' => !empty($_POST['homework_rtl']) ? 1 : 0,
        'tajweed' => !empty($_POST['homework_tajweed']) ? 1 : 0,
        'course_id' => $_SESSION['course'],
        'organisation_id' => $_SESSION['organisation'],
        'deadline' => $deadline,
        'start_date' => $start_date,
        'recitation_id' => $_POST['recitation_id'] ?? '',
        'flex_width' => (int) ($_POST['flex_width'] ?? 0),
    ];
    $db->where('organisation_id', $_SESSION['organisation']);
    $db->where('id', $homework_id);
    if ($db->update('homework', $data)) {
        $updated_flash = 'Lektien er opdateret.';
        $hw_row = get_homework($homework_id);
    }
}

require __DIR__ . '/../../includes/recitations.php';

$is_group = !empty($hw_row['repeating_group_id']);
$group_rows = [];
$lessons_payload = [];

if ($is_group) {
    $group_rows = homework_load_repeating_group_rows($hw_row['repeating_group_id'], (int) $_SESSION['organisation']);
    foreach ($group_rows as $i => $g) {
        $content_rows = get_homework_content($g['id']);
        $mainText = isset($content_rows[0]['text']) ? $content_rows[0]['text'] : '';
        $lessons_payload[] = [
            'homework_id' => (int) $g['id'],
            'text' => $mainText,
            'start_date' => substr($g['start_date'], 0, 10),
            'deadline' => substr($g['deadline'], 0, 10),
            'has_submissions' => homework_lesson_has_submissions($g['id']),
            'response_count' => homework_count_student_responses($g['id']),
            'lesson' => $i + 1,
        ];
    }
    $base_name = homework_repeating_extract_group_base_name($group_rows[0]['homework_name'] ?? '');
    $template = $group_rows[0];
    $series_first_text = isset($lessons_payload[0]['text']) ? (string) $lessons_payload[0]['text'] : '';
    $series_content_mode = homework_detect_content_type($series_first_text);
    $surahs_for_hub = [];
    if ($series_content_mode === 'quran') {
        $surah_json_path = __DIR__ . '/../../includes/surah_info.json';
        if (is_readable($surah_json_path)) {
            $sj = json_decode((string) file_get_contents($surah_json_path), true);
            if (is_array($sj) && !empty($sj['surahs']) && is_array($sj['surahs'])) {
                $surahs_for_hub = $sj['surahs'];
            }
        }
    }
} else {
    $primary_type = homework_detect_primary_type(get_homework_content($homework_id));
    $deadline_plain = explode(' ', $hw_row['deadline'])[0];
    $start_plain = explode(' ', $hw_row['start_date'])[0];
}
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
@import url('../assets/css/theme-colors.css');
.koran-hub-schedule-card { animation: koranSlide 0.4s ease-out; border-radius: 16px; }
@keyframes koranSlide { from { opacity:0; transform: translateY(12px);} to { opacity:1; transform:none;} }
.koran-hub-day-btn { width: 44px; height: 44px; border-radius: 50%; font-weight: 600; }
</style>

<div class="schedule-container teacher-theme py-4">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h2 class="mb-0"><i class="fas fa-edit text-primary me-2"></i>Rediger lektie</h2>
            <a href="index.php?page=teacher_homework" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Tilbage til lektier</a>
        </div>

        <?php if ($updated_flash !== '') { ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($updated_flash); ?></div>
        <?php } ?>

        <?php if ($is_group) { ?>
            <div class="alert alert-info">
                Du redigerer en <strong>gentagende serie</strong> (<code><?php echo htmlspecialchars((string)$hw_row['repeating_group_id']); ?></code>).
                Datoerne og beskrivelse gælder for alle lektioner i gruppen ved gem.
            </div>

            <div class="card shadow-sm koran-hub-schedule-card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Fælles indstillinger</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Seriens titel (basis uden suffix)</label>
                            <input type="text" class="form-control" id="koran_hub_name_prefix" value="<?php echo htmlspecialchars($base_name); ?>">
                            <small class="text-muted">Suffix (side/ayat eller «Lektion N») bevares pr. lektion.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Qari</label>
                            <select class="form-select" id="koran_hub_recitation">
                                <?php foreach ($recitations as $recitation) { ?>
                                    <option value="<?php echo (int) $recitation['id']; ?>" <?php if ((string) $recitation['id'] === (string) $template['recitation_id']) {
                                        echo 'selected';
                                    } ?>>
                                        <?php echo htmlspecialchars($recitation['reciter_name']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Kort beskrivelse</label>
                            <textarea class="form-control" id="koran_hub_short_desc" rows="4"><?php echo htmlspecialchars($template['short_desc']); ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label d-block">RTL</label>
                            <input type="checkbox" id="koran_hub_rtl" <?php echo !empty($template['rtl']) ? 'checked' : ''; ?> class="form-check-input">
                            <label class="form-check-label" for="koran_hub_rtl">Vis fra højre</label>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label d-block">Tajweed</label>
                            <input type="checkbox" id="koran_hub_tajweed" <?php echo !empty($template['tajweed']) ? 'checked' : ''; ?> class="form-check-input">
                            <label class="form-check-label" for="koran_hub_tajweed">Tajweed-farver</label>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Boks-layout</label>
                            <select class="form-select" id="koran_hub_flex">
                                <?php for ($f = 0; $f <= 5; $f++) { ?>
                                    <option value="<?php echo $f; ?>" <?php echo (int) $template['flex_width'] === $f ? 'selected' : ''; ?>><?php echo $f === 0 ? 'Standard' : ($f . ' pr. linje'); ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (!in_array($series_content_mode, ['page', 'quran'], true)) { ?>
                <div class="alert alert-warning">
                    Denne seriens primære indholdstype er <strong><?php echo htmlspecialchars($series_content_mode); ?></strong>. Redigér interval her som råtekst; overvej at oprette side- eller ayah-serie for fuld vælger-oplevelse.
                </div>
            <?php } ?>

            <div class="card shadow-sm koran-hub-schedule-card mb-4">
                <div class="card-body">
                    <h5 class="mb-3"><i class="fas fa-calendar-week text-primary"></i> Ugedage til plan</h5>
                    <p class="text-muted small">
                        Aktuelle datoer kommer fra databasen. Når du tilføjer eller fjerner ugedage — eller klikker «Genskab dag-mønstret» — genberegnes <strong>start- og deadlines</strong> for hele serien nedad ud fra første lektion og de valgte ugedage.
                    </p>
                    <div class="d-flex gap-2 flex-wrap justify-content-start mb-3">
                        <?php foreach ([1=>'M',2=>'T',3=>'O',4=>'T',5=>'F',6=>'L',0=>'S'] as $d => $lbl) { ?>
                            <button type="button" class="btn btn-outline-primary koran-hub-day-btn" data-day="<?php echo (int)$d; ?>"><?php echo htmlspecialchars($lbl); ?></button>
                        <?php } ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-warning mb-4" id="koran_hub_apply_week_pattern"><i class="fas fa-magic"></i> Genskab dag-mønstret</button>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead><tr><th>#</th><th>Indhold</th><th>Start</th><th>Deadline</th><th>Dag</th><th>Indhold (detalje)</th><th>Slet</th></tr></thead>
                            <tbody id="koran-hub-lesson-schedule"></tbody>
                        </table>
                    </div>

                    <div class="mt-4 p-3 border rounded bg-light">
                        <h6><i class="fas fa-plus-circle text-success"></i> Tilføj lektion i slutningen</h6>
                        <?php if ($series_content_mode === 'page') { ?>
                            <div class="row g-2 align-items-end mb-2" id="koran_hub_add_page_wrap">
                                <div class="col-md-3">
                                    <label class="form-label small mb-0">Fra side</label>
                                    <select class="form-select form-select-sm" id="koran_hub_add_pf">
                                        <?php for ($p = 1; $p <= 607; $p++) { ?>
                                            <option value="<?php echo $p; ?>"><?php echo $p; ?></option>
                                        <?php } ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small mb-0">Til side</label>
                                    <select class="form-select form-select-sm" id="koran_hub_add_pt">
                                        <?php for ($p = 1; $p <= 607; $p++) { ?>
                                            <option value="<?php echo $p; ?>" <?php echo $p === 1 ? 'selected' : ''; ?>><?php echo $p; ?></option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                        <?php } elseif ($series_content_mode === 'quran' && $surahs_for_hub !== []) { ?>
                            <div class="row g-2 mb-2" id="koran_hub_add_ayah_wrap">
                                <div class="col-6 col-md-3">
                                    <label class="form-label small mb-0">Start surah</label>
                                    <select class="form-select form-select-sm" id="koran_hub_add_ss">
                                        <option value="">Surah…</option>
                                        <?php foreach ($surahs_for_hub as $surah) {
                                            $num = (int) ($surah['number'] ?? 0);
                                            ?>
                                            <option value="<?php echo $num; ?>" data-verses="<?php echo (int) ($surah['verses'] ?? 0); ?>"><?php echo $num . '. ' . htmlspecialchars($surah['name'] ?? ''); ?></option>
                                        <?php } ?>
                                    </select>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small mb-0">Start ayah</label>
                                    <select class="form-select form-select-sm" id="koran_hub_add_sa"><option value="">Ayah…</option></select>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small mb-0">Slut surah</label>
                                    <select class="form-select form-select-sm" id="koran_hub_add_es">
                                        <option value="">Surah…</option>
                                        <?php foreach ($surahs_for_hub as $surah) {
                                            $num = (int) ($surah['number'] ?? 0);
                                            ?>
                                            <option value="<?php echo $num; ?>" data-verses="<?php echo (int) ($surah['verses'] ?? 0); ?>"><?php echo $num . '. ' . htmlspecialchars($surah['name'] ?? ''); ?></option>
                                        <?php } ?>
                                    </select>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small mb-0">Slut ayah</label>
                                    <select class="form-select form-select-sm" id="koran_hub_add_ea"><option value="">Ayah…</option></select>
                                </div>
                            </div>
                        <?php } else { ?>
                            <div class="mb-2">
                                <label class="form-label small">Indhold (rå tekst)</label>
                                <textarea class="form-control mb-2" id="koran_hub_add_fallback_content" rows="2" placeholder="<?php echo htmlspecialchars('PAGE:x-y eller ayah-interval som ved oprettelse'); ?>"></textarea>
                            </div>
                        <?php } ?>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <input type="text" class="form-control" id="koran_hub_add_start" placeholder="Start (valgfri YYYY-MM-DD)">
                            </div>
                            <div class="col-md-4">
                                <input type="text" class="form-control" id="koran_hub_add_dead" placeholder="Deadline (valgfri)">
                            </div>
                            <div class="col-md-4 d-grid">
                                <button type="button" class="btn btn-success" id="koran_hub_add_btn"><i class="fas fa-plus"></i> Tilføj</button>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2 flex-wrap justify-content-between">
                        <button type="button" class="btn btn-primary btn-lg" id="koran_hub_save_all"><i class="fas fa-save"></i> Gem alle ændringer</button>
                    </div>
                </div>
            </div>

            <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
            <script>
                window.KORAN_HUB_GROUP = <?php echo json_encode([
                    'repeating_group_id' => $hw_row['repeating_group_id'],
                    'lessons' => $lessons_payload,
                    'anchor_start' => $lessons_payload[0]['start_date'] ?? date('Y-m-d'),
                    'content_mode' => isset($series_content_mode) ? $series_content_mode : 'manual',
                    'surahs' => isset($surahs_for_hub) ? $surahs_for_hub : [],
                    'max_page' => 607,
                ], JSON_UNESCAPED_UNICODE); ?>;
            </script>
            <script src="assets/js/repeating_schedule_shared.js"></script>
            <script src="assets/js/koran_surah_ayah_controls.js"></script>
            <script src="assets/js/koran_edit_homework_hub_repeating.js"></script>
        <?php } else {
            ?>
            <div class="alert alert-secondary">
                Dette er en <strong>enkeltlektie</strong>. Gem stamdata her; tekst/indhold/redigér lydfiler åbnes på næste trin.
            </div>
            <div class="card shadow-sm koran-hub-schedule-card">
                <div class="card-body">
                    <h5 class="mb-3"><?php echo htmlspecialchars($hw_row['homework_name']); ?></h5>
                    <span class="badge bg-secondary"><?php echo htmlspecialchars(homework_type_display_name($primary_type)); ?></span>
                    <form method="post" class="mt-3">
                        <input type="hidden" name="submit_single_metadata" value="1"/>
                        <div class="mb-3">
                            <label class="form-label">Titel</label>
                            <input type="text" name="homework_name" class="form-control" value="<?php echo htmlspecialchars($hw_row['homework_name']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kort beskrivelse</label>
                            <textarea name="description" rows="6" class="form-control"><?php echo htmlspecialchars((string)$hw_row['short_desc']); ?></textarea>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label">Startdato</label>
                                <input type="date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($start_plain); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Deadline</label>
                                <input type="date" name="deadline" class="form-control" value="<?php echo htmlspecialchars($deadline_plain); ?>" required>
                            </div>
                        </div>
                        <hr>
                        <label class="form-label">Qari</label>
                        <select class="form-select mb-3" name="recitation_id" required>
                            <?php foreach ($recitations as $recitation) { ?>
                                <option value="<?php echo (int)$recitation['id']; ?>" <?php if ((string)$recitation['id'] === (string)$hw_row['recitation_id']) { echo 'selected'; } ?>><?php echo htmlspecialchars($recitation['reciter_name']); ?></option>
                            <?php } ?>
                        </select>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="homework_rtl" id="rtl1" <?php echo !empty($hw_row['rtl']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="rtl1">RTL</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="homework_tajweed" id="taj1" <?php echo !empty($hw_row['tajweed']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="taj1">Tajweed</label>
                        </div>
                        <select class="form-select mb-3" name="flex_width">
                            <?php for ($f = 0; $f <= 5; $f++) { ?>
                                <option value="<?php echo $f; ?>" <?php echo (int)$hw_row['flex_width'] === $f ? 'selected' : ''; ?>><?php echo $f; ?></option>
                            <?php } ?>
                        </select>
                        <div class="d-flex gap-2 flex-wrap">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Gem metadata</button>
                            <a class="btn btn-outline-success" href="index.php?page=edit_content_homework&id=<?php echo $homework_id; ?>"><i class="fas fa-list"></i> Rediger indhold / lydfiler</a>
                            <a href="index.php?page=teacher_view_homework_handin&id=<?php echo $homework_id; ?>" class="btn btn-outline-secondary">Afleveringer</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php } ?>
    </div>
</div>
