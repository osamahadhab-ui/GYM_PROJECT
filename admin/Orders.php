<?php
// =====================================================
// admin/Orders.php — Store orders (table: Sales)
// Flow: pending → confirmed → delivered   (or → cancelled)
// Stock is deducted when the order is placed (user/Store.php)
// and returned automatically when an order is cancelled.
// =====================================================
require_once '../database/config.php';
require_admin($conn);

$status_filter = $_GET['status'] ?? '';
if (!isset(ORDER_STATUSES[$status_filter])) $status_filter = '';
$back = 'Orders.php' . ($status_filter ? "?status=$status_filter" : '');

// ---- Change status ----
if (($_POST['action'] ?? '') === 'status') {
    $id  = (int) ($_POST['id'] ?? 0);
    $new = $_POST['status'] ?? '';

    mysqli_begin_transaction($conn);
    $order = db_one($conn, "SELECT * FROM Sales WHERE id = ? FOR UPDATE", 'i', [$id]);

    if (!$order) {
        mysqli_rollback($conn);
        flash(__('الطلب غير موجود.'), true);
    } elseif (!in_array($new, ORDER_TRANSITIONS[$order['order_status']], true)) {
        mysqli_rollback($conn);
        flash(__('لا يمكن نقل الطلب من «') . ORDER_STATUSES[$order['order_status']] . __('» إلى «') . (ORDER_STATUSES[$new] ?? $new) . '».', true);
    } else {
        db_exec($conn, "UPDATE Sales SET order_status = ? WHERE id = ?", 'si', [$new, $id]);
        if ($new === 'cancelled' && $order['product_id']) {
            // Return the reserved quantity to stock
            db_exec($conn, "UPDATE Products SET stock = stock + ? WHERE id = ?", 'ii', [$order['quantity'], $order['product_id']]);
        }
        mysqli_commit($conn);
        flash(__f('الطلب #%d أصبح: %s', $id, ORDER_STATUSES[$new]) . ($new === 'cancelled' ? __(' (أُعيدت الكمية للمخزون)') : ''));
    }
    redirect($back);
}

$orders = $status_filter
    ? db_all($conn, "SELECT * FROM Sales WHERE order_status = ? ORDER BY order_date DESC", 's', [$status_filter])
    : db_all($conn, "SELECT * FROM Sales ORDER BY FIELD(order_status, 'pending', 'confirmed', 'delivered', 'cancelled'), order_date DESC");

$counts = array_fill_keys(array_keys(ORDER_STATUSES), 0);
foreach (db_all($conn, "SELECT order_status, COUNT(*) AS n FROM Sales GROUP BY order_status") as $r) {
    $counts[$r['order_status']] = (int) $r['n'];
}
$revenue = db_value($conn, "SELECT COALESCE(SUM(total_price), 0) FROM Sales WHERE order_status = 'delivered'");

$button_labels = ['confirmed' => __('✔ تأكيد'), 'delivered' => __('🚚 تم التوصيل'), 'cancelled' => __('✕ إلغاء')];

$page_title = __('الطلبات');
$area = 'admin';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-title"><?= e(__('📦 إدارة الطلبات')) ?></div>

    <?= render_flash() ?>

    <div class="stats-grid">
        <?php foreach (ORDER_STATUSES as $k => $label): ?>
            <a href="?status=<?= $k ?>" class="stat-card <?= $status_filter === $k ? 'active' : '' ?>">
                <div class="stat-num"><?= $counts[$k] ?></div>
                <div class="stat-label"><?= $label ?></div>
            </a>
        <?php endforeach; ?>
        <div class="stat-card">
            <div class="stat-num stat-num-sm"><?= money($conn, $revenue) ?></div>
            <div class="stat-label"><?= e(__('إيرادات الطلبات المسلّمة')) ?></div>
        </div>
    </div>

    <div class="tabs">
        <a href="Orders.php" class="tab <?= $status_filter === '' ? 'active' : '' ?>"><?= e(__('كل الطلبات')) ?></a>
        <?php foreach (ORDER_STATUSES as $k => $label): ?>
            <a href="?status=<?= $k ?>" class="tab <?= $status_filter === $k ? 'active' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <h3><?= e(__('🧾 الطلبات (')) ?><?= count($orders) ?>)</h3>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr><th>#</th><th><?= e(__('التاريخ')) ?></th><th><?= e(__('المشترك')) ?></th><th><?= e(__('المنتج')) ?></th><th><?= e(__('الكمية')) ?></th><th><?= e(__('المجموع')) ?></th><th><?= e(__('العنوان / الهاتف')) ?></th><th><?= e(__('الحالة')) ?></th><th><?= e(__('إجراءات')) ?></th></tr>
                </thead>
                <tbody>
                <?php if ($orders): ?>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td><?= $o['id'] ?></td>
                            <td><bdi dir="ltr"><?= e(date('Y-m-d H:i', strtotime($o['order_date']))) ?></bdi></td>
                            <td><?= e($o['customer_name']) ?><?= $o['user_id'] ? '' : __(' <small class="muted">(حساب محذوف)</small>') ?></td>
                            <td><?= e(__((string) $o['product_name'])) ?></td>
                            <td><?= (int) $o['quantity'] ?></td>
                            <td><?= money($conn, $o['total_price']) ?></td>
                            <td class="small"><?= e($o['shipping_address']) ?><br><span dir="ltr"><?= e($o['phone']) ?></span></td>
                            <td><span class="badge status-<?= $o['order_status'] ?>"><?= ORDER_STATUSES[$o['order_status']] ?></span></td>
                            <td class="actions">
                                <?php foreach (ORDER_TRANSITIONS[$o['order_status']] as $next): ?>
                                    <?= post_button($button_labels[$next], ['action' => 'status', 'id' => $o['id'], 'status' => $next],
                                        $next === 'cancelled' ? 'btn btn-danger btn-sm' : 'btn btn-primary btn-sm',
                                        $next === 'cancelled' ? __('إلغاء الطلب وإعادة الكمية للمخزون؟') : null) ?>
                                <?php endforeach; ?>
                                <?php if (!ORDER_TRANSITIONS[$o['order_status']]): ?><span class="muted">—</span><?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="9" class="empty-cell"><?= e(__('لا توجد طلبات.')) ?></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
