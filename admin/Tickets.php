<?php
// =====================================================
// admin/Tickets.php — Answer subscribers' support tickets
// =====================================================
require_once '../database/config.php';
require_admin($conn);

$filter = $_GET['status'] ?? 'open';
if ($filter !== 'all' && !isset(TICKET_STATUSES[$filter])) $filter = 'open';
$back   = 'Tickets.php?status=' . $filter;
$action = $_POST['action'] ?? '';
$id     = (int) ($_POST['id'] ?? 0);

if ($action === 'reply') {
    $reply = trim($_POST['reply'] ?? '');
    if ($reply === '') {
        flash(__('اكتب نص الرد.'), true);
    } else {
        db_exec($conn, "UPDATE support_tickets SET admin_reply = ?, status = 'answered', replied_at = NOW() WHERE id = ?",
            'si', [$reply, $id]);
        flash(__f('تم إرسال الرد على التذكرة #%d.', $id));
    }
    redirect($back);
}
if ($action === 'close') {
    db_exec($conn, "UPDATE support_tickets SET status = 'closed' WHERE id = ?", 'i', [$id]);
    flash(__f('تم إغلاق التذكرة #%d.', $id));
    redirect($back);
}
if ($action === 'delete') {
    db_exec($conn, "DELETE FROM support_tickets WHERE id = ?", 'i', [$id]);
    flash(__f('تم حذف التذكرة #%d.', $id));
    redirect($back);
}

$sql = "SELECT t.*, s.full_name, s.phone FROM support_tickets t JOIN subscribers s ON s.id = t.user_id";
$tickets = $filter === 'all'
    ? db_all($conn, "$sql ORDER BY t.created_at DESC")
    : db_all($conn, "$sql WHERE t.status = ? ORDER BY t.created_at DESC", 's', [$filter]);

$page_title = __('تذاكر الدعم');
$area = 'admin';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-title"><?= e(__('📨 تذاكر الدعم الفني')) ?></div>

    <?= render_flash() ?>

    <div class="tabs">
        <?php foreach (TICKET_STATUSES + ['all' => __('الكل')] as $k => $label): ?>
            <a href="?status=<?= $k ?>" class="tab <?= $filter === $k ? 'active' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>

    <?php if (!$tickets): ?>
        <div class="card"><p class="muted"><?= e(__('لا توجد تذاكر في هذا القسم.')) ?></p></div>
    <?php endif; ?>

    <?php foreach ($tickets as $t): ?>
        <div class="card ticket-card">
            <div class="ticket-head">
                <h3>#<?= $t['id'] ?> — <?= e($t['subject']) ?></h3>
                <span class="badge ticket-<?= $t['status'] ?>"><?= TICKET_STATUSES[$t['status']] ?></span>
            </div>
            <p class="muted small">
                <?= e(__('من:')) ?> <strong><?= e($t['full_name']) ?></strong>
                <?php if ($t['phone']): ?> • <span dir="ltr"><?= e($t['phone']) ?></span><?php endif; ?>
                • <bdi dir="ltr"><?= e($t['created_at']) ?></bdi>
            </p>
            <p class="ticket-body"><?= nl2br(e($t['details'])) ?></p>

            <?php if ($t['admin_reply']): ?>
                <div class="ticket-reply"><strong><?= e(__('ردك:')) ?></strong><p><?= nl2br(e($t['admin_reply'])) ?></p></div>
            <?php endif; ?>

            <?php if ($t['status'] !== 'closed'): ?>
                <form method="POST" class="reply-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reply">
                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                    <textarea name="reply" placeholder="<?= e(__('اكتب ردك هنا...')) ?>" required><?= e($t['admin_reply'] ?? '') ?></textarea>
                    <button type="submit" class="btn btn-primary btn-sm"><?= $t['admin_reply'] ? __('تحديث الرد') : __('إرسال الرد') ?></button>
                </form>
            <?php endif; ?>

            <div class="btn-row" style="margin-top: 10px;">
                <?php if ($t['status'] !== 'closed'): ?>
                    <?= post_button(__('إغلاق التذكرة'), ['action' => 'close', 'id' => $t['id']], 'btn btn-ghost btn-sm') ?>
                <?php endif; ?>
                <?= post_button(__('حذف'), ['action' => 'delete', 'id' => $t['id']], 'btn btn-danger btn-sm', __('حذف هذه التذكرة نهائياً؟')) ?>
            </div>
        </div>
    <?php endforeach; ?>
</main>
<?php include '../includes/footer.php'; ?>
