<?php
// =====================================================
// user/Login.php — One login form for subscribers and the coach (admin)
// Both are checked against the database with password_verify().
// =====================================================
require_once '../database/config.php';

if (isset($_SESSION['admin_id'])) redirect('../admin/Dashboard.php');
if (isset($_SESSION['user_id']))  redirect('Home.php');

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // 1. Coach / admin account
    $admin = db_one($conn, "SELECT * FROM Admin WHERE username = ?", 's', [$username]);
    if ($admin && password_verify($password, $admin['password'])) {
        login_admin($admin);
        redirect('../admin/Dashboard.php');
    }

    // 2. Subscriber account
    $user = db_one($conn, "SELECT * FROM subscribers WHERE username = ?", 's', [$username]);
    if ($user && password_verify($password, $user['password'])) {
        login_user($user);
        redirect('Home.php');
    }

    $error = __('اسم المستخدم أو كلمة المرور غير صحيحة.');
}

$page_title = __('تسجيل الدخول');
$body_class = 'auth-page';
include '../includes/header.php';
?>
    <div class="auth-box">
        <h2><?= e(__('تسجيل الدخول')) ?></h2>

        <?= render_flash() ?>

        <form method="POST" action="Login.php">
            <?= csrf_field() ?>
            <div class="form-group">
                <label><?= e(__('اسم المستخدم')) ?></label>
                <input type="text" name="username" value="<?= e($username) ?>" placeholder="<?= e(__('أدخل اسم المستخدم')) ?>" required autocomplete="username">
            </div>
            <div class="form-group">
                <label><?= e(__('كلمة المرور')) ?></label>
                <input type="password" name="password" placeholder="••••••••" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-primary btn-full"><?= e(__('دخول')) ?></button>

            <?php if ($error): ?>
                <p class="error-msg"><?= e($error) ?></p>
            <?php endif; ?>
        </form>

        <p class="auth-link"><?= e(__('ليس لديك حساب؟')) ?> <a href="Register.php"><?= e(__('إنشاء حساب جديد')) ?></a></p>
        <p class="back-link"><a href="../index.php"><?= e(__('← العودة للرئيسية')) ?></a></p>
    </div>
<?php include '../includes/footer.php'; ?>
