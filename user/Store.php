<?php
// =====================================================
// user/Store.php — Sports store (cash on delivery)
// Orders are saved in Sales and stock is reserved immediately.
// =====================================================
require_once '../database/config.php';
$me = require_user($conn);

$maintenance = (bool) get_settings($conn)['store_maintenance'];

// ---- Place an order ----
if (!$maintenance && ($_POST['action'] ?? '') === 'order') {
    $product_id = (int) ($_POST['product_id'] ?? 0);
    $qty        = (int) ($_POST['quantity'] ?? 1);
    $address    = trim($_POST['address'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');

    if (!$product_id || !$address || !$phone) {
        flash(__('الرجاء ملء جميع حقول الطلب.'), true);
    } elseif ($qty < 1 || $qty > 10) {
        flash(__('الكمية يجب أن تكون بين 1 و 10.'), true);
    } elseif (mb_strlen($address) > 200 || mb_strlen($phone) > 20) {
        flash(__('العنوان أو رقم الهاتف أطول من المسموح.'), true);
    } else {
        mysqli_begin_transaction($conn);
        try {
            // Lock the product row so two orders can't take the same stock
            $p = db_one($conn, "SELECT * FROM Products WHERE id = ? FOR UPDATE", 'i', [$product_id]);
            if (!$p) {
                throw new RuntimeException(__('المنتج غير موجود.'));
            }
            if ($p['stock'] < $qty) {
                throw new RuntimeException(__('الكمية المطلوبة غير متوفرة. المتوفر حالياً: ') . $p['stock']);
            }
            db_exec($conn, "UPDATE Products SET stock = stock - ? WHERE id = ?", 'ii', [$qty, $product_id]);
            db_exec($conn,
                "INSERT INTO Sales (user_id, product_id, customer_name, product_name, unit_price, quantity,
                                    total_price, shipping_address, phone)
                 VALUES (?,?,?,?,?,?,?,?,?)",
                'iissdidss',
                [$me['id'], $product_id, $me['full_name'], $p['name'], $p['price'], $qty,
                 $p['price'] * $qty, $address, $phone]);
            mysqli_commit($conn);
            flash(__f('تم استلام طلبك لـ «%s» (×%d). سنتواصل معك على رقم %s لتأكيد التوصيل.', __($p['name']), $qty, $phone));
        } catch (RuntimeException $ex) {
            mysqli_rollback($conn);
            flash($ex->getMessage(), true);
        }
    }
    redirect('Store.php');
}

$products  = $maintenance ? [] : db_all($conn, "SELECT * FROM Products ORDER BY stock = 0, created_at DESC");
$my_orders = db_all($conn, "SELECT * FROM Sales WHERE user_id = ? ORDER BY order_date DESC LIMIT 10", 'i', [$me['id']]);

$page_title = __('المتجر');
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-title"><?= e(__('🛒 المتجر الرياضي')) ?></div>

    <?= render_flash() ?>

    <?php if ($maintenance): ?>
        <div class="card maintenance-card">
            <div class="maintenance-icon">🛠️</div>
            <h3><?= e(__('المتجر مغلق مؤقتاً للصيانة')) ?></h3>
            <p class="muted"><?= e(__('نعمل على تحديث المنتجات. عد لاحقاً، طلباتك السابقة تظهر في الأسفل.')) ?></p>
        </div>
    <?php else: ?>
        <p class="muted" style="margin-bottom: 25px;"><?= e(__('اختر المنتج الذي تريده، وسنوصله إليك. الدفع عند الاستلام.')) ?></p>

        <?php if (!$products): ?>
            <div class="card"><p class="empty-state"><?= e(__('لا توجد منتجات في المتجر حالياً.')) ?></p></div>
        <?php endif; ?>

        <div class="products-grid">
            <?php foreach ($products as $p): ?>
                <?php $out = $p['stock'] <= 0; ?>
                <div class="product-card <?= $out ? 'out-of-stock' : '' ?>"
                     <?php if (!$out): ?>
                     data-id="<?= $p['id'] ?>" data-name="<?= e(__((string) $p['name'])) ?>"
                     data-price="<?= e($p['price']) ?>" data-stock="<?= (int) $p['stock'] ?>"
                     tabindex="0" role="button"
                     <?php endif; ?>>
                    <?php if ($p['image_url']): ?>
                        <img class="product-img" src="<?= e($p['image_url']) ?>" alt="<?= e(__((string) $p['name'])) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="product-icon"><?= PRODUCT_ICONS[$p['category']] ?? '📦' ?></div>
                    <?php endif; ?>
                    <div class="product-name"><?= e(__((string) $p['name'])) ?></div>
                    <?php if ($p['description']): ?>
                        <div class="product-desc"><?= e(__((string) $p['description'])) ?></div>
                    <?php endif; ?>
                    <div class="product-price"><?= money($conn, $p['price']) ?></div>
                    <div class="product-qty"><?= $out ? __('❌ نفدت الكمية') : __('المتوفر: ') . (int) $p['stock'] ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Order form (shown when a product is selected) -->
        <div class="card order-section" id="orderSection">
            <h3><?= e(__('📦 إتمام الطلب —')) ?> <span id="selectedName" class="accent"></span></h3>
            <form method="POST" action="Store.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="order">
                <input type="hidden" name="product_id" id="productIdInput">
                <div class="order-grid">
                    <div class="form-group">
                        <label><?= e(__('الكمية *')) ?></label>
                        <input type="number" name="quantity" id="qtyInput" min="1" max="10" value="1" required>
                    </div>
                    <div class="form-group">
                        <label><?= e(__('رقم الهاتف للتواصل *')) ?></label>
                        <input type="tel" name="phone" value="<?= e($me['phone']) ?>" placeholder="07XXXXXXXXX" required maxlength="20">
                    </div>
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label><?= e(__('العنوان بالتفصيل *')) ?></label>
                        <input type="text" name="address" placeholder="<?= e(__('المحافظة - المنطقة - الزقاق')) ?>" required maxlength="200">
                    </div>
                </div>
                <p class="muted" style="margin-bottom: 15px;">
                    <?= e(__('✅ الدفع عند الاستلام — المجموع:')) ?> <strong id="orderTotal" class="accent"></strong>
                </p>
                <button type="submit" class="btn btn-primary"><?= e(__('تأكيد الطلب')) ?></button>
                <button type="button" class="btn btn-ghost" onclick="cancelOrder()"><?= e(__('إلغاء')) ?></button>
            </form>
        </div>
    <?php endif; ?>

    <!-- My orders -->
    <?php if ($my_orders): ?>
    <div class="card">
        <h3><?= e(__('🧾 طلباتي')) ?></h3>
        <div class="table-scroll">
            <table class="data-table">
                <thead><tr><th>#</th><th><?= e(__('المنتج')) ?></th><th><?= e(__('الكمية')) ?></th><th><?= e(__('المجموع')) ?></th><th><?= e(__('التاريخ')) ?></th><th><?= e(__('الحالة')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($my_orders as $o): ?>
                    <tr>
                        <td><?= $o['id'] ?></td>
                        <td><?= e(__((string) $o['product_name'])) ?></td>
                        <td><?= (int) $o['quantity'] ?></td>
                        <td><?= money($conn, $o['total_price']) ?></td>
                        <td><?= e(date('Y-m-d', strtotime($o['order_date']))) ?></td>
                        <td><span class="badge status-<?= $o['order_status'] ?>"><?= ORDER_STATUSES[$o['order_status']] ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</main>

<?php ob_start(); ?>
<script>
    const currency = <?= json_encode(get_settings($conn)['currency']) ?>;
    let selected = null;

    function formatMoney(v) {
        return currency === 'USD' ? '$' + v.toFixed(2) : Math.round(v).toLocaleString('en-US') + ' ' + <?= js_t('د.ع') ?>;
    }
    function updateTotal() {
        if (!selected) return;
        const qty = Math.max(1, parseInt(document.getElementById('qtyInput').value, 10) || 1);
        document.getElementById('orderTotal').textContent = formatMoney(qty * parseFloat(selected.dataset.price));
    }
    function selectProduct(card) {
        document.querySelectorAll('.product-card').forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
        selected = card;
        document.getElementById('selectedName').textContent = card.dataset.name;
        document.getElementById('productIdInput').value     = card.dataset.id;
        document.getElementById('qtyInput').max             = Math.min(10, parseInt(card.dataset.stock, 10));
        document.getElementById('qtyInput').value           = 1;
        updateTotal();
        const section = document.getElementById('orderSection');
        section.classList.add('visible');
        section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    function cancelOrder() {
        selected = null;
        document.getElementById('orderSection').classList.remove('visible');
        document.querySelectorAll('.product-card').forEach(c => c.classList.remove('selected'));
    }
    document.querySelectorAll('.product-card[data-id]').forEach(card => {
        card.addEventListener('click', () => selectProduct(card));
        card.addEventListener('keydown', ev => { if (ev.key === 'Enter') selectProduct(card); });
    });
    document.getElementById('qtyInput')?.addEventListener('input', updateTotal);
</script>
<?php $extra_scripts = ob_get_clean(); ?>
<?php include '../includes/footer.php'; ?>
