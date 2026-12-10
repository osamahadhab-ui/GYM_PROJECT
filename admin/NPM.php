<?php
// =====================================================
// admin/NPM.php — Nutrition Plan Management
// Subscribers see these meals on user/Training.php
// =====================================================
require_once '../database/config.php';
require_admin($conn);

$filter = $_GET['type'] ?? '';
if (!isset(GOALS[$filter])) $filter = '';

$action = $_POST['action'] ?? '';
$form   = ['meal_name' => '', 'plan_type' => $filter ?: 'bulking', 'day_of_week' => '', 'details' => ''];
$error  = '';

// ---- ADD ----
if ($action === 'add') {
    foreach ($form as $k => $_) $form[$k] = trim($_POST[$k] ?? '');
    $day = $form['day_of_week'] === '' ? null : (int) $form['day_of_week'];

    if ($form['meal_name'] === '' || $form['details'] === '') {
        $error = __('اسم الوجبة والتفاصيل مطلوبان.');
    } elseif (!isset(GOALS[$form['plan_type']])) {
        $error = __('نوع النظام غير صالح.');
    } elseif ($day !== null && !isset(WEEK_DAYS[$day])) {
        $error = __('اليوم غير صالح.');
    } else {
        db_exec($conn, "INSERT INTO nutrition_plans (plan_type, day_of_week, meal_name, details) VALUES (?,?,?,?)",
            'siss', [$form['plan_type'], $day, $form['meal_name'], $form['details']]);
        flash(__('تم إضافة الوجبة بنجاح!'));
        redirect('NPM.php' . ($filter ? "?type=$filter" : ''));
    }
}

// ---- DELETE (POST + CSRF) ----
if ($action === 'delete') {
    db_exec($conn, "DELETE FROM nutrition_plans WHERE id = ?", 'i', [(int) ($_POST['id'] ?? 0)]);
    flash(__('تم حذف الوجبة.'));
    redirect('NPM.php' . ($filter ? "?type=$filter" : ''));
}

// ---- FETCH ----
$plans = $filter
    ? db_all($conn, "SELECT * FROM nutrition_plans WHERE plan_type = ? ORDER BY plan_type, day_of_week IS NOT NULL, day_of_week, id", 's', [$filter])
    : db_all($conn, "SELECT * FROM nutrition_plans ORDER BY plan_type, day_of_week IS NOT NULL, day_of_week, id");

$page_title = __('خطط التغذية');
$area = 'admin';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-title"><?= e(__('🥗 إدارة خطط التغذية')) ?></div>

    <?= render_flash() ?>

    <!-- Add meal -->
    <div class="card">
        <h3><?= e(__('➕ إضافة وجبة جديدة')) ?></h3>
        <?= alert_box($error, true) ?>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <div class="form-grid">
                <div class="form-group">
                    <label><?= e(__('اسم الوجبة *')) ?></label>
                    <input type="text" name="meal_name" maxlength="100" value="<?= e($form['meal_name']) ?>" placeholder="<?= e(__('مثلاً: الإفطار')) ?>" required>
                </div>
                <div class="form-group">
                    <label><?= e(__('نوع النظام *')) ?></label>
                    <select name="plan_type">
                        <?php foreach (GOALS as $k => $label): ?>
                            <option value="<?= $k ?>" <?= $form['plan_type'] === $k ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><?= e(__('اليوم')) ?></label>
                    <select name="day_of_week">
                        <option value=""><?= e(__('كل الأيام')) ?></option>
                        <?php foreach (WEEK_DAYS as $num => $name): ?>
                            <option value="<?= $num ?>" <?= (string) $form['day_of_week'] === (string) $num ? 'selected' : '' ?>><?= $name ?> <?= e(__('فقط')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label><?= e(__('مكونات الوجبة *')) ?></label>
                    <textarea name="details" placeholder="<?= e(__('مثلاً: 100 جرام شوفان + 4 بياض بيض + موزة')) ?>" required><?= e($form['details']) ?></textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><?= e(__('حفظ الوجبة')) ?></button>
        </form>
    </div>

    <!-- Filter -->
    <div class="tabs">
        <a href="NPM.php" class="tab <?= $filter === '' ? 'active' : '' ?>"><?= e(__('الكل')) ?></a>
        <?php foreach (GOALS as $k => $label): ?>
            <a href="?type=<?= $k ?>" class="tab <?= $filter === $k ? 'active' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>

    <!-- Plans list -->
    <div class="card">
        <h3><?= e(__('📋 الوجبات (')) ?><?= count($plans) ?>)</h3>
        <?php if ($plans): ?>
            <?php foreach ($plans as $p): ?>
                <?php $color = GOAL_COLORS[$p['plan_type']]; ?>
                <div class="plan-card">
                    <div class="plan-info">
                        <h4><?= e(__((string) $p['meal_name'])) ?>
                            <small class="muted">— <?= $p['day_of_week'] === null ? __('كل الأيام') : WEEK_DAYS[(int) $p['day_of_week']] . __(' فقط') ?></small>
                        </h4>
                        <p><?= nl2br(e(__((string) $p['details']))) ?></p>
                    </div>
                    <div class="plan-actions">
                        <span class="plan-tag" style="color: <?= $color ?>; border-color: <?= $color ?>55;"><?= GOALS[$p['plan_type']] ?></span>
                        <?= post_button(__('حذف'), ['action' => 'delete', 'id' => $p['id']], 'btn btn-danger btn-sm', __('حذف هذه الوجبة؟')) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="muted"><?= e(__('لا توجد وجبات مضافة بعد.')) ?></p>
        <?php endif; ?>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
