<?php
// =====================================================
// includes/sidebar.php — Side menu for user and admin pages
// Uses $area ('user' | 'admin'). The current page is highlighted automatically.
// =====================================================
$current_page = basename($_SERVER['PHP_SELF']);

if (($area ?? 'user') === 'admin') {
    $menu_title = '🏋️ إدارة النظام';
    $menu = [
        'Dashboard.php'       => '📊 لوحة التحكم',
        'SubscriberM.php'     => '👥 المشتركون',
        'Workouts.php'        => '💪 الجدول التدريبي',
        'NPM.php'             => '🥗 خطط التغذية',
        'StoreManagement.php' => '🛒 المنتجات',
        'Orders.php'          => '📦 الطلبات',
        'Tickets.php'         => '📨 تذاكر الدعم',
        'ASettings.php'       => '⚙️ الإعدادات',
    ];
    // Small counters next to items that need the coach's attention
    $menu_badges = [
        'Orders.php'  => (int) db_value($conn, "SELECT COUNT(*) FROM Sales WHERE order_status = 'pending'"),
        'Tickets.php' => (int) db_value($conn, "SELECT COUNT(*) FROM support_tickets WHERE status = 'open'"),
    ];
    $logout_url = 'AdminLogout.php';
} else {
    $menu_title = '🏋️ جم السلام';
    $menu = [
        'Home.php'     => '🏠 الرئيسية',
        'Training.php' => '📅 الجدول التدريبي',
        'Coach.php'    => '🛠️ لوحة المدرب',
        'Level.php'    => '📈 تطور المستوى',
        'Store.php'    => '🛒 المتجر',
        'Support.php'  => '📞 الدعم الفني',
        'Settings.php' => '⚙️ الإعدادات',
    ];
    $menu_badges = [];
    $logout_url = 'Logout.php';
}
?>
<nav class="sidebar">
    <h2><?= $menu_title ?></h2>
    <?php foreach ($menu as $href => $label): ?>
        <a href="<?= $href ?>" class="<?= $href === $current_page ? 'active' : '' ?>">
            <?= $label ?>
            <?php if (!empty($menu_badges[$href])): ?>
                <span class="menu-badge"><?= $menu_badges[$href] ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
    <a href="<?= $logout_url ?>" class="logout-link">🚪 تسجيل الخروج</a>
</nav>
