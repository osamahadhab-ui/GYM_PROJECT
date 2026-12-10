<?php
// =====================================================
// user/Register.php — New subscriber sign-up
// =====================================================
require_once '../database/config.php';

if (isset($_SESSION['user_id'])) redirect('Home.php');

$registration_open = (bool) get_settings($conn)['registration_enabled'];

$error = '';
$old   = ['full_name' => '', 'username' => '', 'age' => '', 'gender' => '', 'height_cm' => '',
          'phone' => '', 'country' => '', 'subscription_type' => ''];

if ($registration_open && $_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $key => $_) {
        $old[$key] = trim($_POST[$key] ?? '');
    }
    $password = $_POST['password'] ?? '';

    // Optional fields become NULL when empty
    $age    = $old['age'] !== '' ? (int) $old['age'] : null;
    $height = $old['height_cm'] !== '' ? (float) $old['height_cm'] : null;
    $gender = in_array($old['gender'], ['m', 'f'], true) ? $old['gender'] : null;
    $goal   = $old['subscription_type'];

    if ($old['full_name'] === '' || $old['username'] === '' || $password === '') {
        $error = __('الرجاء ملء جميع الحقول المطلوبة.');
    } elseif (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $old['username'])) {
        $error = __('اسم المستخدم يجب أن يكون 3-50 حرفاً إنجليزياً أو أرقاماً (مسموح _ و .).');
    } elseif (strlen($password) < 6) {
        $error = __('كلمة المرور يجب أن تكون 6 أحرف على الأقل.');
    } elseif (!isset(GOALS[$goal])) {
        $error = __('اختر هدفك من الاشتراك.');
    } elseif ($age !== null && ($age < 10 || $age > 100)) {
        $error = __('العمر يجب أن يكون بين 10 و 100.');
    } elseif ($height !== null && ($height < 100 || $height > 250)) {
        $error = __('الطول يجب أن يكون بين 100 و 250 سم.');
    } elseif (db_value($conn, "SELECT id FROM subscribers WHERE username = ?", 's', [$old['username']])
           || db_value($conn, "SELECT id FROM Admin WHERE username = ?", 's', [$old['username']])) {
        $error = __('اسم المستخدم مستخدم بالفعل، اختر اسماً آخر.');
    } else {
        $start = date('Y-m-d');
        $end   = date('Y-m-d', strtotime('+' . SUBSCRIPTION_DAYS . ' days'));
        try {
            db_exec($conn,
                "INSERT INTO subscribers
                    (full_name, username, password, age, gender, height_cm, phone, country,
                     subscription_type, subscription_start, subscription_end)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)",
                'sssisdsssss',
                [$old['full_name'], $old['username'], password_hash($password, PASSWORD_DEFAULT),
                 $age, $gender, $height, $old['phone'], $old['country'], $goal, $start, $end]
            );
            login_user(['id' => mysqli_insert_id($conn)]);
            flash(__('تم إنشاء حسابك بنجاح! اشتراكك فعّال لمدة ') . SUBSCRIPTION_DAYS . __(' يوماً.'));
            redirect('Home.php');
        } catch (mysqli_sql_exception $ex) {
            $error = $ex->getCode() === 1062
                ? __('اسم المستخدم مستخدم بالفعل، اختر اسماً آخر.')
                : __('حدث خطأ أثناء التسجيل. حاول مرة أخرى.');
        }
    }
}

$page_title = __('إنشاء حساب');
$body_class = 'register-page';
include '../includes/header.php';
?>
    <div class="register-box">
        <h2><?= e(__('📋 إنشاء حساب جديد')) ?></h2>

        <?php if (!$registration_open): ?>
            <div class="alert alert-error"><?= e(__('التسجيل الجديد متوقف حالياً من قبل الإدارة. حاول لاحقاً أو تواصل مع المدرب.')) ?></div>
        <?php else: ?>

        <?= alert_box($error, true) ?>

        <form method="POST" action="Register.php">
            <?= csrf_field() ?>

            <div class="section-label"><?= e(__('المعلومات الأساسية')) ?></div>

            <div class="form-group">
                <label><?= e(__('الاسم الثلاثي *')) ?></label>
                <input type="text" name="full_name" value="<?= e($old['full_name']) ?>" placeholder="<?= e(__('اكتب اسمك الكامل')) ?>" required maxlength="250">
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label><?= e(__('اسم المستخدم *')) ?></label>
                    <input type="text" name="username" value="<?= e($old['username']) ?>" placeholder="username" required
                           pattern="[A-Za-z0-9_.]{3,50}" title="<?= e(__('3-50 حرفاً إنجليزياً أو أرقاماً')) ?>" autocomplete="username">
                </div>
                <div class="form-group">
                    <label><?= e(__('كلمة المرور *')) ?></label>
                    <input type="password" name="password" placeholder="<?= e(__('6 أحرف على الأقل')) ?>" required minlength="6" autocomplete="new-password">
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label><?= e(__('العمر')) ?></label>
                    <input type="number" name="age" min="10" max="100" value="<?= e($old['age']) ?>">
                </div>
                <div class="form-group">
                    <label><?= e(__('الجنس')) ?></label>
                    <select name="gender">
                        <option value=""><?= e(__('اختر...')) ?></option>
                        <option value="m" <?= $old['gender'] === 'm' ? 'selected' : '' ?>><?= e(__('ذكر')) ?></option>
                        <option value="f" <?= $old['gender'] === 'f' ? 'selected' : '' ?>><?= e(__('أنثى')) ?></option>
                    </select>
                </div>
                <div class="form-group">
                    <label><?= e(__('الطول (سم)')) ?></label>
                    <input type="number" name="height_cm" min="100" max="250" step="0.5" value="<?= e($old['height_cm']) ?>" placeholder="175">
                </div>
                <div class="form-group">
                    <label><?= e(__('رقم الهاتف')) ?></label>
                    <input type="tel" name="phone" value="<?= e($old['phone']) ?>" placeholder="07XXXXXXXXX" maxlength="20">
                </div>
                <div class="form-group">
                    <label><?= e(__('البلد')) ?></label>
                    <input type="text" name="country" value="<?= e($old['country']) ?>" placeholder="<?= e(__('العراق')) ?>" maxlength="50">
                </div>
            </div>

            <div class="section-label"><?= e(__('هدفك من الاشتراك *')) ?></div>
            <div class="goals-grid">
                <?php foreach (GOALS as $value => $label): ?>
                    <label class="goal-option">
                        <input type="radio" name="subscription_type" value="<?= $value ?>" required
                               <?= $old['subscription_type'] === $value ? 'checked' : '' ?>>
                        <span><?= $label ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="btn btn-primary btn-full" style="margin-top: 28px;">
                <?= e(__('إتمام التسجيل والدخول →')) ?>
            </button>
        </form>
        <?php endif; ?>

        <p class="back-link">
            <?= e(__('لديك حساب؟')) ?> <a href="Login.php" class="accent-link"><?= e(__('سجّل دخولك')) ?></a>
            &nbsp;|&nbsp;
            <a href="../index.php"><?= e(__('← العودة للرئيسية')) ?></a>
        </p>
    </div>
<?php include '../includes/footer.php'; ?>
