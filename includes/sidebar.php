<?php
// =====================================================
// includes/sidebar.php — Side menu for user and admin pages
// Uses $area ('user' | 'admin'). The current page is highlighted automatically.
// =====================================================
$current_page = basename($_SERVER['PHP_SELF']);

if (($area ?? 'user') === 'admin') {
    $menu_title = __('🏋️ إدارة النظام');
    $menu = [
        'Dashboard.php'       => __('📊 لوحة التحكم'),
        'SubscriberM.php'     => __('👥 المشتركون'),
        'Workouts.php'        => __('💪 الجدول التدريبي'),
        'NPM.php'             => __('🥗 خطط التغذية'),
        'StoreManagement.php' => __('🛒 المنتجات'),
        'Orders.php'          => __('📦 الطلبات'),
        'Tickets.php'         => __('📨 تذاكر الدعم'),
        'ASettings.php'       => __('⚙️ الإعدادات'),
    ];
    // Small counters next to items that need the coach's attention
    $menu_badges = [
        'Orders.php'  => (int) db_value($conn, "SELECT COUNT(*) FROM Sales WHERE order_status = 'pending'"),
        'Tickets.php' => (int) db_value($conn, "SELECT COUNT(*) FROM support_tickets WHERE status = 'open'"),
    ];
    $logout_url = 'AdminLogout.php';
} else {
    $menu_title = __('🏋️ جم السلام');
    $menu = [
        'Home.php'     => __('🏠 الرئيسية'),
        'Training.php' => __('📅 الجدول التدريبي'),
        'Coach.php'    => __('🛠️ لوحة المدرب'),
        'Level.php'    => __('📈 تطور المستوى'),
        'Store.php'    => __('🛒 المتجر'),
        'Support.php'  => __('📞 الدعم الفني'),
        'Settings.php' => __('⚙️ الإعدادات'),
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
    <a href="<?= $logout_url ?>" class="logout-link"><?= e(__('🚪 تسجيل الخروج')) ?></a>
</nav>
