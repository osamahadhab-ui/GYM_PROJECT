<?php
// =====================================================
// includes/header.php — <head> + opening <body> for every page
//
// Set before including:
//   $page_title  (required)  e.g. 'الرئيسية'
//   $area        'user' (default) | 'admin' — picks the stylesheet
//   $body_class  optional extra class on <body>
//   $extra_head  optional raw HTML for <head> (e.g. a <script> tag)
// =====================================================
$area       = $area ?? 'user';
$body_class = $body_class ?? '';
?>
<!DOCTYPE html>
<html <?= html_lang_attrs() ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> <?= e(__('- جم السلام')) ?></title>
    <?php $css = $area === 'admin' ? 'admin' : 'main'; ?>
    <link rel="stylesheet" href="style/<?= $css ?>.css?v=<?= filemtime(__DIR__ . '/../' . ($area === 'admin' ? 'admin' : 'user') . '/style/' . $css . '.css') ?>">
    <?= $extra_head ?? '' ?>
</head>
<body class="<?= e($body_class) ?>">
<?= lang_switch_link() ?>
