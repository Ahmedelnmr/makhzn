<?php
/**
 * Clinical Hospital ERP Layout - Header & Navigation Architecture
 * White & Medical Blue Edition (2026)
 */
$currentPage = $_GET['page'] ?? 'dashboard';

// Fetch Live Header Metrics for the Topbar
$topbarSafeBalance = 0;
$navLowStockCount = 0;
try {
    $headerDb = Database::getInstance()->getConnection();
    $safeRow = $headerDb->query("
        SELECT 
            SUM(CASE WHEN type IN ('deposit', 'opening', 'sale', 'purchase_refund') THEN amount ELSE 0 END) -
            SUM(CASE WHEN type IN ('expense', 'withdrawal', 'advance', 'salary', 'purchase', 'refund') THEN amount ELSE 0 END) as balance
        FROM safe_transactions
    ")->fetch(PDO::FETCH_ASSOC);
    $topbarSafeBalance = floatval($safeRow['balance'] ?? 0);

    $navLowStockCount = (int)$headerDb->query("
        SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock_quantity <= min_stock AND min_stock > 0
    ")->fetchColumn();
} catch (Exception $e) {
    // Graceful fallback
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mokhtar Vet ERP — منظومة المستودعات وتوزيع الأدوية البيطرية</title>
    
    <!-- Design System Stylesheets -->
    <link rel="stylesheet" href="public/css/main.css?v=<?= time() ?>">
    <link rel="stylesheet" href="public/css/modern_erp.css?v=<?= time() ?>">

    <script>
        // Set default to pure clinical white
        document.documentElement.setAttribute('data-theme', 'light');
    </script>
</head>
<body class="erp-modern-body">
<div class="toast-container" id="toastContainer"></div>

<div class="erp-app-shell">
    <!-- Pure White Clinical Floating Sidebar -->
    <aside class="erp-sidebar">
        <div class="erp-sidebar-header">
            <div class="erp-brand-badge">
                <?= Icon::get('medical-shield', ['size' => 24, 'strokeWidth' => '2.2']) ?>
            </div>
            <div class="erp-brand-meta">
                <h2>Mokhtar Vet</h2>
                <span>المستودع الطبي وتوزيع الجملة</span>
            </div>
        </div>

        <nav class="erp-nav-scroll">
            <div class="erp-nav-group-label">العمليات المركزية</div>
            <a href="?page=dashboard" class="erp-nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                <div class="erp-nav-link-content">
                    <span class="erp-nav-icon"><?= Icon::get('dashboard', ['size' => 18, 'strokeWidth' => '2']) ?></span>
                    <span>لوحة التحكم الرئيسية</span>
                </div>
            </a>
            <a href="?page=pos" class="erp-nav-link <?= $currentPage === 'pos' ? 'active' : '' ?>">
                <div class="erp-nav-link-content">
                    <span class="erp-nav-icon"><?= Icon::get('cart', ['size' => 18, 'strokeWidth' => '2']) ?></span>
                    <span>نقطة البيع السريعة</span>
                </div>
            </a>
            <a href="?page=sales" class="erp-nav-link <?= $currentPage === 'sales' ? 'active' : '' ?>">
                <div class="erp-nav-link-content">
                    <span class="erp-nav-icon"><?= Icon::get('receipt', ['size' => 18, 'strokeWidth' => '2']) ?></span>
                    <span>سجل فواتير المبيعات</span>
                </div>
            </a>
            <a href="?page=purchases" class="erp-nav-link <?= $currentPage === 'purchases' ? 'active' : '' ?>">
                <div class="erp-nav-link-content">
                    <span class="erp-nav-icon"><?= Icon::get('truck', ['size' => 18, 'strokeWidth' => '2']) ?></span>
                    <span>المشتريات والوارد</span>
                </div>
            </a>

            <div class="erp-nav-group-label">المستودع والأدوية</div>
            <a href="?page=products" class="erp-nav-link <?= $currentPage === 'products' ? 'active' : '' ?>">
                <div class="erp-nav-link-content">
                    <span class="erp-nav-icon"><?= Icon::get('pill', ['size' => 18, 'strokeWidth' => '2']) ?></span>
                    <span>دليل الأصناف والأدوية</span>
                </div>
            </a>
            <a href="?page=inventory" class="erp-nav-link <?= ($currentPage === 'inventory' && empty($_GET['action'])) ? 'active' : '' ?>">
                <div class="erp-nav-link-content">
                    <span class="erp-nav-icon"><?= Icon::get('boxes', ['size' => 18, 'strokeWidth' => '2']) ?></span>
                    <span>المخزون وحركة الأصناف</span>
                </div>
                <?php if ($navLowStockCount > 0): ?>
                    <span class="erp-badge-pill"><?= $navLowStockCount ?></span>
                <?php endif; ?>
            </a>
            <a href="?page=inventory&action=count" class="erp-nav-link <?= ($currentPage === 'inventory' && ($_GET['action'] ?? '') === 'count') ? 'active' : '' ?>">
                <div class="erp-nav-link-content">
                    <span class="erp-nav-icon"><?= Icon::get('check-circle', ['size' => 18, 'strokeWidth' => '2']) ?></span>
                    <span>الجرد المخزني الفعلي</span>
                </div>
            </a>

            <div class="erp-nav-group-label">المحاسبة والمالية</div>
            <a href="?page=safe" class="erp-nav-link <?= $currentPage === 'safe' ? 'active' : '' ?>">
                <div class="erp-nav-link-content">
                    <span class="erp-nav-icon"><?= Icon::get('vault', ['size' => 18, 'strokeWidth' => '2']) ?></span>
                    <span>الخزنة والتدفقات النقدية</span>
                </div>
            </a>
            <a href="?page=reports" class="erp-nav-link <?= $currentPage === 'reports' ? 'active' : '' ?>">
                <div class="erp-nav-link-content">
                    <span class="erp-nav-icon"><?= Icon::get('reports', ['size' => 18, 'strokeWidth' => '2']) ?></span>
                    <span>تقارير الأرباح والتحليلات</span>
                </div>
            </a>

            <div class="erp-nav-group-label">الشركاء والعملاء</div>
            <a href="?page=customers" class="erp-nav-link <?= $currentPage === 'customers' ? 'active' : '' ?>">
                <div class="erp-nav-link-content">
                    <span class="erp-nav-icon"><?= Icon::get('customers', ['size' => 18, 'strokeWidth' => '2']) ?></span>
                    <span>العملاء والحسابات الآجلة</span>
                </div>
            </a>
            <a href="?page=suppliers" class="erp-nav-link <?= $currentPage === 'suppliers' ? 'active' : '' ?>">
                <div class="erp-nav-link-content">
                    <span class="erp-nav-icon"><?= Icon::get('factory', ['size' => 18, 'strokeWidth' => '2']) ?></span>
                    <span>الموردين وشركات الأدوية</span>
                </div>
            </a>
            <a href="?page=employees" class="erp-nav-link <?= $currentPage === 'employees' ? 'active' : '' ?>">
                <div class="erp-nav-link-content">
                    <span class="erp-nav-icon"><?= Icon::get('employees', ['size' => 18, 'strokeWidth' => '2']) ?></span>
                    <span>فريق العمل والرواتب</span>
                </div>
            </a>
        </nav>

        <div class="erp-sidebar-footer">
            <div class="erp-operator-card">
                <div class="erp-status-beacon"></div>
                <div style="flex:1;">
                    <div style="font-size:12px; font-weight:700; color:#0f172a;">الجلسة متصلة</div>
                    <div style="font-size:10px; color:#64748b;">نظام المستودع والخزينة نشط</div>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Viewport Shell -->
    <div class="erp-main-wrapper">
        <!-- Pure White Clinical Topbar -->
        <header class="erp-topbar">
            <!-- Command Quick Search -->
            <div class="erp-command-search">
                <span class="erp-search-icon"><?= Icon::get('search', ['size' => 16, 'strokeWidth' => '2.2']) ?></span>
                <input type="text" id="erpGlobalSearch" class="erp-command-input" 
                       placeholder="ابحث السريع عن دواء، عميل، فاتورة... (Ctrl + K)" 
                       autocomplete="off"
                       onfocus="this.select()">
                <span class="erp-kbd-tag">Ctrl + K</span>
            </div>

            <!-- Header Action Elements -->
            <div class="erp-topbar-actions">
                <!-- Safe Cash Pill -->
                <div class="erp-pill-ticker" title="رصيد الخزينة الحالي">
                    <?= Icon::get('vault', ['size' => 15, 'strokeWidth' => '2', 'style' => 'color:#2563eb;']) ?>
                    <span class="pill-label">الخزينة المتاحة:</span>
                    <span class="pill-value"><?= number_format($topbarSafeBalance, 2) ?> ج.م</span>
                </div>

                <!-- Screen Zoom & Fullscreen Control (تكبير وتصغير الشاشة) -->
                <div class="erp-pill-ticker" style="padding:3px 6px; gap:4px; background:#f8fafc;" title="التحكم بحجم الشاشة">
                    <button type="button" onclick="erpZoom.zoomOut()" title="تصغير العرض (Zoom -)" style="padding:2px 6px; font-weight:800; font-size:12px; line-height:1; min-width:24px; color:#1e293b; background:transparent; border:none; cursor:pointer;">A-</button>
                    <span id="erpZoomDisplayLabel" style="font-size:11px; font-weight:800; color:#334155; min-width:32px; text-align:center; cursor:pointer;" onclick="erpZoom.reset()" title="إعادة ضبط 100%">100%</span>
                    <button type="button" onclick="erpZoom.zoomIn()" title="تكبير العرض (Zoom +)" style="padding:2px 6px; font-weight:800; font-size:12px; line-height:1; min-width:24px; color:#1e293b; background:transparent; border:none; cursor:pointer;">A+</button>
                    <div style="width:1px; height:14px; background:#cbd5e1; margin:0 2px;"></div>
                    <button type="button" id="erpFullscreenBtn" onclick="toggleErpFullscreen()" title="تكبير / ملء الشاشة (F11)" style="padding:2px 6px; display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:700; color:#1e40af; background:transparent; border:none; cursor:pointer;">
                        <span id="erpFullscreenIcon"><?= Icon::get('maximize', ['size' => 14, 'strokeWidth' => '2.2']) ?></span>
                        <span id="erpFullscreenText" style="display:inline;">ملء الشاشة</span>
                    </button>
                </div>

                <!-- Clock & Date -->
                <div class="erp-pill-ticker" style="color:#64748b; font-size:12px;">
                    <?= Icon::get('calendar', ['size' => 15, 'strokeWidth' => '2', 'style' => 'color:#64748b;']) ?>
                    <span id="erpLiveClock"><?= date('Y/m/d') ?></span>
                </div>

                <!-- Quick Action Button -->
                <a href="?page=pos" class="erp-primary-action-btn">
                    <?= Icon::get('cart', ['size' => 16, 'strokeWidth' => '2.2']) ?>
                    <span>نقطة البيع السريعة</span>
                </a>
            </div>
        </header>

        <!-- Dynamic Content Viewport -->
        <main class="erp-content-viewport">
