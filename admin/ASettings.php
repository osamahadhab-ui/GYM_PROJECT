<?php
// =====================================================
// admin/ASettings.php — Coach account, public profile & system settings
//   • Password  → Admin.password (used by user/Login.php)
//   • Profile   → Admin.name/bio/history (shown on user/Coach.php)
//   • registration_enabled → user/Register.php
//   • store_maintenance    → user/Store.php
//   • currency             → prices everywhere
// =====================================================
require_once '../database/config.php';
$admin  = require_admin($conn);
$action = $_POST['action'] ?? '';

// ---- Change password ----
if ($action === 'password') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!password_verify($current, $admin['password'])) {
        flash(__('كلمة المرور الحالية غير صحيحة.'), true);
    } elseif (strlen($new) < 8) {
        flash(__('كلمة المرور الجديدة يجب أن تكون 8 أحرف على الأقل.'), true);
    } elseif ($new !== $confirm) {
        flash(__('كلمتا المرور غير متطابقتين.'), true);
    } elseif (password_verify($new, $admin['password'])) {
        flash(__('اختر كلمة مرور مختلفة عن الحالية.'), true);
    } else {
        db_exec($conn, "UPDATE Admin SET password = ?, must_change_password = 0 WHERE id = ?", 'si',
            [password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
        session_regenerate_id(true);
        flash(__('تم تحديث كلمة مرور المدير بنجاح.'));
        redirect('Dashboard.php');
    }
    redirect('ASettings.php');
}

// ---- Coach public profile ----
if ($action === 'profile') {
    $name    = trim($_POST['name'] ?? '');
    $bio     = trim($_POST['bio'] ?? '');
    $history = trim($_POST['history'] ?? '');
    if ($name === '' || mb_strlen($name) > 100) {
        flash(__('اسم المدرب مطلوب (حتى 100 حرف).'), true);
    } else {
        db_exec($conn, "UPDATE Admin SET name = ?, bio = ?, history = ? WHERE id = ?", 'sssi',
            [$name, $bio, $history, $admin['id']]);
        flash(__('تم حفظ الملف التعريفي للمدرب.'));
    }
    redirect('ASettings.php');
}

// ---- General settings ----
if ($action === 'general') {
    $reg   = isset($_POST['reg_enabled']) ? 1 : 0;
    $maint = isset($_POST['store_maintenance']) ? 1 : 0;
    $curr  = in_array($_POST['currency'] ?? '', ['IQD', 'USD'], true) ? $_POST['currency'] : 'IQD';
    db_exec($conn,
        "INSERT INTO system_settings (id, registration_enabled, store_maintenance, currency) VALUES (1,?,?,?)
         ON DUPLICATE KEY UPDATE registration_enabled = VALUES(registration_enabled),
                                 store_maintenance = VALUES(store_maintenance), currency = VALUES(currency)",
        'iis', [$reg, $maint, $curr]);
    flash(__('تم حفظ الإعدادات.'));
    redirect('ASettings.php');
}

$settings = get_settings($conn);

$page_title = __('الإعدادات');
$area = 'admin';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-title"><?= e(__('⚙️ إعدادات النظام')) ?></div>

    <?= render_flash() ?>

    <?php if ($admin['must_change_password']): ?>
        <div class="alert alert-warning"><?= e(__('🔐 أنت تستخدم كلمة المرور الأولية. غيّرها الآن لتتمكن من استخدام باقي لوحة التحكم.')) ?></div>
    <?php endif; ?>

    <div class="two-col">
        <!-- Admin password -->
        <div class="card <?= $admin['must_change_password'] ? 'card-warning' : '' ?>">
            <h3><?= e(__('🔒 تغيير كلمة مرور المدير')) ?></h3>
            <form method="POST" action="ASettings.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">
                <div class="form-group">
                    <label><?= e(__('اسم المستخدم')) ?></label>
                    <input type="text" value="<?= e($admin['username']) ?>" readonly>
                </div>
                <div class="form-group">
                    <label><?= e(__('كلمة المرور الحالية')) ?></label>
                    <input type="password" name="current_password" required autocomplete="current-password">
                </div>
                <div class="form-group">
                    <label><?= e(__('كلمة المرور الجديدة')) ?></label>
                    <input type="password" name="new_password" placeholder="<?= e(__('8 أحرف على الأقل')) ?>" required minlength="8" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label><?= e(__('تأكيد كلمة المرور الجديدة')) ?></label>
                    <input type="password" name="confirm_password" required minlength="8" autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-primary btn-full"><?= e(__('تحديث')) ?></button>
            </form>
        </div>

        <!-- General settings -->
        <div class="card">
            <h3><?= e(__('🔧 ضبط النظام العام')) ?></h3>
            <form method="POST" action="ASettings.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="general">
                <div class="switch-row">
                    <label for="reg_enabled"><?= e(__('السماح بالتسجيل الجديد')) ?></label>
                    <input type="checkbox" id="reg_enabled" name="reg_enabled" <?= $settings['registration_enabled'] ? 'checked' : '' ?>>
                </div>
                <div class="switch-row">
                    <label for="store_maintenance"><?= e(__('إيقاف المتجر للصيانة')) ?></label>
                    <input type="checkbox" id="store_maintenance" name="store_maintenance" <?= $settings['store_maintenance'] ? 'checked' : '' ?>>
                </div>
                <div class="form-group" style="margin-top: 15px;">
                    <label><?= e(__('العملة في المتجر')) ?></label>
                    <select name="currency">
                        <option value="IQD" <?= $settings['currency'] === 'IQD' ? 'selected' : '' ?>><?= e(__('الدينار العراقي (د.ع)')) ?></option>
                        <option value="USD" <?= $settings['currency'] === 'USD' ? 'selected' : '' ?>><?= e(__('الدولار ($)')) ?></option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-full"><?= e(__('حفظ الإعدادات')) ?></button>
            </form>
        </div>
    </div>

    <!-- Coach profile -->
    <div class="card">
        <h3><?= e(__('👨‍💼 الملف التعريفي للمدرب (يظهر للمشتركين)')) ?></h3>
        <form method="POST" action="ASettings.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">
            <div class="form-group">
                <label><?= e(__('الاسم')) ?></label>
                <input type="text" name="name" maxlength="100" value="<?= e($admin['name']) ?>" required>
            </div>
            <div class="form-group">
                <label><?= e(__('نبذة')) ?></label>
                <textarea name="bio"><?= e($admin['bio']) ?></textarea>
            </div>
            <div class="form-group">
                <label><?= e(__('الخبرات / أين درّب')) ?></label>
                <textarea name="history"><?= e($admin['history']) ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary"><?= e(__('حفظ الملف التعريفي')) ?></button>
        </form>
    </div>

    <!-- Backup -->
    <div class="card card-info">
        <h3><?= e(__('💾 نسخة احتياطية')) ?></h3>
        <p class="muted" style="margin-bottom: 15px;">
            <?= e(__('تحميل كل جداول قاعدة البيانات (البنية + البيانات) بصيغة SQL. يمكن استرجاعها من phpMyAdmin ← Import.')) ?>
        </p>
        <a href="Backup.php" class="btn btn-info"><?= e(__('تحميل نسخة احتياطية (.sql)')) ?></a>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
