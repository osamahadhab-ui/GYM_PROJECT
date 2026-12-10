<?php
// =====================================================
// admin/Dashboard.php — Coach overview
// =====================================================
require_once '../database/config.php';
$admin = require_admin($conn);

// ---- Quick renew from the "expiring soon" list ----
if (($_POST['action'] ?? '') === 'renew') {
    $new_end = renew_subscription($conn, (int) ($_POST['id'] ?? 0));
    flash($new_end ? __f('تم تجديد الاشتراك حتى %s.', $new_end) : __('المشترك غير موجود.'), !$new_end);
    redirect('Dashboard.php');
}

$today     = date('Y-m-d');
$warn_limit = date('Y-m-d', strtotime('+' . EXPIRY_WARNING_DAYS . ' days'));

$stats = [
    ['num' => db_value($conn, "SELECT COUNT(*) FROM subscribers"), 'label' => __('إجمالي المشتركين')],
    ['num' => db_value($conn, "SELECT COUNT(*) FROM subscribers WHERE subscription_end >= ?", 's', [$today]), 'label' => __('اشتراكات فعّالة')],
    ['num' => db_value($conn, "SELECT COUNT(*) FROM subscribers WHERE created_at >= ?", 's', [date('Y-m-d', strtotime('-30 days'))]), 'label' => __('مشتركون جدد (30 يوم)')],
    ['num' => db_value($conn, "SELECT COUNT(*) FROM WorkoutPlans"), 'label' => __('تمارين في الجداول')],
    ['num' => db_value($conn, "SELECT COUNT(*) FROM nutrition_plans"), 'label' => __('وجبات في الخطط الغذائية')],
    ['num' => db_value($conn, "SELECT COUNT(*) FROM Products"), 'label' => __('منتجات في المتجر')],
    ['num' => db_value($conn, "SELECT COUNT(*) FROM Sales WHERE order_status = 'pending'"), 'label' => __('طلبات بانتظار التأكيد'), 'link' => 'Orders.php?status=pending'],
    ['num' => db_value($conn, "SELECT COUNT(*) FROM support_tickets WHERE status = 'open'"), 'label' => __('تذاكر دعم مفتوحة'), 'link' => 'Tickets.php'],
];

// Subscriptions ending within the warning window
$expiring = db_all($conn,
    "SELECT id, full_name, phone, subscription_type, subscription_end FROM subscribers
     WHERE subscription_end BETWEEN ? AND ? ORDER BY subscription_end", 'ss', [$today, $warn_limit]);

$expired_count = (int) db_value($conn, "SELECT COUNT(*) FROM subscribers WHERE subscription_end < ?", 's', [$today]);

$low_stock = db_all($conn, "SELECT id, name, stock FROM Products WHERE stock < 5 ORDER BY stock");

$recent_orders = db_all($conn, "SELECT * FROM Sales ORDER BY order_date DESC LIMIT 5");

$page_title = __('لوحة التحكم');
$area = 'admin';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-title"><?= e(__('📊 لوحة تحكم المدرب — أهلاً')) ?> <?= e(__($admin['name'])) ?></div>

    <?= render_flash() ?>

    <div class="stats-grid">
        <?php foreach ($stats as $s): ?>
            <<?= isset($s['link']) ? 'a href="' . $s['link'] . '"' : 'div' ?> class="stat-card">
                <div class="stat-num"><?= (int) $s['num'] ?></div>
                <div class="stat-label"><?= $s['label'] ?></div>
            </<?= isset($s['link']) ? 'a' : 'div' ?>>
        <?php endforeach; ?>
    </div>

    <!-- Expiring subscriptions -->
    <div class="card <?= $expiring ? 'card-warning' : '' ?>">
        <h3><?= e(__('⏳ اشتراكات تنتهي خلال')) ?> <?= EXPIRY_WARNING_DAYS ?> <?= e(__('أيام (')) ?><?= count($expiring) ?>)</h3>
        <?php if ($expiring): ?>
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th><?= e(__('المشترك')) ?></th><th><?= e(__('الهاتف')) ?></th><th><?= e(__('الاشتراك')) ?></th><th><?= e(__('ينتهي في')) ?></th><th><?= e(__('الحالة')) ?></th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($expiring as $m): ?>
                        <tr>
                            <td><?= e($m['full_name']) ?></td>
                            <td><?= e($m['phone'] ?: '—') ?></td>
                            <td><?= GOALS[$m['subscription_type']] ?></td>
                            <td><?= e($m['subscription_end']) ?></td>
                            <td><?= subscription_badge($m['subscription_end']) ?></td>
                            <td><?= post_button(__('تجديد ') . SUBSCRIPTION_DAYS . __(' يوم'),
                                    ['action' => 'renew', 'id' => $m['id']],
                                    'btn btn-primary btn-sm') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="muted"><?= e(__('لا توجد اشتراكات تنتهي هذا الأسبوع ✅')) ?></p>
        <?php endif; ?>
        <?php if ($expired_count): ?>
            <p class="muted" style="margin-top: 12px;">
                <?= e(__('⚠️ يوجد')) ?> <?= $expired_count ?> <?= e(__('اشتراك منتهٍ —')) ?>
                <a href="SubscriberM.php?filter=expired" class="accent-link"><?= e(__('عرضها')) ?></a>
            </p>
        <?php endif; ?>
    </div>

    <div class="two-col">
        <!-- Recent orders -->
        <div class="card">
            <h3><?= e(__('📦 آخر الطلبات')) ?></h3>
            <?php if ($recent_orders): ?>
                <table class="data-table">
                    <tbody>
                    <?php foreach ($recent_orders as $o): ?>
                        <tr>
                            <td>#<?= $o['id'] ?></td>
                            <td><?= e($o['customer_name']) ?></td>
                            <td><?= e(__((string) $o['product_name'])) ?> ×<?= (int) $o['quantity'] ?></td>
                            <td><span class="badge status-<?= $o['order_status'] ?>"><?= ORDER_STATUSES[$o['order_status']] ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <a href="Orders.php" class="accent-link" style="display:inline-block; margin-top: 12px;"><?= e(__('كل الطلبات ←')) ?></a>
            <?php else: ?>
                <p class="muted"><?= e(__('لا توجد طلبات بعد.')) ?></p>
            <?php endif; ?>
        </div>

        <!-- Low stock -->
        <div class="card">
            <h3><?= e(__('📉 مخزون منخفض')) ?></h3>
            <?php if ($low_stock): ?>
                <?php foreach ($low_stock as $p): ?>
                    <div class="list-row">
                        <span><?= e(__((string) $p['name'])) ?></span>
                        <span class="badge <?= $p['stock'] == 0 ? 'badge-expired' : 'badge-low' ?>"><?= (int) $p['stock'] ?> <?= e(__('متبقي')) ?></span>
                    </div>
                <?php endforeach; ?>
                <a href="StoreManagement.php" class="accent-link" style="display:inline-block; margin-top: 12px;"><?= e(__('إدارة المنتجات ←')) ?></a>
            <?php else: ?>
                <p class="muted"><?= e(__('كل المنتجات متوفرة بكمية كافية ✅')) ?></p>
            <?php endif; ?>
        </div>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
