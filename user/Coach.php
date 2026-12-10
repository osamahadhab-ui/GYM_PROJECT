<?php
// =====================================================
// user/Coach.php — Coach profile (from Admin) + subscriber reviews
// =====================================================
require_once '../database/config.php';
$me = require_user($conn);

// ---- Add / update my review (one review per subscriber) ----
if (($_POST['action'] ?? '') === 'review') {
    $rating  = (int) ($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($rating < 1 || $rating > 5) {
        flash(__('اختر تقييماً من 1 إلى 5 نجوم.'), true);
    } elseif ($comment === '' || mb_strlen($comment) > 1000) {
        flash(__('اكتب تعليقاً (حتى 1000 حرف).'), true);
    } else {
        db_exec($conn,
            "INSERT INTO reviews (user_id, rating, comment) VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), created_at = CURRENT_TIMESTAMP",
            'iis', [$me['id'], $rating, $comment]);
        flash(__('تم حفظ تقييمك، شكراً لك!'));
    }
    redirect('Coach.php');
}

$coach   = db_one($conn, "SELECT name, bio, history FROM Admin ORDER BY id LIMIT 1");
$stats   = db_one($conn, "SELECT COUNT(*) AS n, AVG(rating) AS avg_rating FROM reviews");
$reviews = db_all($conn,
    "SELECT r.*, s.full_name FROM reviews r JOIN subscribers s ON s.id = r.user_id
     ORDER BY r.created_at DESC LIMIT 30");
$mine    = db_one($conn, "SELECT * FROM reviews WHERE user_id = ?", 'i', [$me['id']]);

$avg = $stats['n'] ? round((float) $stats['avg_rating'], 1) : null;

function stars(int $n): string
{
    return str_repeat('★', $n) . str_repeat('☆', 5 - $n);
}

$page_title = __('لوحة المدرب');
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-title"><?= e(__('🛠️ لوحة المدرب')) ?></div>

    <?= render_flash() ?>

    <!-- Coach profile -->
    <div class="coach-header">
        <div class="coach-avatar">👨‍💼</div>
        <div>
            <div class="coach-name"><?= e(__($coach['name'] ?? 'المدرب')) ?></div>
            <div class="coach-stars">
                <?php if ($avg !== null): ?>
                    <?= stars((int) round($avg)) ?> (<?= $avg ?> <?= e(__('/ 5 من')) ?> <?= (int) $stats['n'] ?> <?= e(__('تقييم)')) ?>
                <?php else: ?>
                    <?= e(__('لا توجد تقييمات بعد')) ?>
                <?php endif; ?>
            </div>
            <?php if (!empty($coach['bio'])): ?>
                <p class="coach-bio"><?= nl2br(e(__((string) $coach['bio']))) ?></p>
            <?php endif; ?>
            <?php if (!empty($coach['history'])): ?>
                <p class="coach-history"><span class="highlight"><?= e(__('أين درّب؟')) ?></span> <?= nl2br(e(__((string) $coach['history']))) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="two-col">
        <!-- Reviews list -->
        <div class="card">
            <h3><?= e(__('💬 آراء المشتركين')) ?></h3>
            <?php if ($reviews): ?>
                <?php foreach ($reviews as $rev): ?>
                    <div class="review-card">
                        <h5><?= e($rev['full_name']) ?> <?= (int) $rev['user_id'] === (int) $me['id'] ? __('<small class="muted">(تقييمك)</small>') : '' ?></h5>
                        <div class="review-stars"><?= stars((int) $rev['rating']) ?></div>
                        <p><?= nl2br(e($rev['comment'])) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="empty-state"><?= e(__('كن أول من يقيّم المدرب!')) ?></p>
            <?php endif; ?>
        </div>

        <!-- Add / edit my review -->
        <div class="card">
            <h3><?= $mine ? __('✏️ تعديل تقييمك') : __('⭐ أضف تقييمك') ?></h3>
            <form method="POST" action="Coach.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="review">
                <div class="form-group">
                    <label><?= e(__('التقييم')) ?></label>
                    <div class="star-input">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" required
                                   <?= ($mine['rating'] ?? 0) == $i ? 'checked' : '' ?>>
                            <label for="star<?= $i ?>" title="<?= e(__f('%d نجوم', $i)) ?>">★</label>
                        <?php endfor; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label><?= e(__('تعليقك')) ?></label>
                    <textarea name="comment" maxlength="1000" placeholder="<?= e(__('شاركنا تجربتك مع المدرب...')) ?>" required><?= e($mine['comment'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-full"><?= $mine ? __('تحديث التقييم') : __('إرسال التقييم') ?></button>
            </form>
        </div>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
