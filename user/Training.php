<?php
// =====================================================
// user/Training.php — Weekly workout schedule + meals
// Reads what the coach added in admin/Workouts.php and admin/NPM.php
// for the subscriber's own subscription type.
// =====================================================
require_once '../database/config.php';
$me   = require_user($conn);
$type = $me['subscription_type'];
$sub  = subscription_state($me['subscription_end']);

$today        = (int) date('N');               // 1 = Monday … 7 = Sunday
$selected_day = (int) ($_GET['day'] ?? $today);
if (!isset(WEEK_DAYS[$selected_day])) $selected_day = $today;

// Whole week for this subscription type, grouped by day
$week = array_fill_keys(array_keys(WEEK_DAYS), []);
foreach (db_all($conn,
    "SELECT * FROM WorkoutPlans WHERE subscription_type = ? ORDER BY day_of_week, id", 's', [$type]) as $row) {
    $week[(int) $row['day_of_week']][] = $row;
}
$exercises = $week[$selected_day];
$muscles   = array_unique(array_map(fn($x) => MUSCLES[$x['muscle_group']] ?? $x['muscle_group'], $exercises));

// Meals: every-day meals + meals for this specific day
$meals = db_all($conn,
    "SELECT * FROM nutrition_plans
     WHERE plan_type = ? AND (day_of_week IS NULL OR day_of_week = ?)
     ORDER BY id", 'si', [$type, $selected_day]);

$page_title = __('الجدول التدريبي');
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-title">
        <?= e(__('📅 جدولك الأسبوعي —')) ?>
        <span style="color: <?= GOAL_COLORS[$type] ?>;"><?= GOALS[$type] ?></span>
    </div>

    <?php if ($sub['state'] === 'expired'): ?>
        <div class="card">
            <h3><?= e(__('⛔ اشتراكك منتهي')) ?></h3>
            <p class="muted"><?= e(__('انتهى اشتراكك بتاريخ')) ?> <?= e($me['subscription_end']) ?><?= e(__('. تواصل مع المدرب من صفحة')) ?>
               <a href="Support.php" class="accent-link"><?= e(__('الدعم الفني')) ?></a> <?= e(__('لتجديد الاشتراك واستعادة جدولك.')) ?></p>
        </div>
    <?php else: ?>

    <!-- Day tabs -->
    <div class="day-tabs">
        <?php foreach (WEEK_DAYS as $num => $name): ?>
            <a href="?day=<?= $num ?>"
               class="day-tab <?= $num === $selected_day ? 'active' : '' ?> <?= $week[$num] ? '' : 'rest' ?>">
                <?= $name ?>
                <?php if ($num === $today): ?><small><?= e(__('اليوم')) ?></small><?php endif; ?>
                <em><?= $week[$num] ? count($week[$num]) . __(' تمارين') : __('راحة') ?></em>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="two-col">
        <!-- Workouts -->
        <div class="card">
            <h3><?= e(__('💪 تمارين يوم')) ?> <?= WEEK_DAYS[$selected_day] ?>
                <?php if ($muscles): ?> — <span class="muted"><?= e(implode(__('، '), $muscles)) ?></span><?php endif; ?>
            </h3>
            <?php if ($exercises): ?>
                <?php foreach ($exercises as $w): ?>
                    <div class="task-item">
                        <span><?= e(__((string) $w['exercise_name'])) ?></span>
                        <span class="tag"><?= e(__((string) $w['sets_reps'])) ?></span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="empty-state"><?= e(__('😴 يوم راحة — الاستشفاء جزء من التمرين.')) ?></p>
            <?php endif; ?>
        </div>

        <!-- Meals -->
        <div class="card">
            <h3><?= e(__('🥗 النظام الغذائي')) ?></h3>
            <?php if ($meals): ?>
                <?php foreach ($meals as $m): ?>
                    <div class="task-item meal-item">
                        <span class="meal-title"><?= e(__((string) $m['meal_name'])) ?></span>
                        <span class="meal-content"><?= nl2br(e(__((string) $m['details']))) ?></span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="empty-state"><?= e(__('لم يضف المدرب وجبات لهذا النظام بعد.')) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Embedded videos -->
    <?php $videos = array_filter($exercises, fn($x) => youtube_id($x['video_url'])); ?>
    <?php if ($videos): ?>
        <div class="card">
            <h3><?= e(__('🎥 فيديوهات توضيحية')) ?></h3>
            <div class="video-grid">
                <?php foreach ($videos as $v): ?>
                    <div class="video-card">
                        <div class="video-frame">
                            <iframe src="https://www.youtube-nocookie.com/embed/<?= e(youtube_id($v['video_url'])) ?>"
                                    title="<?= e(__((string) $v['exercise_name'])) ?>" loading="lazy" allowfullscreen
                                    allow="accelerometer; encrypted-media; gyroscope; picture-in-picture"></iframe>
                        </div>
                        <div class="video-info">
                            <h4><?= e(__((string) $v['exercise_name'])) ?></h4>
                            <p><?= e(MUSCLES[$v['muscle_group']] ?? '') ?> • <?= e(__((string) $v['sets_reps'])) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php endif; ?>
</main>
<?php include '../includes/footer.php'; ?>
