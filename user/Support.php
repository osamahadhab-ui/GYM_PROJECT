<?php
// =====================================================
// user/Support.php — Contact, support tickets & FAQ
// Tickets are saved in support_tickets and answered from admin/Tickets.php
// =====================================================
require_once '../database/config.php';
$me = require_user($conn);

$whatsapp = '9647700000000';
$telegram = 'GymSupport_Bot';

if (($_POST['action'] ?? '') === 'ticket') {
    $subject = trim($_POST['subject'] ?? '');
    $details = trim($_POST['details'] ?? '');
    if ($subject === '' || $details === '') {
        flash(__('الرجاء ملء جميع الحقول.'), true);
    } elseif (mb_strlen($subject) > 150 || mb_strlen($details) > 3000) {
        flash(__('النص أطول من المسموح.'), true);
    } else {
        db_exec($conn, "INSERT INTO support_tickets (user_id, subject, details) VALUES (?,?,?)",
            'iss', [$me['id'], $subject, $details]);
        flash(__('وصل طلبك! ستجد رد المدرب في قائمة «تذاكري» في هذه الصفحة.'));
    }
    redirect('Support.php');
}

$tickets = db_all($conn, "SELECT * FROM support_tickets WHERE user_id = ? ORDER BY created_at DESC", 'i', [$me['id']]);

$page_title = __('الدعم الفني');
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-title"><?= e(__('📞 مركز الدعم الفني')) ?></div>

    <?= render_flash() ?>

    <div class="two-col">
        <!-- Quick contact -->
        <div class="card">
            <h3><?= e(__('⚡ تواصل سريع')) ?></h3>
            <p class="muted" style="margin-bottom: 20px;"><?= e(__('للحصول على رد فوري تواصل معنا عبر:')) ?></p>
            <a href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener" class="social-btn whatsapp-btn"><?= e(__('💬 مراسلة عبر واتساب')) ?></a>
            <a href="https://t.me/<?= e($telegram) ?>" target="_blank" rel="noopener" class="social-btn telegram-btn"><?= e(__('✈️ مراسلة عبر تيليجرام')) ?></a>
            <div class="hours-note"><?= e(__('🕐 ساعات التواجد: 9:00 ص — 10:00 م')) ?></div>
        </div>

        <!-- New ticket -->
        <div class="card">
            <h3><?= e(__('✉️ أرسل استفسارك')) ?></h3>
            <form method="POST" action="Support.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="ticket">
                <div class="form-group">
                    <label><?= e(__('عنوان المشكلة')) ?></label>
                    <input type="text" name="subject" maxlength="150" placeholder="<?= e(__('مثلاً: استفسار عن الجدول')) ?>" required>
                </div>
                <div class="form-group">
                    <label><?= e(__('التفاصيل')) ?></label>
                    <textarea name="details" maxlength="3000" placeholder="<?= e(__('اشرح ما تحتاجه بالتفصيل...')) ?>" required></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-full"><?= e(__('إرسال الطلب')) ?></button>
            </form>
        </div>
    </div>

    <!-- My tickets -->
    <?php if ($tickets): ?>
    <div class="card">
        <h3><?= e(__('🎫 تذاكري (')) ?><?= count($tickets) ?>)</h3>
        <?php foreach ($tickets as $t): ?>
            <div class="ticket">
                <div class="ticket-head">
                    <strong><?= e($t['subject']) ?></strong>
                    <span class="badge ticket-<?= $t['status'] ?>"><?= TICKET_STATUSES[$t['status']] ?></span>
                </div>
                <p class="ticket-body"><?= nl2br(e($t['details'])) ?></p>
                <small class="muted"><bdi dir="ltr"><?= e($t['created_at']) ?></bdi></small>
                <?php if ($t['admin_reply']): ?>
                    <div class="ticket-reply">
                        <strong><?= e(__('↩️ رد المدرب:')) ?></strong>
                        <p><?= nl2br(e($t['admin_reply'])) ?></p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- FAQ -->
    <div class="card">
        <h3><?= e(__('❓ الأسئلة الشائعة')) ?></h3>
        <details>
            <summary><?= e(__('كيف يمكنني تغيير الجدول التدريبي؟')) ?></summary>
            <p><?= e(__('أرسل تذكرة من هذه الصفحة أو تواصل مع الكابتن عبر التيليجرام لإعادة تقييم مستواك وهدفك.')) ?></p>
        </details>
        <details>
            <summary><?= e(__('كيف أُسجّل قياساتي؟')) ?></summary>
            <p><?= e(__('ادخل إلى صفحة «تطور المستوى» من القائمة الجانبية وأدخل قياساتك الأسبوعية، وسيظهر الرسم البياني تلقائياً.')) ?></p>
        </details>
        <details>
            <summary><?= e(__('كيف أجدد اشتراكي؟')) ?></summary>
            <p><?= e(__('تاريخ انتهاء اشتراكك يظهر في الصفحة الرئيسية. تواصل مع المدرب لتجديده قبل انتهائه.')) ?></p>
        </details>
        <details>
            <summary><?= e(__('هل الدفع في المتجر آمن؟')) ?></summary>
            <p><?= e(__('نعم. نعتمد نظام الدفع عند الاستلام فقط، لا داعي لبطاقة بنكية.')) ?></p>
        </details>
        <details>
            <summary><?= e(__('كيف أحذف حسابي؟')) ?></summary>
            <p><?= e(__('ادخل إلى صفحة «الإعدادات» ثم اختر «حذف الحساب» من أسفل الصفحة.')) ?></p>
        </details>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
