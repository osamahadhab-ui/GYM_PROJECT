<?php
// =====================================================
// admin/StoreManagement.php — Manage store products (table: Products)
// =====================================================
require_once '../database/config.php';
require_admin($conn);

$action  = $_POST['action'] ?? '';
$empty   = ['id' => 0, 'name' => '', 'category' => 'supplements', 'price' => '', 'stock' => '', 'description' => '', 'image_url' => ''];
$form    = $empty;
$error   = '';

// ---- ADD / UPDATE ----
if ($action === 'save') {
    $form = [
        'id'          => (int) ($_POST['id'] ?? 0),
        'name'        => trim($_POST['name'] ?? ''),
        'category'    => $_POST['category'] ?? '',
        'price'       => trim($_POST['price'] ?? ''),
        'stock'       => trim($_POST['stock'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'image_url'   => trim($_POST['image_url'] ?? ''),
    ];
    $price = (float) $form['price'];
    $stock = (int) $form['stock'];

    if ($form['name'] === '' || mb_strlen($form['name']) > 100) {
        $error = 'اسم المنتج مطلوب (حتى 100 حرف).';
    } elseif (!isset(PRODUCT_CATEGORIES[$form['category']])) {
        $error = 'الفئة غير صالحة.';
    } elseif ($price <= 0) {
        $error = 'السعر يجب أن يكون أكبر من صفر.';
    } elseif ($form['stock'] === '' || $stock < 0) {
        $error = 'الكمية يجب أن تكون صفراً أو أكثر.';
    } elseif ($form['image_url'] !== '' && !is_http_url($form['image_url'])) {
        $error = 'رابط الصورة يجب أن يبدأ بـ http:// أو https://';
    } else {
        $image = $form['image_url'] !== '' ? $form['image_url'] : null;
        if ($form['id']) {
            db_exec($conn,
                "UPDATE Products SET name = ?, category = ?, price = ?, stock = ?, description = ?, image_url = ? WHERE id = ?",
                'ssdissi', [$form['name'], $form['category'], $price, $stock, $form['description'], $image, $form['id']]);
            flash('تم تحديث المنتج.');
        } else {
            db_exec($conn,
                "INSERT INTO Products (name, category, price, stock, description, image_url) VALUES (?,?,?,?,?,?)",
                'ssdiss', [$form['name'], $form['category'], $price, $stock, $form['description'], $image]);
            flash('تم إضافة المنتج بنجاح.');
        }
        redirect('StoreManagement.php');
    }
}

// ---- DELETE (POST + CSRF). Past orders keep their product name snapshot. ----
if ($action === 'delete') {
    db_exec($conn, "DELETE FROM Products WHERE id = ?", 'i', [(int) ($_POST['id'] ?? 0)]);
    flash('تم حذف المنتج.');
    redirect('StoreManagement.php');
}

// ---- LOAD for edit ----
if (!$error && isset($_GET['edit'])) {
    $row = db_one($conn, "SELECT * FROM Products WHERE id = ?", 'i', [(int) $_GET['edit']]);
    if ($row) {
        $form = array_merge($empty, array_intersect_key($row, $empty));
        $form['price'] = fmt_num($row['price']);
    }
}
$edit_mode = $form['id'] > 0;

$products = db_all($conn, "SELECT * FROM Products ORDER BY created_at DESC, id DESC");
$maintenance = (bool) get_settings($conn)['store_maintenance'];

$page_title = 'إدارة المتجر';
$area = 'admin';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<main class="main-content">
    <div class="page-title">🛒 إدارة منتجات المتجر</div>

    <?= render_flash() ?>

    <?php if ($maintenance): ?>
        <div class="alert alert-warning">🛠️ المتجر في وضع الصيانة حالياً ولا يظهر للمشتركين. يمكنك تغيير ذلك من <a href="ASettings.php">الإعدادات</a>.</div>
    <?php endif; ?>

    <!-- Add / edit form -->
    <div class="card">
        <h3><?= $edit_mode ? '✏️ تعديل منتج' : '➕ إضافة منتج جديد' ?></h3>
        <?= alert_box($error, true) ?>
        <form method="POST" action="StoreManagement.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
            <div class="form-grid">
                <div class="form-group">
                    <label>اسم المنتج *</label>
                    <input type="text" name="name" maxlength="100" value="<?= e($form['name']) ?>" placeholder="مثلاً: Whey Protein" required>
                </div>
                <div class="form-group">
                    <label>الفئة</label>
                    <select name="category">
                        <?php foreach (PRODUCT_CATEGORIES as $k => $label): ?>
                            <option value="<?= $k ?>" <?= $form['category'] === $k ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>السعر *</label>
                    <input type="number" name="price" min="0" step="0.01" value="<?= e($form['price']) ?>" placeholder="65000" required>
                </div>
                <div class="form-group">
                    <label>الكمية المتوفرة *</label>
                    <input type="number" name="stock" min="0" value="<?= e($form['stock']) ?>" placeholder="20" required>
                </div>
                <div class="form-group">
                    <label>رابط صورة المنتج (اختياري)</label>
                    <input type="url" name="image_url" maxlength="500" value="<?= e($form['image_url']) ?>" placeholder="https://...">
                </div>
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label>الوصف (اختياري)</label>
                    <textarea name="description" placeholder="وصف قصير يظهر للمشتركين"><?= e($form['description']) ?></textarea>
                </div>
            </div>
            <div class="btn-row">
                <button type="submit" class="btn btn-primary"><?= $edit_mode ? 'تحديث المنتج' : 'حفظ المنتج' ?></button>
                <?php if ($edit_mode): ?><a href="StoreManagement.php" class="btn btn-ghost">إلغاء التعديل</a><?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Products table -->
    <div class="card">
        <h3>📦 المخزون الحالي (<?= count($products) ?> منتج)</h3>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr><th>اسم المنتج</th><th>الفئة</th><th>السعر</th><th>الكمية</th><th>إجراءات</th></tr>
                </thead>
                <tbody>
                <?php if ($products): ?>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td><?= e($p['name']) ?></td>
                            <td><?= PRODUCT_CATEGORIES[$p['category']] ?? e($p['category']) ?></td>
                            <td><?= money($conn, $p['price']) ?></td>
                            <td>
                                <?php if ($p['stock'] == 0): ?>
                                    <span class="badge badge-expired">نفدت</span>
                                <?php elseif ($p['stock'] < 5): ?>
                                    <span class="badge badge-low"><?= (int) $p['stock'] ?> منخفض!</span>
                                <?php else: ?>
                                    <?= (int) $p['stock'] ?>
                                <?php endif; ?>
                            </td>
                            <td class="actions">
                                <a href="?edit=<?= $p['id'] ?>" class="btn btn-edit btn-sm">تعديل</a>
                                <?= post_button('حذف', ['action' => 'delete', 'id' => $p['id']], 'btn btn-danger btn-sm', 'حذف هذا المنتج؟') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="empty-cell">لا توجد منتجات بعد.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
