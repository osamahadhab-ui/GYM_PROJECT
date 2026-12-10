<?php
// =====================================================
// admin/Workouts.php — Weekly workout schedule per subscription type
// Subscribers see these on user/Training.php
// =====================================================
require_once '../database/config.php';
require_admin($conn);

$type = $_GET['type'] ?? 'bulking';
if (!isset(GOALS[$type])) $type = 'bulking';

$action = $_POST['action'] ?? '';
$form   = ['exercise_name' => '', 'muscle_group' => '', 'sets_reps' => '', 'video_url' => '',
           'subscription_type' => $type, 'day_of_week' => ''];
$error  = '';

// ---- ADD ----
if ($action === 'add') {
    foreach ($form as $k => $_) $form[$k] = trim($_POST[$k] ?? '');
    $day = (int) $form['day_of_week'];

    if ($form['exercise_name'] === '' || $form['sets_reps'] === '') {
        $error = __('اسم التمرين والتكرارات مطلوبة.');
    } elseif (!isset(MUSCLES[$form['muscle_group']])) {
        $error = __('اختر العضلة المستهدفة.');
    } elseif (!isset(GOALS[$form['subscription_type']])) {
        $error = __('نوع الاشتراك غير صالح.');
    } elseif (!isset(WEEK_DAYS[$day])) {
        $error = __('اختر يوم التمرين.');
    } elseif ($form['video_url'] !== '' && !youtube_id($form['video_url'])) {
        $error = __('رابط الفيديو يجب أن يكون رابط يوتيوب صحيح (youtube.com أو youtu.be).');
    } else {
        db_exec($conn,
            "INSERT INTO WorkoutPlans (subscription_type, day_of_week, muscle_group, exercise_name, sets_reps, video_url)
             VALUES (?,?,?,?,?,?)",
            'sissss',
            [$form['subscription_type'], $day, $form['muscle_group'], $form['exercise_name'],
             $form['sets_reps'], $form['video_url'] !== '' ? $form['video_url'] : null]);
        flash(__('تم إضافة التمرين إلى جدول ') . GOALS[$form['subscription_type']] . __(' يوم ') . WEEK_DAYS[$day] . '.');
        redirect('Workouts.php?type=' . $form['subscription_type']);
    }
}

// ---- DELETE ----
if ($action === 'delete') {
    db_exec($conn, "DELETE FROM WorkoutPlans WHERE id = ?", 'i', [(int) ($_POST['id'] ?? 0)]);
    flash(__('تم حذف التمرين.'));
    redirect('Workouts.php?type=' . $type);
}

// ---- FETCH the selected type's week ----
$week = array_fill_keys(array_keys(WEEK_DAYS), []);
foreach (db_all($conn, "SELECT * FROM WorkoutPlans WHERE subscription_type = ? ORDER BY day_of_week, id", 's', [$type]) as $row) {
    $week[(int) $row['day_of_week']][] = $row;
}
$counts = [];
foreach (db_all($conn, "SELECT subscription_type, COUNT(*) AS n FROM WorkoutPlans GROUP BY subscription_type") as $r) {
    $counts[$r['subscription_type']] = (int) $r['n'];
}

$page_title = __('الجدول التدريبي');
$area = 'admin';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-title"><?= e(__('💪 إدارة الجدول التدريبي الأسبوعي')) ?></div>

    <?= render_flash() ?>

    <!-- Add exercise -->
    <div class="card">
        <h3><?= e(__('➕ إضافة تمرين')) ?></h3>
        <?= alert_box($error, true) ?>
        <form method="POST" action="Workouts.php?type=<?= $type ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <div class="form-grid">
                <div class="form-group">
                    <label><?= e(__('نوع الاشتراك *')) ?></label>
                    <select name="subscription_type" required>
                        <?php foreach (GOALS as $k => $label): ?>
                            <option value="<?= $k ?>" <?= $form['subscription_type'] === $k ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><?= e(__('اليوم *')) ?></label>
                    <select name="day_of_week" required>
                        <option value=""><?= e(__('— اختر —')) ?></option>
                        <?php foreach (WEEK_DAYS as $num => $name): ?>
                            <option value="<?= $num ?>" <?= (string) $form['day_of_week'] === (string) $num ? 'selected' : '' ?>><?= $name ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><?= e(__('العضلة المستهدفة *')) ?></label>
                    <select name="muscle_group" required>
                        <option value=""><?= e(__('— اختر —')) ?></option>
                        <?php foreach (MUSCLES as $k => $label): ?>
                            <option value="<?= $k ?>" <?= $form['muscle_group'] === $k ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><?= e(__('اسم التمرين *')) ?></label>
                    <input type="text" name="exercise_name" maxlength="100" value="<?= e($form['exercise_name']) ?>" placeholder="<?= e(__('مثلاً: بنش بريس مستوي')) ?>" required>
                </div>
                <div class="form-group">
                    <label><?= e(__('التكرارات والجولات *')) ?></label>
                    <input type="text" name="sets_reps" maxlength="100" value="<?= e($form['sets_reps']) ?>" placeholder="<?= e(__('مثلاً: 4 جولات × 12 تكرار')) ?>" required>
                </div>
                <div class="form-group">
                    <label><?= e(__('رابط فيديو يوتيوب (اختياري)')) ?></label>
                    <input type="url" name="video_url" maxlength="255" value="<?= e($form['video_url']) ?>" placeholder="https://www.youtube.com/watch?v=...">
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><?= e(__('حفظ التمرين')) ?></button>
        </form>
    </div>

    <!-- Type tabs -->
    <div class="tabs">
        <?php foreach (GOALS as $k => $label): ?>
            <a href="?type=<?= $k ?>" class="tab <?= $k === $type ? 'active' : '' ?>"><?= $label ?> (<?= $counts[$k] ?? 0 ?>)</a>
        <?php endforeach; ?>
    </div>

    <!-- Week view -->
    <div class="week-grid">
        <?php foreach (WEEK_DAYS as $num => $name): ?>
            <div class="card day-card <?= $week[$num] ? '' : 'rest-day' ?>">
                <h3><?= $name ?> <small class="muted"><?= $week[$num] ? count($week[$num]) . __(' تمارين') : __('راحة') ?></small></h3>
                <?php foreach ($week[$num] as $w): ?>
                    <div class="exercise-row">
                        <div>
                            <strong><?= e(__((string) $w['exercise_name'])) ?></strong>
                            <div class="muted small">
                                <?= e(MUSCLES[$w['muscle_group']] ?? $w['muscle_group']) ?> • <?= e(__((string) $w['sets_reps'])) ?>
                                <?php if ($w['video_url']): ?> • <a href="<?= e($w['video_url']) ?>" target="_blank" rel="noopener" class="accent-link"><?= e(__('🎥 فيديو')) ?></a><?php endif; ?>
                            </div>
                        </div>
                        <?= post_button('✕', ['action' => 'delete', 'id' => $w['id']], 'btn btn-danger btn-sm', __('حذف هذا التمرين؟')) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
