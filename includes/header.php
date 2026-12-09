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
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> - جم السلام</title>
    <link rel="stylesheet" href="style/<?= $area === 'admin' ? 'admin' : 'main' ?>.css">
    <?= $extra_head ?? '' ?>
</head>
<body class="<?= e($body_class) ?>">
