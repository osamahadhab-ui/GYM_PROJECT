<?php
// =====================================================
// user/Home.php — Subscriber home
// =====================================================
require_once '../database/config.php';
$me  = require_user($conn);
$sub = subscription_state($me['subscription_end']);

$page_title = __('الرئيسية');
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<main class="main-content">
    <?= render_flash() ?>

    <div class="welcome-bar">
        <?= e(__('أهلاً بك يا')) ?> <span><?= e($me['full_name']) ?></span> <?= e(__('👋 هنا ستجد كل احتياجاتك التدريبية في مكان واحد.')) ?>
        <div class="welcome-meta">
            <?= e(__('هدفك:')) ?> <strong style="color: <?= GOAL_COLORS[$me['subscription_type']] ?>"><?= GOALS[$me['subscription_type']] ?></strong>
            &nbsp;•&nbsp; <?= e(__('اشتراكك ينتهي في')) ?> <strong><?= e($me['subscription_end']) ?></strong>
        </div>
    </div>

    <?php if ($sub['state'] === 'expired'): ?>
        <div class="alert alert-error"><?= e(__('⛔ انتهى اشتراكك. تواصل مع المدرب من صفحة')) ?> <a href="Support.php"><?= e(__('الدعم الفني')) ?></a> <?= e(__('لتجديده.')) ?></div>
    <?php elseif ($sub['state'] === 'expiring'): ?>
        <div class="alert alert-warning"><?= e(__('⏳ اشتراكك ينتهي خلال')) ?> <?= $sub['days_left'] ?> <?= e(__('يوم. جدّده مبكراً حتى لا يتوقف جدولك.')) ?></div>
    <?php endif; ?>

    <div class="nav-grid">
        <a href="Training.php" class="nav-card">
            <span>📅</span>
            <h3><?= e(__('الجدول التدريبي')) ?></h3>
            <p><?= e(__('تمارينك ووجباتك المخصصة لليوم')) ?></p>
        </a>
        <a href="Coach.php" class="nav-card">
            <span>🛠️</span>
            <h3><?= e(__('لوحة المدرب')) ?></h3>
            <p><?= e(__('نبذة عن المدرب وآراء المشتركين')) ?></p>
        </a>
        <a href="Level.php" class="nav-card">
            <span>📈</span>
            <h3><?= e(__('تطور المستوى')) ?></h3>
            <p><?= e(__('سجّل قياساتك وراقب تقدمك، وحاسبة BMI')) ?></p>
        </a>
        <a href="Store.php" class="nav-card">
            <span>🛒</span>
            <h3><?= e(__('المتجر الرياضي')) ?></h3>
            <p><?= e(__('مكملات غذائية ومعدات تدريب')) ?></p>
        </a>
        <a href="Support.php" class="nav-card">
            <span>📞</span>
            <h3><?= e(__('الدعم الفني')) ?></h3>
            <p><?= e(__('تواصل مع المدرب مباشرة')) ?></p>
        </a>
        <a href="Settings.php" class="nav-card">
            <span>⚙️</span>
            <h3><?= e(__('الإعدادات')) ?></h3>
            <p><?= e(__('تعديل بيانات حسابك')) ?></p>
        </a>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
