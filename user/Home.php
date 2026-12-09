<?php
// =====================================================
// user/Home.php — Subscriber home
// =====================================================
require_once '../database/config.php';
$me  = require_user($conn);
$sub = subscription_state($me['subscription_end']);

$page_title = 'الرئيسية';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<main class="main-content">
    <?= render_flash() ?>

    <div class="welcome-bar">
        أهلاً بك يا <span><?= e($me['full_name']) ?></span> 👋
        هنا ستجد كل احتياجاتك التدريبية في مكان واحد.
        <div class="welcome-meta">
            هدفك: <strong style="color: <?= GOAL_COLORS[$me['subscription_type']] ?>"><?= GOALS[$me['subscription_type']] ?></strong>
            &nbsp;•&nbsp; اشتراكك ينتهي في <strong><?= e($me['subscription_end']) ?></strong>
        </div>
    </div>

    <?php if ($sub['state'] === 'expired'): ?>
        <div class="alert alert-error">⛔ انتهى اشتراكك. تواصل مع المدرب من صفحة <a href="Support.php">الدعم الفني</a> لتجديده.</div>
    <?php elseif ($sub['state'] === 'expiring'): ?>
        <div class="alert alert-warning">⏳ اشتراكك ينتهي خلال <?= $sub['days_left'] ?> يوم. جدّده مبكراً حتى لا يتوقف جدولك.</div>
    <?php endif; ?>

    <div class="nav-grid">
        <a href="Training.php" class="nav-card">
            <span>📅</span>
            <h3>الجدول التدريبي</h3>
            <p>تمارينك ووجباتك المخصصة لليوم</p>
        </a>
        <a href="Coach.php" class="nav-card">
            <span>🛠️</span>
            <h3>لوحة المدرب</h3>
            <p>نبذة عن المدرب وآراء المشتركين</p>
        </a>
        <a href="Level.php" class="nav-card">
            <span>📈</span>
            <h3>تطور المستوى</h3>
            <p>سجّل قياساتك وراقب تقدمك، وحاسبة BMI</p>
        </a>
        <a href="Store.php" class="nav-card">
            <span>🛒</span>
            <h3>المتجر الرياضي</h3>
            <p>مكملات غذائية ومعدات تدريب</p>
        </a>
        <a href="Support.php" class="nav-card">
            <span>📞</span>
            <h3>الدعم الفني</h3>
            <p>تواصل مع المدرب مباشرة</p>
        </a>
        <a href="Settings.php" class="nav-card">
            <span>⚙️</span>
            <h3>الإعدادات</h3>
            <p>تعديل بيانات حسابك</p>
        </a>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
