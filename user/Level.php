<?php
// =====================================================
// user/Level.php — Body measurements (saved in Progress),
// weight chart (Chart.js) and BMI / calorie calculator
// =====================================================
require_once '../database/config.php';
$me = require_user($conn);

// ---- Save a new measurement ----
if (($_POST['action'] ?? '') === 'add') {
    $weight = (float) ($_POST['weight'] ?? 0);
    $fat    = ($_POST['fat']   ?? '') !== '' ? (float) $_POST['fat']   : null;
    $waist  = ($_POST['waist'] ?? '') !== '' ? (float) $_POST['waist'] : null;

    if ($weight < 25 || $weight > 350) {
        flash(__('أدخل وزناً صحيحاً بين 25 و 350 كغم.'), true);
    } elseif ($fat !== null && ($fat < 2 || $fat > 70)) {
        flash(__('نسبة الدهون يجب أن تكون بين 2 و 70%.'), true);
    } elseif ($waist !== null && ($waist < 30 || $waist > 250)) {
        flash(__('محيط الخصر يجب أن يكون بين 30 و 250 سم.'), true);
    } else {
        db_exec($conn, "INSERT INTO Progress (user_id, weight, body_fat, waistline) VALUES (?,?,?,?)",
            'iddd', [$me['id'], $weight, $fat, $waist]);
        flash(__('تم حفظ القياسات بنجاح!'));
    }
    redirect('Level.php');
}

// ---- Delete one of MY measurements ----
if (($_POST['action'] ?? '') === 'delete') {
    db_exec($conn, "DELETE FROM Progress WHERE id = ? AND user_id = ?", 'ii', [(int) $_POST['id'], $me['id']]);
    flash(__('تم حذف القراءة.'));
    redirect('Level.php');
}

// ---- History (oldest → newest) ----
$history  = db_all($conn, "SELECT * FROM Progress WHERE user_id = ? ORDER BY log_date, id", 'i', [$me['id']]);
$latest   = $history ? $history[count($history) - 1] : null;
$previous = count($history) > 1 ? $history[count($history) - 2] : null;
$first    = $history[0] ?? null;

// Tip based on the last two readings (direction judged against the subscriber's goal)
$tip = __('سجّل أول قياس لك لنبدأ بمتابعة تقدمك.');
$tip_class = 'neutral';
if ($latest && $previous) {
    $diff = round($latest['weight'] - $previous['weight'], 2);
    $want_gain = $me['subscription_type'] === 'bulking';
    if ($diff == 0) {
        $tip = __('وزنك ثابت منذ آخر قراءة، حافظ على نشاطك للوصول لهدفك.');
    } else {
        $good = $want_gain ? $diff > 0 : $diff < 0;
        $tip  = ($diff > 0 ? __('زاد وزنك ') : __('نقص وزنك ')) . '<strong>' . fmt_num(abs($diff)) . __(' كغم</strong> منذ آخر قراءة. ')
              . ($good ? __('أحسنت، أنت تسير نحو هدفك! 💪') : __('التزم أكثر بالجدول الغذائي لتعود لمسار هدفك.'));
        $tip_class = $good ? 'good' : 'bad';
    }
} elseif ($latest) {
    $tip = __('تم تسجيل أول قراءة. سجّل قياساتك أسبوعياً لترى الرسم البياني يتطور.');
}

// Data for the chart
$chart_labels  = array_map(fn($r) => date('Y-m-d', strtotime($r['log_date'])), $history);
$chart_weights = array_map(fn($r) => (float) $r['weight'], $history);

$page_title = __('تطور المستوى');
$extra_head = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-title"><?= e(__('📈 متابعة تطور المستوى')) ?></div>

    <?= render_flash() ?>

    <div class="two-col">
        <!-- Input form -->
        <div class="card">
            <h3><?= e(__('📝 تسجيل قياس جديد')) ?></h3>
            <form method="POST" action="Level.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label><?= e(__('الوزن الحالي (كغم) *')) ?></label>
                    <input type="number" name="weight" step="0.1" min="25" max="350" required
                           value="<?= $latest ? fmt_num($latest['weight']) : '' ?>">
                </div>
                <div class="form-group">
                    <label><?= e(__('نسبة الدهون (%)')) ?></label>
                    <input type="number" name="fat" step="0.1" min="2" max="70"
                           value="<?= $latest && $latest['body_fat'] !== null ? fmt_num($latest['body_fat']) : '' ?>">
                </div>
                <div class="form-group">
                    <label><?= e(__('محيط الخصر (سم)')) ?></label>
                    <input type="number" name="waist" step="0.5" min="30" max="250"
                           value="<?= $latest && $latest['waistline'] !== null ? fmt_num($latest['waistline']) : '' ?>">
                </div>
                <button type="submit" class="btn btn-primary btn-full"><?= e(__('حفظ القياسات')) ?></button>
            </form>
        </div>

        <!-- Summary -->
        <div class="card">
            <h3><?= e(__('📊 الملخص الحالي')) ?></h3>
            <div class="stat-row">
                <span class="label"><?= e(__('الوزن الحالي')) ?></span>
                <span class="value"><?= $latest ? fmt_num($latest['weight']) . __(' كغم') : '—' ?></span>
            </div>
            <div class="stat-row">
                <span class="label"><?= e(__('نسبة الدهون')) ?></span>
                <span class="value"><?= $latest && $latest['body_fat'] !== null ? fmt_num($latest['body_fat']) . '%' : '—' ?></span>
            </div>
            <div class="stat-row">
                <span class="label"><?= e(__('محيط الخصر')) ?></span>
                <span class="value"><?= $latest && $latest['waistline'] !== null ? fmt_num($latest['waistline']) . __(' سم') : '—' ?></span>
            </div>
            <div class="stat-row">
                <span class="label"><?= e(__('التغيّر منذ البداية')) ?></span>
                <span class="value">
                    <?php if ($first && $latest && $first !== $latest):
                        $total = round($latest['weight'] - $first['weight'], 2); ?>
                        <bdi dir="ltr"><?= ($total > 0 ? '+' : '') . fmt_num($total) ?></bdi> <?= e(__('كغم')) ?>
                    <?php else: ?>—<?php endif; ?>
                </span>
            </div>

            <div class="tip-box tip-<?= $tip_class ?>" style="margin-top: 18px;"><?= $tip ?></div>
        </div>
    </div>

    <!-- Weight chart -->
    <div class="card">
        <h3><?= e(__('📉 تطور الوزن (كغم)')) ?></h3>
        <?php if (count($history) >= 2): ?>
            <div class="chart-wrap"><canvas id="weightChart" aria-label="<?= e(__('رسم بياني لتطور الوزن')) ?>" role="img"></canvas></div>
        <?php else: ?>
            <p class="empty-state"><?= e(__('يظهر الرسم البياني بعد تسجيل قراءتين على الأقل.')) ?></p>
        <?php endif; ?>
    </div>

    <!-- History table (also the accessible view of the chart) -->
    <?php if ($history): ?>
    <div class="card">
        <h3><?= e(__('🗂️ سجل القياسات (')) ?><?= count($history) ?>)</h3>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr><th><?= e(__('التاريخ')) ?></th><th><?= e(__('الوزن')) ?></th><th><?= e(__('الدهون')) ?></th><th><?= e(__('الخصر')) ?></th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach (array_reverse($history) as $r): ?>
                    <tr>
                        <td><bdi dir="ltr"><?= e(date('Y-m-d H:i', strtotime($r['log_date']))) ?></bdi></td>
                        <td><?= fmt_num($r['weight']) ?> <?= e(__('كغم')) ?></td>
                        <td><?= $r['body_fat']  !== null ? fmt_num($r['body_fat']) . '%' : '—' ?></td>
                        <td><?= $r['waistline'] !== null ? fmt_num($r['waistline']) . __(' سم') : '—' ?></td>
                        <td><?= post_button(__('حذف'), ['action' => 'delete', 'id' => $r['id']], 'btn btn-danger btn-sm', __('حذف هذه القراءة؟')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- BMI & calories calculator -->
    <div class="card">
        <h3><?= e(__('🧮 حاسبة BMI والسعرات اليومية')) ?></h3>
        <div class="calc-grid">
            <div class="form-group">
                <label><?= e(__('الطول (سم)')) ?></label>
                <input type="number" id="calcHeight" min="100" max="250" step="0.5" value="<?= e($me['height_cm'] !== null ? fmt_num($me['height_cm']) : '') ?>">
            </div>
            <div class="form-group">
                <label><?= e(__('الوزن (كغم)')) ?></label>
                <input type="number" id="calcWeight" min="25" max="350" step="0.1" value="<?= $latest ? fmt_num($latest['weight']) : '' ?>">
            </div>
            <div class="form-group">
                <label><?= e(__('العمر')) ?></label>
                <input type="number" id="calcAge" min="10" max="100" value="<?= e($me['age'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label><?= e(__('الجنس')) ?></label>
                <select id="calcGender">
                    <option value="m" <?= $me['gender'] !== 'f' ? 'selected' : '' ?>><?= e(__('ذكر')) ?></option>
                    <option value="f" <?= $me['gender'] === 'f' ? 'selected' : '' ?>><?= e(__('أنثى')) ?></option>
                </select>
            </div>
            <div class="form-group">
                <label><?= e(__('مستوى النشاط')) ?></label>
                <select id="calcActivity">
                    <option value="1.2"><?= e(__('قليل الحركة')) ?></option>
                    <option value="1.375"><?= e(__('1-3 أيام تمرين')) ?></option>
                    <option value="1.55" selected><?= e(__('3-5 أيام تمرين')) ?></option>
                    <option value="1.725"><?= e(__('6-7 أيام تمرين')) ?></option>
                </select>
            </div>
            <div class="form-group">
                <label><?= e(__('الهدف')) ?></label>
                <select id="calcGoal">
                    <?php foreach (GOALS as $k => $label): ?>
                        <option value="<?= $k ?>" <?= $k === $me['subscription_type'] ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="calc-results" id="calcResults">
            <p class="muted"><?= e(__('أدخل الطول والوزن والعمر لعرض النتائج.')) ?></p>
        </div>
        <p class="hint"><?= e(__('💡 يمكنك حفظ طولك من صفحة')) ?> <a href="Settings.php" class="accent-link"><?= e(__('الإعدادات')) ?></a> <?= e(__('ليظهر هنا تلقائياً. الأرقام تقديرية (معادلة Mifflin-St Jeor).')) ?></p>
    </div>
</main>

<?php ob_start(); ?>
<script>
<?php if (count($history) >= 2): ?>
// ---------- Weight chart ----------
new Chart(document.getElementById('weightChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($chart_labels) ?>,
        datasets: [{
            label: <?= js_t('الوزن') ?>,
            data: <?= json_encode($chart_weights) ?>,
            borderColor: '#ff4500',
            backgroundColor: 'rgba(255, 69, 0, 0.10)',
            borderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6,
            pointBackgroundColor: '#ff4500',
            pointBorderColor: '#191919',
            pointBorderWidth: 2,
            tension: 0.25,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { display: false },
            tooltip: {
                rtl: <?= is_rtl() ? 'true' : 'false' ?>,
                displayColors: false,
                callbacks: { label: ctx => ctx.parsed.y + ' ' + <?= js_t('كغم') ?> }
            }
        },
        scales: {
            x: { ticks: { color: '#b0b0b0', maxRotation: 0, autoSkip: true }, grid: { display: false } },
            y: { ticks: { color: '#b0b0b0' }, grid: { color: 'rgba(255,255,255,0.06)' } }
        }
    }
});
<?php endif; ?>

// ---------- BMI & calories ----------
(function () {
    const ids = ['calcHeight', 'calcWeight', 'calcAge', 'calcGender', 'calcActivity', 'calcGoal'];
    const el  = Object.fromEntries(ids.map(id => [id, document.getElementById(id)]));
    const out = document.getElementById('calcResults');
    const goalAdjust = { fitness: 0, bulking: 300, shredding: -500 };
    const goalText   = { fitness: <?= js_t('للحفاظ على وزنك') ?>, bulking: <?= js_t('لزيادة الكتلة العضلية') ?>, shredding: <?= js_t('لخسارة الدهون') ?> };

    function bmiCategory(bmi) {
        if (bmi < 18.5) return [<?= js_t('نقص في الوزن') ?>, 'bad'];
        if (bmi < 25)   return [<?= js_t('وزن طبيعي') ?>, 'good'];
        if (bmi < 30)   return [<?= js_t('زيادة في الوزن') ?>, 'warn'];
        return [<?= js_t('سمنة') ?>, 'bad'];
    }

    function calculate() {
        const h = parseFloat(el.calcHeight.value), w = parseFloat(el.calcWeight.value), age = parseInt(el.calcAge.value, 10);
        if (!(h >= 100 && w >= 25 && age >= 10)) {
            out.innerHTML = '<p class="muted">' + <?= js_t('أدخل الطول والوزن والعمر لعرض النتائج.') ?> + '</p>';
            return;
        }
        const bmi  = w / Math.pow(h / 100, 2);
        const [cat, cls] = bmiCategory(bmi);
        const bmr  = 10 * w + 6.25 * h - 5 * age + (el.calcGender.value === 'm' ? 5 : -161);
        const tdee = bmr * parseFloat(el.calcActivity.value);
        const goal = el.calcGoal.value;
        const target  = Math.round(tdee + goalAdjust[goal]);
        const protein = Math.round(w * (goal === 'fitness' ? 1.6 : 2));

        out.innerHTML =
            '<div class="calc-box"><div class="calc-num">' + bmi.toFixed(1) + '</div><div class="calc-label">' + <?= js_t('مؤشر كتلة الجسم') ?> + '<br><span class="pill pill-' + cls + '">' + cat + '</span></div></div>' +
            '<div class="calc-box"><div class="calc-num">' + Math.round(tdee) + '</div><div class="calc-label">' + <?= js_t('سعرات الثبات اليومية') ?> + '</div></div>' +
            '<div class="calc-box highlight-box"><div class="calc-num">' + target + '</div><div class="calc-label">' + <?= js_t('سعراتك اليومية') ?> + ' ' + goalText[goal] + '</div></div>' +
            '<div class="calc-box"><div class="calc-num">' + protein + ' ' + <?= js_t('غ') ?> + '</div><div class="calc-label">' + <?= js_t('بروتين يومي مقترح') ?> + '</div></div>';
    }

    ids.forEach(id => el[id].addEventListener('input', calculate));
    calculate();
})();
</script>
<?php $extra_scripts = ob_get_clean(); ?>
<?php include '../includes/footer.php'; ?>
