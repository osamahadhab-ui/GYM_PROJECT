<?php
// Landing page: no database needed, only the language helpers.
require_once __DIR__ . '/includes/lang.php';
require_once __DIR__ . '/includes/functions.php';
current_lang();
?>
<!DOCTYPE html>
<html <?= html_lang_attrs() ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(__('جم السلام - الصفحة الرئيسية')) ?></title>
    <link rel="stylesheet" href="user/style/main.css?v=<?= filemtime(__DIR__ . '/user/style/main.css') ?>">
</head>
<body class="landing">
<?= lang_switch_link() ?>

    <header class="landing-header">
        <h1><?= e(__('جم السلام')) ?></h1>
        <p>
            <?= e(__('هنا تبدأ رحلتك نحو القمة. نقدم لك مناهج تدريبية صُممت باحترافية لتصل إلى هدفك.')) ?>
            <br><?= e(__('تذكر دائماً:')) ?> <strong><?= e(__('الاستمرارية هي مفتاح القوة')) ?></strong>.
        </p>
    </header>

    <div class="buttons-container">
        <a href="user/Login.php" class="landing-link">
            <div class="landing-card"><?= e(__('🔑 تسجيل الدخول')) ?></div>
        </a>
        <a href="user/Register.php" class="landing-link">
            <div class="landing-card"><?= e(__('📋 إنشاء حساب')) ?></div>
        </a>
    </div>

    <div class="info-note">
        <h3><?= e(__('⚠️ تنبيه حول طبيعة العمل')) ?></h3>
        <p>
            <?= e(__('نظام العمل يعتمد على استقلالية المدرب؛ حيث أن')) ?>
            <span class="highlight"><?= e(__('دور المدرب يقتصر على كونه مدير محتوى (Admin)')) ?></span><?= e(__('. يقوم المدرب برفع وتجهيز الخطط التدريبية والغذائية فقط، بينما تقع مسؤولية المتابعة على المشتركين أنفسهم.')) ?>
        </p>
    </div>

</body>
</html>
