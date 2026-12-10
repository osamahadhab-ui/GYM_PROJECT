<?php
// =====================================================
// admin/SubscriberM.php — Manage subscribers
// Same table the website registration writes to (subscribers).
// =====================================================
require_once '../database/config.php';
require_admin($conn);

$action = $_POST['action'] ?? '';
$today  = date('Y-m-d');

$empty = [
    'id' => 0, 'full_name' => '', 'username' => '', 'phone' => '', 'subscription_type' => 'bulking',
    'subscription_start' => $today,
    'subscription_end'   => date('Y-m-d', strtotime('+' . SUBSCRIPTION_DAYS . ' days')),
];
$form  = $empty;
$error = '';

// ---- ADD / UPDATE ----
if ($action === 'save') {
    foreach ($empty as $k => $_) $form[$k] = trim((string) ($_POST[$k] ?? ''));
    $form['id'] = (int) $form['id'];
    $password   = $_POST['password'] ?? '';
    $is_new     = $form['id'] === 0;
    $valid_date = fn($d) => (bool) DateTime::createFromFormat('Y-m-d', $d);

    if ($form['full_name'] === '') {
        $error = __('الاسم مطلوب.');
    } elseif ($is_new && !preg_match('/^[A-Za-z0-9_.]{3,50}$/', $form['username'])) {
        $error = __('اسم المستخدم يجب أن يكون 3-50 حرفاً إنجليزياً أو أرقاماً.');
    } elseif (($is_new || $password !== '') && strlen($password) < 6) {
        $error = __('كلمة المرور يجب أن تكون 6 أحرف على الأقل.');
    } elseif (!isset(GOALS[$form['subscription_type']])) {
        $error = __('نوع الاشتراك غير صالح.');
    } elseif (!$valid_date($form['subscription_start']) || !$valid_date($form['subscription_end'])) {
        $error = __('تواريخ الاشتراك غير صحيحة.');
    } elseif ($form['subscription_end'] < $form['subscription_start']) {
        $error = __('تاريخ الانتهاء يجب أن يكون بعد تاريخ البداية.');
    } elseif ($is_new && (db_value($conn, "SELECT id FROM subscribers WHERE username = ?", 's', [$form['username']])
                       || db_value($conn, "SELECT id FROM Admin WHERE username = ?", 's', [$form['username']]))) {
        $error = __('اسم المستخدم مستخدم بالفعل.');
    } else {
        if ($is_new) {
            db_exec($conn,
                "INSERT INTO subscribers (full_name, username, password, phone, subscription_type, subscription_start, subscription_end)
                 VALUES (?,?,?,?,?,?,?)",
                'sssssss', [$form['full_name'], $form['username'], password_hash($password, PASSWORD_DEFAULT),
                            $form['phone'], $form['subscription_type'], $form['subscription_start'], $form['subscription_end']]);
            flash(__('تم إضافة المشترك بنجاح.'));
        } else {
            db_exec($conn,
                "UPDATE subscribers SET full_name = ?, phone = ?, subscription_type = ?, subscription_start = ?, subscription_end = ?
                 WHERE id = ?",
                'sssssi', [$form['full_name'], $form['phone'], $form['subscription_type'],
                           $form['subscription_start'], $form['subscription_end'], $form['id']]);
            if ($password !== '') {
                db_exec($conn, "UPDATE subscribers SET password = ? WHERE id = ?", 'si',
                    [password_hash($password, PASSWORD_DEFAULT), $form['id']]);
            }
            flash(__('تم تحديث بيانات المشترك.'));
        }
        redirect('SubscriberM.php');
    }
}

// ---- RENEW ----
if ($action === 'renew') {
    $new_end = renew_subscription($conn, (int) ($_POST['id'] ?? 0));
    flash($new_end ? __f('تم تجديد الاشتراك حتى %s.', $new_end) : __('المشترك غير موجود.'), !$new_end);
    redirect('SubscriberM.php' . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING']));
}

// ---- DELETE (POST + CSRF) ----
if ($action === 'delete') {
    db_exec($conn, "DELETE FROM subscribers WHERE id = ?", 'i', [(int) ($_POST['id'] ?? 0)]);
    flash(__('تم حذف المشترك.'));
    redirect('SubscriberM.php');
}

// ---- LOAD for edit ----
if (!$error && isset($_GET['edit'])) {
    $row = db_one($conn, "SELECT * FROM subscribers WHERE id = ?", 'i', [(int) $_GET['edit']]);
    if ($row) $form = array_intersect_key($row, $empty);
}
$edit_mode = $form['id'] > 0;

// ---- SEARCH + FILTER ----
$search = trim($_GET['search'] ?? '');
$filter = $_GET['filter'] ?? '';
$where  = [];
$types  = '';
$params = [];
if ($search !== '') {
    $where[] = '(full_name LIKE ? OR username LIKE ? OR phone LIKE ?)';
    $like    = '%' . $search . '%';
    $types  .= 'sss';
    array_push($params, $like, $like, $like);
}
if (isset(GOALS[$filter])) {
    $where[] = 'subscription_type = ?';
    $types  .= 's';
    $params[] = $filter;
} elseif ($filter === 'expired') {
    $where[] = 'subscription_end < ?';
    $types  .= 's';
    $params[] = $today;
} elseif ($filter === 'expiring') {
    $where[] = 'subscription_end BETWEEN ? AND ?';
    $types  .= 'ss';
    array_push($params, $today, date('Y-m-d', strtotime('+' . EXPIRY_WARNING_DAYS . ' days')));
}
$members = db_all($conn,
    "SELECT * FROM subscribers" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY created_at DESC",
    $types, $params);

$filters = ['' => __('الكل')] + GOALS + ['expiring' => __('ينتهي قريباً'), 'expired' => __('منتهي')];

$page_title = __('إدارة المشتركين');
$area = 'admin';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-title"><?= e(__('👥 إدارة المشتركين')) ?></div>

    <?= render_flash() ?>

    <!-- Add / Edit form -->
    <div class="card">
        <h3><?= $edit_mode ? __('✏️ تعديل مشترك') : __('➕ إضافة مشترك') ?></h3>
        <?= alert_box($error, true) ?>
        <form method="POST" action="SubscriberM.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
            <div class="form-grid">
                <div class="form-group">
                    <label><?= e(__('الاسم الثلاثي *')) ?></label>
                    <input type="text" name="full_name" maxlength="250" value="<?= e($form['full_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label><?= e(__('اسم المستخدم')) ?> <?= $edit_mode ? '' : '*' ?></label>
                    <input type="text" name="username" value="<?= e($form['username']) ?>"
                           <?= $edit_mode ? 'readonly' : 'required pattern="[A-Za-z0-9_.]{3,50}"' ?>>
                </div>
                <div class="form-group">
                    <label><?= $edit_mode ? __('كلمة مرور جديدة (اتركها فارغة للإبقاء)') : __('كلمة المرور *') ?></label>
                    <input type="password" name="password" minlength="6" autocomplete="new-password" <?= $edit_mode ? '' : 'required' ?>>
                </div>
                <div class="form-group">
                    <label><?= e(__('نوع الاشتراك')) ?></label>
                    <select name="subscription_type">
                        <?php foreach (GOALS as $k => $label): ?>
                            <option value="<?= $k ?>" <?= $form['subscription_type'] === $k ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><?= e(__('تاريخ البدء')) ?></label>
                    <input type="date" name="subscription_start" value="<?= e($form['subscription_start']) ?>" required>
                </div>
                <div class="form-group">
                    <label><?= e(__('تاريخ الانتهاء')) ?></label>
                    <input type="date" name="subscription_end" value="<?= e($form['subscription_end']) ?>" required>
                </div>
                <div class="form-group">
                    <label><?= e(__('رقم الهاتف')) ?></label>
                    <input type="tel" name="phone" maxlength="20" value="<?= e($form['phone']) ?>" placeholder="07XXXXXXXXX">
                </div>
            </div>
            <div class="btn-row">
                <button type="submit" class="btn btn-primary"><?= $edit_mode ? __('تحديث البيانات') : __('حفظ المشترك') ?></button>
                <?php if ($edit_mode): ?><a href="SubscriberM.php" class="btn btn-ghost"><?= e(__('إلغاء التعديل')) ?></a><?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Search + table -->
    <div class="card">
        <h3><?= e(__('📋 قائمة المشتركين (')) ?><?= count($members) ?>)</h3>
        <form method="GET" class="search-bar">
            <input type="text" name="search" placeholder="<?= e(__('بحث بالاسم أو اسم المستخدم أو الهاتف...')) ?>" value="<?= e($search) ?>">
            <input type="hidden" name="filter" value="<?= e($filter) ?>">
            <button type="submit" class="btn btn-primary"><?= e(__('بحث')) ?></button>
            <?php if ($search !== ''): ?><a href="SubscriberM.php?filter=<?= e($filter) ?>" class="btn btn-ghost"><?= e(__('مسح')) ?></a><?php endif; ?>
        </form>

        <div class="tabs">
            <?php foreach ($filters as $k => $label): ?>
                <a href="?filter=<?= $k ?>&search=<?= urlencode($search) ?>" class="tab <?= $filter === $k ? 'active' : '' ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </div>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr><th><?= e(__('الاسم')) ?></th><th><?= e(__('اسم المستخدم')) ?></th><th><?= e(__('الاشتراك')) ?></th><th><?= e(__('من')) ?></th><th><?= e(__('إلى')) ?></th><th><?= e(__('الحالة')) ?></th><th><?= e(__('الهاتف')) ?></th><th><?= e(__('إجراءات')) ?></th></tr>
                </thead>
                <tbody>
                <?php if ($members): ?>
                    <?php foreach ($members as $m): ?>
                        <tr>
                            <td><?= e($m['full_name']) ?></td>
                            <td dir="ltr" class="text-right"><?= e($m['username']) ?></td>
                            <td><span style="color: <?= GOAL_COLORS[$m['subscription_type']] ?>"><?= GOALS[$m['subscription_type']] ?></span></td>
                            <td><?= e($m['subscription_start']) ?></td>
                            <td><?= e($m['subscription_end']) ?></td>
                            <td><?= subscription_badge($m['subscription_end']) ?></td>
                            <td dir="ltr" class="text-right"><?= e($m['phone'] ?: '—') ?></td>
                            <td class="actions">
                                <a href="?edit=<?= $m['id'] ?>" class="btn btn-edit btn-sm"><?= e(__('تعديل')) ?></a>
                                <?= post_button(__('تجديد'), ['action' => 'renew', 'id' => $m['id']], 'btn btn-primary btn-sm') ?>
                                <?= post_button(__('حذف'), ['action' => 'delete', 'id' => $m['id']], 'btn btn-danger btn-sm',
                                    __('حذف هذا المشترك وكل بياناته (القياسات، التقييمات، التذاكر)؟')) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="empty-cell">
                        <?= e(__('لا يوجد مشتركون')) ?> <?= $search !== '' ? __('مطابقون لـ "') . e($search) . '"' : '' ?>
                    </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
