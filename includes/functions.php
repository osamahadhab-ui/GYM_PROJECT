<?php
// =====================================================
// includes/functions.php — Shared helpers for every page
// Loaded automatically by database/config.php
// =====================================================

// ---------- Shared vocabularies (ONE source of truth) ----------

// The only three subscription goals used anywhere in the system
// (subscribers, WorkoutPlans, nutrition_plans all use the same ENUM).
define('GOALS', [
    'fitness'   => __('لياقة'),
    'bulking'   => __('تضخيم'),
    'shredding' => __('تنشيف'),
]);
const GOAL_COLORS = [
    'fitness'   => '#5dff9a',
    'bulking'   => '#ff4500',
    'shredding' => '#00bfff',
];

// ISO-8601 day numbers (PHP date('N')): 1 = Monday … 7 = Sunday.
// Listed in the local display order (week starts on Saturday).
define('WEEK_DAYS', [
    6 => __('السبت'),
    7 => __('الأحد'),
    1 => __('الاثنين'),
    2 => __('الثلاثاء'),
    3 => __('الأربعاء'),
    4 => __('الخميس'),
    5 => __('الجمعة'),
]);

define('MUSCLES', [
    'chest'     => __('الصدر'),
    'back'      => __('الظهر'),
    'shoulders' => __('الكتفين'),
    'legs'      => __('الأرجل'),
    'arms'      => __('الأذرع'),
    'core'      => __('البطن'),
    'cardio'    => __('كارديو'),
    'full_body' => __('الجسم كامل'),
]);

define('PRODUCT_CATEGORIES', [
    'supplements' => __('مكملات غذائية'),
    'equipment'   => __('معدات رياضية'),
    'clothing'    => __('ملابس رياضية'),
]);
const PRODUCT_ICONS = ['supplements' => '💊', 'equipment' => '🏋️', 'clothing' => '👕'];

define('ORDER_STATUSES', [
    'pending'   => __('قيد الانتظار'),
    'confirmed' => __('مؤكد'),
    'delivered' => __('تم التوصيل'),
    'cancelled' => __('ملغي'),
]);
// Allowed status changes: current => [next statuses]
const ORDER_TRANSITIONS = [
    'pending'   => ['confirmed', 'cancelled'],
    'confirmed' => ['delivered', 'cancelled'],
    'delivered' => [],
    'cancelled' => [],
];

define('TICKET_STATUSES', ['open' => __('مفتوحة'), 'answered' => __('تم الرد'), 'closed' => __('مغلقة')]);

const SUBSCRIPTION_DAYS = 30;   // length of a new / renewed subscription
const EXPIRY_WARNING_DAYS = 7;  // "expiring soon" window

// ---------- Output ----------

/** Escape any value for safe HTML output. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** 82.50 -> "82.5", 80.00 -> "80" */
function fmt_num($n): string
{
    return rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
}

function money(mysqli $conn, $amount): string
{
    $currency = get_settings($conn)['currency'];
    return $currency === 'USD'
        ? '$' . number_format((float) $amount, 2)
        : number_format((float) $amount) . __(' د.ع');
}

function alert_box(string $message, bool $is_error = false): string
{
    if ($message === '') return '';
    return '<div class="alert ' . ($is_error ? 'alert-error' : 'alert-success') . '">' . e($message) . '</div>';
}

// ---------- Redirect + flash messages (Post/Redirect/Get) ----------

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit();
}

function flash(string $message, bool $is_error = false): void
{
    $_SESSION['flash'] = ['msg' => $message, 'error' => $is_error];
}

/** Print (and clear) the pending flash message, if any. */
function render_flash(): string
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f ? alert_box($f['msg'], $f['error']) : '';
}

// ---------- CSRF ----------

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Called once for every request in config.php: every POST must carry a valid token. */
function csrf_check(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit(__('انتهت صلاحية النموذج أو الطلب غير صالح. ارجع للصفحة السابقة وأعد تحميلها ثم حاول مرة أخرى.'));
    }
}

/**
 * A one-button POST form (delete, renew, change status…), protected by CSRF.
 * $fields = hidden inputs, e.g. ['action' => 'delete', 'id' => 5]
 */
function post_button(string $label, array $fields, string $class = 'btn btn-danger btn-sm', ?string $confirm = null): string
{
    $html = '<form method="POST" class="inline-form"'
          . ($confirm ? ' onsubmit="return confirm(' . e(json_encode($confirm, JSON_UNESCAPED_UNICODE)) . ')"' : '') . '>'
          . csrf_field();
    foreach ($fields as $name => $value) {
        $html .= '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
    }
    return $html . '<button type="submit" class="' . e($class) . '">' . e($label) . '</button></form>';
}

// ---------- Database helpers (prepared statements only) ----------

function db_query(mysqli $conn, string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $stmt = mysqli_prepare($conn, $sql);
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

function db_all(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
    $result = mysqli_stmt_get_result(db_query($conn, $sql, $types, $params));
    return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
}

function db_one(mysqli $conn, string $sql, string $types = '', array $params = []): ?array
{
    return db_all($conn, $sql, $types, $params)[0] ?? null;
}

function db_value(mysqli $conn, string $sql, string $types = '', array $params = [])
{
    $row = db_one($conn, $sql, $types, $params);
    return $row ? reset($row) : null;
}

/** Run INSERT/UPDATE/DELETE and return the number of affected rows. */
function db_exec(mysqli $conn, string $sql, string $types = '', array $params = []): int
{
    return mysqli_stmt_affected_rows(db_query($conn, $sql, $types, $params));
}

// ---------- Settings ----------

function get_settings(mysqli $conn): array
{
    static $settings = null;
    if ($settings === null) {
        $settings = db_one($conn, "SELECT * FROM system_settings WHERE id = 1") ?? [];
        $settings += ['registration_enabled' => 1, 'store_maintenance' => 0, 'currency' => 'IQD'];
    }
    return $settings;
}

// ---------- Authentication ----------

function login_user(array $user): void
{
    session_regenerate_id(true);   // prevent session fixation
    unset($_SESSION['admin_id']);
    $_SESSION['user_id'] = (int) $user['id'];
}

function login_admin(array $admin): void
{
    session_regenerate_id(true);
    unset($_SESSION['user_id']);
    $_SESSION['admin_id'] = (int) $admin['id'];
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Guard for subscriber pages. Returns the logged-in subscriber row. */
function require_user(mysqli $conn): array
{
    $id   = $_SESSION['user_id'] ?? 0;
    $user = $id ? db_one($conn, "SELECT * FROM subscribers WHERE id = ?", 'i', [$id]) : null;
    if (!$user) {
        logout();
        redirect('Login.php');
    }
    return $user;
}

/** Guard for admin pages. Forces a password change while the initial password is still in use. */
function require_admin(mysqli $conn): array
{
    $id    = $_SESSION['admin_id'] ?? 0;
    $admin = $id ? db_one($conn, "SELECT * FROM Admin WHERE id = ?", 'i', [$id]) : null;
    if (!$admin) {
        logout();
        redirect('../user/Login.php');
    }
    if ($admin['must_change_password'] && basename($_SERVER['PHP_SELF']) !== 'ASettings.php') {
        flash(__('لأسباب أمنية: غيّر كلمة المرور الافتراضية قبل استخدام لوحة التحكم.'), true);
        redirect('ASettings.php');
    }
    return $admin;
}

// ---------- Subscriptions ----------

/** ['days_left' => int, 'state' => active|expiring|expired] */
function subscription_state(?string $end_date): array
{
    if (!$end_date) return ['days_left' => 0, 'state' => 'expired'];
    $today = new DateTimeImmutable('today');
    $end   = new DateTimeImmutable($end_date);
    $days  = (int) $today->diff($end)->format('%r%a');
    $state = $days < 0 ? 'expired' : ($days <= EXPIRY_WARNING_DAYS ? 'expiring' : 'active');
    return ['days_left' => $days, 'state' => $state];
}

/**
 * Extend a subscription by SUBSCRIPTION_DAYS. An active one is extended from its end date,
 * an expired one restarts today. Returns the new end date, or null if the subscriber doesn't exist.
 */
function renew_subscription(mysqli $conn, int $id): ?string
{
    $end = db_value($conn, "SELECT subscription_end FROM subscribers WHERE id = ?", 'i', [$id]);
    if ($end === null) return null;

    $today = date('Y-m-d');
    if ($end < $today) {
        $new_end = date('Y-m-d', strtotime('+' . SUBSCRIPTION_DAYS . ' days'));
        db_exec($conn, "UPDATE subscribers SET subscription_start = ?, subscription_end = ? WHERE id = ?",
            'ssi', [$today, $new_end, $id]);
    } else {
        $new_end = date('Y-m-d', strtotime($end . ' +' . SUBSCRIPTION_DAYS . ' days'));
        db_exec($conn, "UPDATE subscribers SET subscription_end = ? WHERE id = ?", 'si', [$new_end, $id]);
    }
    return $new_end;
}

function subscription_badge(?string $end_date): string
{
    $s = subscription_state($end_date);
    return match ($s['state']) {
        'expired'  => __('<span class="badge badge-expired">منتهي</span>'),
        'expiring' => __('<span class="badge badge-low">ينتهي خلال ') . $s['days_left'] . __(' يوم</span>'),
        default    => __('<span class="badge badge-active">نشط</span>'),
    };
}

// ---------- Misc ----------

/** Extract the 11-char video id from any common YouTube URL, or null. */
function youtube_id(?string $url): ?string
{
    if (!$url) return null;
    $pattern = '~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})~';
    return preg_match($pattern, $url, $m) ? $m[1] : null;
}

function is_http_url(string $url): bool
{
    return (bool) filter_var($url, FILTER_VALIDATE_URL) && preg_match('~^https?://~i', $url);
}
