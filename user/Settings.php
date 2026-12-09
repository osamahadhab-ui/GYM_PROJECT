<?php
// =====================================================
// user/Settings.php — Account settings
// =====================================================
require_once '../database/config.php';
$me = require_user($conn);

$action = $_POST['action'] ?? '';

// --- Update phone + height ---
if ($action === 'profile') {
    $phone  = trim($_POST['phone'] ?? '');
    $height = ($_POST['height_cm'] ?? '') !== '' ? (float) $_POST['height_cm'] : null;
    if (mb_strlen($phone) > 20) {
        flash('رقم الهاتف أطول من المسموح.', true);
    } elseif ($height !== null && ($height < 100 || $height > 250)) {
        flash('الطول يجب أن يكون بين 100 و 250 سم.', true);
    } else {
        db_exec($conn, "UPDATE subscribers SET phone = ?, height_cm = ? WHERE id = ?", 'sdi', [$phone, $height, $me['id']]);
        flash('تم تحديث بياناتك بنجاح.');
    }
    redirect('Settings.php');
}

// --- Update password ---
if ($action === 'password') {
    $old_pass  = $_POST['old_password'] ?? '';
    $new_pass  = $_POST['new_password'] ?? '';
    $conf_pass = $_POST['confirm_password'] ?? '';

    if (!password_verify($old_pass, $me['password'])) {
        flash('كلمة المرور الحالية غير صحيحة.', true);
    } elseif ($new_pass !== $conf_pass) {
        flash('كلمة المرور الجديدة غير متطابقة.', true);
    } elseif (strlen($new_pass) < 6) {
        flash('كلمة المرور الجديدة يجب أن تكون 6 أحرف على الأقل.', true);
    } else {
        db_exec($conn, "UPDATE subscribers SET password = ? WHERE id = ?", 'si',
            [password_hash($new_pass, PASSWORD_DEFAULT), $me['id']]);
        session_regenerate_id(true);
        flash('تم تغيير كلمة المرور بنجاح.');
    }
    redirect('Settings.php');
}

// --- Delete account (password required) ---
// Progress, reviews and tickets are removed by ON DELETE CASCADE; orders keep a snapshot.
if ($action === 'delete_account') {
    if (!password_verify($_POST['confirm_delete_password'] ?? '', $me['password'])) {
        flash('كلمة المرور غير صحيحة، لم يتم حذف الحساب.', true);
        redirect('Settings.php');
    }
    db_exec($conn, "DELETE FROM subscribers WHERE id = ?", 'i', [$me['id']]);
    logout();
    redirect('../index.php');
}

$sub = subscription_state($me['subscription_end']);

$page_title = 'الإعدادات';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-title">⚙️ إعدادات الحساب</div>

    <?= render_flash() ?>

    <!-- Personal info (read-only) -->
    <div class="card">
        <h3>👤 المعلومات الشخصية والاشتراك</h3>
        <div class="two-col">
            <div class="form-group">
                <label>الاسم الثلاثي</label>
                <input type="text" value="<?= e($me['full_name']) ?>" readonly>
            </div>
            <div class="form-group">
                <label>اسم المستخدم</label>
                <input type="text" value="<?= e($me['username']) ?>" readonly>
            </div>
            <div class="form-group">
                <label>البلد</label>
                <input type="text" value="<?= e($me['country']) ?>" readonly>
            </div>
            <div class="form-group">
                <label>نوع الاشتراك (الهدف)</label>
                <input type="text" value="<?= e(GOALS[$me['subscription_type']]) ?>" readonly>
            </div>
            <div class="form-group">
                <label>بداية الاشتراك</label>
                <input type="text" value="<?= e($me['subscription_start']) ?>" readonly>
            </div>
            <div class="form-group">
                <label>نهاية الاشتراك</label>
                <input type="text" value="<?= e($me['subscription_end']) ?> (<?= $sub['state'] === 'expired' ? 'منتهي' : 'متبقي ' . $sub['days_left'] . ' يوم' ?>)" readonly>
            </div>
        </div>
    </div>

    <div class="two-col">
        <!-- Phone + height -->
        <div class="card">
            <h3>📱 تحديث بياناتي</h3>
            <form method="POST" action="Settings.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="profile">
                <div class="form-group">
                    <label>رقم الهاتف</label>
                    <input type="tel" name="phone" value="<?= e($me['phone']) ?>" placeholder="07XXXXXXXXX" maxlength="20">
                </div>
                <div class="form-group">
                    <label>الطول (سم) — يُستخدم في حاسبة BMI</label>
                    <input type="number" name="height_cm" min="100" max="250" step="0.5"
                           value="<?= $me['height_cm'] !== null ? fmt_num($me['height_cm']) : '' ?>">
                </div>
                <button type="submit" class="btn btn-primary btn-full">تحديث</button>
            </form>
        </div>

        <!-- Change password -->
        <div class="card">
            <h3>🔒 تغيير كلمة المرور</h3>
            <form method="POST" action="Settings.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">
                <div class="form-group">
                    <label>كلمة المرور الحالية</label>
                    <input type="password" name="old_password" placeholder="••••••••" required autocomplete="current-password">
                </div>
                <div class="form-group">
                    <label>كلمة المرور الجديدة</label>
                    <input type="password" name="new_password" placeholder="6 أحرف على الأقل" required minlength="6" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label>تأكيد كلمة المرور</label>
                    <input type="password" name="confirm_password" placeholder="••••••••" required minlength="6" autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-primary btn-full">تغيير</button>
            </form>
        </div>
    </div>

    <!-- Delete account -->
    <div class="card danger-card">
        <h3>🗑️ حذف الحساب</h3>
        <p class="muted" style="margin-bottom: 18px;">
            تحذير: حذف الحساب نهائي ولا يمكن التراجع عنه. ستُحذف قياساتك وتقييماتك وتذاكر الدعم الخاصة بك.
        </p>
        <form method="POST" action="Settings.php" class="delete-account-form"
              onsubmit="return confirm('هل أنت متأكد تماماً من حذف حسابك؟ هذا الإجراء لا يمكن التراجع عنه.');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_account">
            <input type="password" name="confirm_delete_password" placeholder="أدخل كلمة المرور للتأكيد" required autocomplete="current-password">
            <button type="submit" class="btn btn-danger">حذف الحساب نهائياً</button>
        </form>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
