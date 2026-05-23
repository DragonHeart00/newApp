<?php require __DIR__ . '/view_homework/_bootstrap.php'; ?>
<?php include __DIR__ . '/view_homework/_config.php'; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Amiri+Quran&display=swap" rel="stylesheet">
<!--<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css"> -->

<link rel="stylesheet" href="components/fragments/view_homework/styles/responsive_letters.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
<link rel="stylesheet" href="components/fragments/view_homework/styles/ayah_numbers.css">
<?php if($homework['tajweed'] !== 0){ ?>
    <link rel="stylesheet" href="assets/css/tajweed_rules.css">
<?php } ?>
<?php if($homework['tajweed'] !== 0 && $ios == false){ ?>
    <style>
        .amiri-quran-regular {
            font-family: 'kfgqpc uthmanic script hafs';
        }
    </style>

    <?php }else{ ?>
        <style>

            @font-face {
                    font-family: 'UthmanTN_v2-0';
                    src: url('assets/fonts/UthmanTN_v2-0.ttf') format('truetype');
            }
            .amiri-quran-regular {
               /* font-family: 'UthmanTN_v2-0'; */ 
               font-family: 'hafs';
            }
        </style>

        <?php } ?>

<?php include __DIR__ . '/view_homework/partials/_inline_styles.php'; ?>
<?php include __DIR__ . '/view_homework/partials/legacy_header.php'; ?>

<?php include __DIR__ . '/view_homework/partials/recording_controls.php'; ?>

<?php include __DIR__ . '/view_homework/partials/header.php'; ?>

<?php include __DIR__ . '/view_homework/partials/admin_panels.php'; ?>

<?php include __DIR__ . '/view_homework/partials/content_renderer.php'; ?>


<script src="components/fragments/view_homework/js/audio_core.js"></script>

<script src="components/fragments/view_homework/js/recording_core.js"></script>

<?php include __DIR__ . '/view_homework/partials/feedback_modal.php'; ?>
