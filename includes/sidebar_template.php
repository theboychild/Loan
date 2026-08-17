<?php
// Standardized Sidebar Template - Loan Management System (LMS)
// Features: Hover-to-Expand, Dynamic Logo, Theme Toggle

// 1. RETAIN LOGIC & SESSION CHECKS
// ---------------------------------------------------------
if (!isset($current_theme)) {
    if (isset($_SESSION['theme'])) {
        $current_theme = $_SESSION['theme'];
    } else {
        require_once __DIR__ . '/../config.php';
        require_once __DIR__ . '/../functions.php';
        if (isset($_SESSION['user_id'])) {
            try {
                $stmt = $pdo->prepare("SELECT theme_preference FROM users WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $theme = $stmt->fetchColumn();
                $current_theme = $theme ?: 'light';
            } catch (PDOException $e) {
                $current_theme = 'light';
            }
        } else {
            $current_theme = 'light';
        }
    }
}

$is_admin = ($user_type === 'admin');
$is_officer = ($user_type === 'officer');
$is_customer = ($user_type === 'customer');

// Get unread notification count for admin and officers (used for badges)
if (($is_officer || $is_admin) && !isset($unread_count)) {
    $unread_count = 0;
    if (isset($_SESSION['user_id'])) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
            $stmt->execute([$_SESSION['user_id']]);
            $unread_count = $stmt->fetchColumn() ?: 0;
        } catch (PDOException $e) {
            $unread_count = 0;
        }
    }
}

if (($is_officer || $is_admin) && function_exists('checkAndUpdateOverdueLoans') && function_exists('checkAndNotifyOverdueLoans')) {
    if (!isset($_SESSION['overdue_checked_global']) || $_SESSION['overdue_checked_global'] !== true) {
        try { checkAndUpdateOverdueLoans(); } catch (Throwable $e) {}
        try { checkAndNotifyOverdueLoans(); } catch (Throwable $e) {}
        $_SESSION['overdue_checked_global'] = true;
    }
}
?>

<style>
    :root {
        /* Light Mode Colors */
        --sidebar-bg: #ffffff;
        --sidebar-text: #64748b;
        --sidebar-text-dark: #0f172a;
        --sidebar-active-bg: #0ea5e9; /* Bright Blue */
        --sidebar-active-text: #ffffff;
        --sidebar-hover-bg: #f1f5f9;
        --sidebar-search-bg: #f8fafc;
        --sidebar-border: #e2e8f0;
        --sidebar-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --brand-red: #B00020;
            --brand-blue: #003366;
            --dark-blue: #004488;
    }

    /* Dark Mode Overrides */
    [data-theme="dark"] {
        --sidebar-bg: #0a192f; /* Deep Navy */
        --sidebar-text: #94a3b8;
        --sidebar-text-dark: #ffffff;
        --sidebar-active-bg: #2563eb;
        --sidebar-active-text: #ffffff;
        --sidebar-hover-bg: #1e293b;
        --sidebar-search-bg: #112240;
        --sidebar-border: #1e293b;
        --sidebar-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);
            --brand-red: #ff6b6b; /* Lighter red for dark theme */
            --brand-blue: #60a5fa;
            --dark-blue: #3b82f6; /* Lighter blue for dark theme */
    }

    /* Sidebar Container - Floating Card */
    .modern-sidebar {
        background-color: var(--sidebar-bg);
        width: 260px; /* Expanded Width */
        height: calc(100vh - 32px);
        position: fixed;
        top: 16px;
        left: 16px;
        border-radius: 24px;
        display: flex;
        flex-direction: column;
        padding: 24px 16px;
        box-shadow: var(--sidebar-shadow);
        transition: all 0.4s cubic-bezier(0.25, 1, 0.5, 1); /* Smooth hover transition */
        z-index: 1000;
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        overflow: hidden;
    }

    /* Collapsed State (Default when not hovered) */
    .modern-sidebar.collapsed {
        width: 88px; /* Slim Width */
        padding: 24px 12px;
    }

    /* Mobile: off-canvas behavior */
    @media (max-width: 768px) {
        .modern-sidebar {
            width: 85vw;
            max-width: 340px;
            height: 100vh;
            top: 0;
            left: -100vw;
            border-radius: 0;
            padding: 16px 12px;
            transition: left 0.3s ease;
        }
        .modern-sidebar.open {
            left: 0;
        }
        .modern-sidebar.collapsed {
            width: 85vw;
            padding: 16px 12px;
        }
        .mobile-nav-toggle { display: flex; }
        .mobile-nav-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.3);
            backdrop-filter: blur(1px);
            z-index: 999;
            display: none;
        }
        .mobile-nav-backdrop.visible {
            display: block;
        }
        .mobile-nav-toggle {
            position: fixed;
            top: 12px;
            left: 12px;
            z-index: 1100;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.5);
            box-shadow: var(--sidebar-shadow);
            border: 1px solid rgba(0, 0, 0, 0.08);
            color: var(--sidebar-text-dark);
        }
        .mobile-nav-toggle i { font-size: 18px; }
        /* Disable hover-based expand on touch */
        .modern-sidebar:hover { width: 85vw; }
    }

    .mobile-nav-toggle { display: none; }

    /* Header & Logo */
    .sidebar-header {
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px; /* REDUCED from 20px */
        padding: 0 4px;
        height: auto;
        min-height: 50px;
    }

    .sidebar-brand-wrapper {
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: visible;
        width: 100%;
        height: 50px;
        transition: all 0.3s ease;
    }

    /* DYNAMIC LOGO HANDLING */
    .sidebar-brand-img {
        height: 45px;
        width: auto;
        max-width: 100%;
        object-fit: contain;
        transition: all 0.3s ease;
    }

    /* Expanded: Show full logo image */
    .modern-sidebar:not(.collapsed) .sidebar-brand-img {
        display: block;
    }

    /* Collapsed: Show "G" badge instead */
    .modern-sidebar:not(.collapsed) .sidebar-brand-badge {
        display: none;
    }

    .modern-sidebar.collapsed .sidebar-brand-img {
        display: none;
    }

    .sidebar-brand-badge {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        border-radius: 50%;
        font-size: 39px;
        font-weight: 700;
        color: var(--brand-red); /* Red G in light theme */
        font-family: 'Century Gothic', 'CenturyGothic', sans-serif;
        transition: all 0.25s ease;
        line-height: 1;
        background: #ffffff;
        border: 3px solid var(--dark-blue);
        box-shadow: 0 0 18px rgba(3, 37, 76, 0.35); /* Dark blue glow */
    }

    /* Dark theme: G color and glow changes */
    [data-theme="dark"] .sidebar-brand-badge {
        color: #ffffff; /* White G in dark theme */
        background: radial-gradient(circle at 35% 25%, #1e40af 0%, #3b82f6 50%, #ff6b6b 100%); /* Blue-red gradient */
        border: 3px solid #ff6b6b; /* Red circumference */
        box-shadow: 0 0 20px rgba(255, 107, 107, 0.6); /* Red glow */
    }

    .modern-sidebar.collapsed .sidebar-brand-badge {
        display: flex;
    }
    
    .sidebar-nav {
        flex: 1;
        overflow-y: auto;
        overflow-x: hidden;
        display: flex;
        flex-direction: column;
        gap: 6px;
        scrollbar-width: none;
        padding: 0 6px 0 6px; /* REMOVED 16px bottom padding */
    }
    .sidebar-nav::-webkit-scrollbar { display: none; }

    .nav-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 12px;
        border-radius: 10px;
        color: var(--sidebar-text);
        text-decoration: none;
        transition: all 0.18s ease;
        white-space: nowrap;
        height: 40px;
        box-sizing: border-box;
        font-size: 13px;
        margin-bottom: 4px;
    }

    .nav-item i {
        /* Standardize icon container width */
        width: 24px; 
        text-align: center;
        font-size: 18px;
        flex-shrink: 0;
        transition: transform 0.14s ease, color 0.14s ease, margin 0.14s ease;
        color: var(--sidebar-text);
    }

    .nav-item .nav-label {
        flex: 1;
        display: inline;
        opacity: 1;
        transition: opacity 0.2s ease, visibility 0.2s ease;
        color: var(--sidebar-text-dark);
    }

    /* Darker icons/labels when expanded for better clarity */
    .modern-sidebar:not(.collapsed) .nav-item i {
        color: var(--sidebar-text-dark);
    }
    .modern-sidebar:not(.collapsed) .nav-label {
        color: var(--sidebar-text-dark);
    }

    .nav-item:hover {
        background-color: var(--sidebar-hover-bg);
        color: var(--sidebar-text-dark);
    }
    
    .nav-item:hover i { transform: scale(1.1); }

    /* --- UNIQUE PROFESSIONAL ACTIVE LINK INDICATOR STYLES --- */
    .nav-item.active {
        background-color: var(--sidebar-hover-bg); /* Subtle background */
        color: var(--sidebar-active-bg); /* Use primary color for text/icon */
        position: relative;
        padding-left: 14px; /* Make space for indicator */
        box-shadow: none; 
    }
    
    .nav-item.active i, .nav-item.active .nav-label {
        color: var(--sidebar-active-bg); /* Force icon/label color */
    }

    .nav-item.active::before { /* Unique Professional Indicator (Vertical Bar) */
        content: '';
        position: absolute;
        left: 0;
        top: 50%;
        transform: translateY(-50%);
        height: 70%; 
        width: 5px; 
        background-color: var(--sidebar-active-bg);
        border-radius: 0 4px 4px 0; 
    }
    /* --- END ACTIVE LINK MODIFICATIONS --- */

    /* --- Collapsed Navigation Fixes --- */
    .modern-sidebar.collapsed .nav-item {
        /* Align content to the center of the collapsed item */
        justify-content: center;
        padding: 8px 0px; 
        width: 100%;
        height: 40px;
        position: relative;
    }

    /* Collapsed active item padding adjustment for indicator */
    .modern-sidebar.collapsed .nav-item.active {
        padding: 8px 0px; 
    }
    .modern-sidebar.collapsed .nav-item.active::before {
        left: 0;
    }
    
    .modern-sidebar.collapsed .nav-item i {
        color: var(--sidebar-text-dark);
        opacity: 1;
        font-size: 20px;
        width: 24px;
    }
    
    .modern-sidebar.collapsed .nav-label {
        /* Hide label completely */
        display: none;
        opacity: 0;
        pointer-events: none;
        visibility: hidden;
    }

    .modern-sidebar.collapsed .notification-badge {
        position: absolute;
        top: 4px;
        right: 18px; 
    }

    .notification-badge {
        background: #ef4444;
        color: white;
        font-size: 10px;
        padding: 2px 6px;
        border-radius: 10px;
        margin-left: auto;
        font-weight: 600;
    }

    /* --- PROFILE AND ACTION BUTTONS (Pinned directly to bottom) --- */
    
    .user-profile-btn {
        /* CRITICAL: Pins this section to the bottom of the modern-sidebar flex container */
        margin-top: auto; 
        
        /* Separation from navigation content */
        padding-top: 8px; /* REDUCED from 12px */
        border-top: 1px solid var(--sidebar-border); 

        display: flex;
        align-items: center;
        gap: 12px;
        padding-left: 12px; 
        padding-right: 12px;
        padding-bottom: 10px;
        border-radius: 12px;
        background-color: transparent;
        color: var(--sidebar-text-dark);
        text-decoration: none;
        border-bottom: none;
        transition: all 0.2s ease;
        cursor: pointer;
        width: 100%;
        box-sizing: border-box;
        flex-shrink: 0;
    }

    .user-profile-btn:hover {
        background-color: var(--sidebar-hover-bg);
        border-color: transparent;
        transform: none;
    }

    .sidebar-footer-actions {
        display: flex;
        flex-direction: column;
        gap: 6px;
        align-items: stretch;
        justify-content: flex-start;
        width: 100%;
        box-sizing: border-box;
        padding: 0 6px 8px 6px;
        margin-top: auto;
        border-top: 1px solid var(--sidebar-border);
        padding-top: 8px;
    }
    
    /* Collapsed state for actions */
    .modern-sidebar.collapsed .sidebar-footer-actions {
        align-items: center;
        padding: 6px 0 8px 0; /* Adjusted for centered collapsed icons */
    }

    /* --- Collapsed Profile Fixes --- */
    .modern-sidebar.collapsed .user-profile-btn {
        margin-top: auto; /* Ensure it stays pinned */
        padding-top: 8px; /* Retain reduced top padding */
        border-top: 1px solid var(--sidebar-border); /* Retain separator line */
        
        justify-content: center;
        padding-left: 8px;
        padding-right: 8px;
        padding-bottom: 8px; /* Reduced bottom padding */
        width: 48px; 
        margin-left: auto; 
        margin-right: auto; 
    }
    .modern-sidebar.collapsed .user-profile-btn:hover {
        background-color: var(--sidebar-hover-bg);
        transform: none;
    }
    
    .modern-sidebar.collapsed .user-info,
    .modern-sidebar.collapsed .profile-arrow {
        display: none;
    }

    .user-avatar {
        width: 36px;
        height: 36px;
        background-color: #e2e8f0;
        border-radius: 50%;
        flex-shrink: 0;
        background-image: url('https://ui-avatars.com/api/?name=<?php echo isset($_SESSION['username']) ? urlencode($_SESSION['username']) : "U"; ?>&background=random&color=fff');
        background-size: cover;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .user-info {
        display: flex;
        flex-direction: column;
        overflow: hidden;
        flex: 1;
    }

    .user-name {
        font-weight: 600;
        font-size: 13px;
        white-space: nowrap;
        text-overflow: ellipsis;
        overflow: hidden;
    }

    .user-role {
        color: var(--sidebar-text);
        font-size: 11px;
        opacity: 0.8;
    }

    /* Logout button (Action Button) */
    .sidebar-logout-btn {
        display: flex;
        align-items: center;
        justify-content: flex-start;
        gap: 8px;
        padding: 8px 12px;
        border-radius: 10px;
        background-color: transparent;
        color: var(--sidebar-text);
        text-decoration: none;
        border: none;
        transition: all 0.18s ease;
        cursor: pointer;
        font-size: 13px;
        font-weight: 500;
        box-sizing: border-box;
        flex: 1; /* Ensures equal space sharing */
        width: 100%;
    }

    .sidebar-logout-btn:hover {
        background-color: var(--sidebar-hover-bg);
        color: var(--sidebar-text-dark);
    }

    .sidebar-logout-text {
        display: inline;
        white-space: nowrap;
        flex: 1;
    }
    .sidebar-logout-btn i {
        width: 20px; 
        text-align: center;
        flex-shrink: 0;
        font-size: 16px;
        transition: color 0.14s ease;
        color: var(--sidebar-text);
    }

    /* --- Collapsed Logout Fixes --- */
    .modern-sidebar.collapsed .sidebar-logout-btn {
        width: 44px; 
        height: 40px;
        padding: 8px;
        margin: 0;
        justify-content: center;
        flex: 0 0 44px; 
    }

    .modern-sidebar.collapsed .sidebar-logout-text {
        display: none;
    }

    /* Theme icon placed next to logout (Action Button) */
    .sidebar-theme-btn {
        display: flex;
        align-items: center;
        justify-content: flex-start;
        gap: 8px;
        padding: 8px 12px;
        border-radius: 10px;
        background: transparent;
        border: none;
        color: var(--sidebar-text);
        cursor: pointer;
        flex: 1; /* Ensures equal space sharing */
        width: 100%;
        transition: all 0.2s ease;
        box-sizing: border-box;
    }
    .sidebar-theme-btn i { 
        font-size: 16px;
        width: 20px; 
        text-align: center;
        flex-shrink: 0;
        transition: color 0.14s ease;
        color: var(--sidebar-text);
    }

    .sidebar-theme-text {
        display: inline;
        white-space: nowrap;
        margin-left: 6px;
        flex: 1;
        text-align: left;
    }

    /* --- Collapsed Theme Button Fixes --- */
    .modern-sidebar.collapsed .sidebar-theme-btn {
        width: 44px; 
        height: 40px;
        padding: 8px;
        justify-content: center;
        flex: 0 0 44px; 
    }
    .modern-sidebar.collapsed .sidebar-theme-text {
        display: none;
    }

    /* Ensure icons are consistently dark/light mode for both states */
    .modern-sidebar:not(.collapsed) .sidebar-logout-btn i,
    .modern-sidebar:not(.collapsed) .sidebar-theme-btn i,
    .modern-sidebar:not(.collapsed) .user-profile-btn i {
        color: var(--sidebar-text-dark);
    }
    .modern-sidebar.collapsed .sidebar-logout-btn i,
    .modern-sidebar.collapsed .sidebar-theme-btn i {
        color: var(--sidebar-text-dark);
    }

    /* Profile Button Specific Fix: Use the same color logic for the profile chevron */
    .user-profile-btn i {
        transition: opacity 0.2s ease, transform 0.2s ease;
        color: var(--sidebar-text);
    }
    .modern-sidebar:not(.collapsed) .user-profile-btn i {
        color: var(--sidebar-text-dark);
    }
</style>

<div class="modern-sidebar collapsed" data-theme="<?php echo $current_theme; ?>">
    
    <div class="sidebar-header">
        <div class="sidebar-brand-wrapper">
            <img src="<?php echo $base_path; ?>image/LMS.png" alt="Loan Management System" class="sidebar-brand-img">
            <div class="sidebar-brand-badge">G</div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php 
        function isActive($page) {
            return basename($_SERVER['PHP_SELF']) == $page ? 'active' : '';
        }
        ?>

        <?php if ($is_admin || $is_officer): ?>
            <a href="<?php echo $base_path; ?><?php echo $is_admin ? 'admin/' : 'officer/'; ?>dashboard.php" class="nav-item <?php echo isActive('dashboard.php'); ?>">
                <i class="fas fa-th-large"></i>
                <span class="nav-label">Dashboard</span>
            </a>

            <a href="<?php echo $base_path; ?><?php echo $is_admin ? 'admin/' : 'officer/'; ?>customers.php" class="nav-item <?php echo (isActive('customers.php') || isActive('customer_account.php')) ? 'active' : ''; ?>">
                <i class="fas fa-users"></i>
                <span class="nav-label">Customers</span>
            </a>
            
            <a href="<?php echo $base_path; ?><?php echo $is_admin ? 'admin/' : 'officer/'; ?>add_customer.php" class="nav-item <?php echo isActive('add_customer.php'); ?>">
                <i class="fas fa-user-plus"></i>
                <span class="nav-label">Add Customer</span>
            </a>

            <a href="<?php echo $base_path; ?><?php echo $is_admin ? 'admin/' : 'officer/'; ?>loans.php" class="nav-item <?php echo isActive('loans.php'); ?>">
                <i class="fas fa-file-invoice-dollar"></i>
                <span class="nav-label">Loans</span>
            </a>

            <a href="<?php echo $base_path; ?><?php echo $is_admin ? 'admin/' : 'officer/'; ?>payments.php" class="nav-item <?php echo isActive('payments.php'); ?>">
                <i class="fas fa-wallet"></i>
                <span class="nav-label">Payments</span>
            </a>

            <!-- Savings menu removed -->

            <?php if ($is_admin): ?>
                <a href="<?php echo $base_path; ?>admin/officers.php" class="nav-item <?php echo isActive('officers.php'); ?>">
                    <i class="fas fa-user-tie"></i>
                    <span class="nav-label">Officers</span>
                </a>
                <a href="<?php echo $base_path; ?>admin/reports.php" class="nav-item <?php echo isActive('reports.php'); ?>">
                    <i class="fas fa-chart-line"></i>
                    <span class="nav-label">Reports</span>
                </a>
                    <a href="<?php echo $base_path; ?>admin/notifications.php" class="nav-item <?php echo isActive('notifications.php'); ?>">
                        <i class="fas fa-bell"></i>
                        <span class="nav-label">Notifications</span>
                        <?php if (isset($unread_count) && $unread_count > 0): ?>
                            <span class="notification-badge"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </a>
            <?php endif; ?>

            <?php if ($is_officer): ?>
                <a href="<?php echo $base_path; ?>officer/notifications.php" class="nav-item <?php echo isActive('notifications.php'); ?>">
                    <i class="fas fa-bell"></i>
                    <span class="nav-label">Notifications</span>
                    <?php if (isset($unread_count) && $unread_count > 0): ?>
                        <span class="notification-badge"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>

        <?php elseif ($is_customer): ?>
            <a href="dashboard.php" class="nav-item <?php echo isActive('dashboard.php'); ?>">
                <i class="fas fa-th-large"></i>
                <span class="nav-label">Dashboard</span>
            </a>
            <a href="apply_loan.php" class="nav-item <?php echo isActive('apply_loan.php'); ?>">
                <i class="fas fa-pen-fancy"></i>
                <span class="nav-label">Apply Loan</span>
            </a>
            <a href="my_loans.php" class="nav-item <?php echo isActive('my_loans.php'); ?>">
                <i class="fas fa-list-ul"></i>
                <span class="nav-label">My Loans</span>
            </a>
            <a href="payments.php" class="nav-item <?php echo isActive('payments.php'); ?>">
                <i class="fas fa-history"></i>
                <span class="nav-label">History</span>
            </a>
        <?php endif; ?>
    </nav>
    

    <!-- Officer profile button removed. Footer actions reorganized below. -->

    <?php if (isset($_SESSION['username'])): ?>
        <div class="sidebar-footer-actions" style="display: flex; flex-direction: column; gap: 8px; align-items: stretch; justify-content: flex-end; width: 100%; box-sizing: border-box; padding: 0 6px 8px 6px; margin-top: auto; border-top: 1px solid var(--sidebar-border); padding-top: 8px;">
            <?php $theme_label = (isset($current_theme) && $current_theme === 'dark') ? 'Switch to Light' : 'Switch to Dark'; ?>
            <a href="javascript:void(0)" onclick="toggleTheme()" class="sidebar-theme-btn nav-item" title="<?php echo $theme_label; ?>" style="width: 100%;">
                <i class="fas fa-<?php echo isset($current_theme) && $current_theme === 'dark' ? 'sun' : 'moon'; ?>"></i>
                <span class="nav-label"><?php echo $theme_label; ?></span>
            </a>
            <a href="<?php echo $base_path; ?>logout.php" class="sidebar-logout-btn nav-item" title="Logout" style="width: 100%;">
                <i class="fas fa-sign-out-alt"></i>
                <span class="nav-label">Logout</span>
            </a>
        </div>
    <?php endif; ?>
</div>

<script>
// HOVER LOGIC for Sidebar
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.querySelector('.modern-sidebar');
    const body = document.body;
    
    // Responsive breakpoints matching CSS
    const desktopQuery = window.matchMedia('(min-width: 992px)');
    const tabletQuery = window.matchMedia('(min-width: 768px) and (max-width: 991px)');
    const mobileQuery = window.matchMedia('(max-width: 767px)');
    
    if (sidebar) {
        // Default State
        sidebar.classList.add('collapsed');
        body.classList.add('sidebar-collapsed');
        const container = sidebar.closest('.admin-container, .officer-container');
        if (container) container.classList.add('sidebar-collapsed');

        // Mobile toggle setup - always create toggle and backdrop so resize works reliably
        const backdrop = document.createElement('div');
        backdrop.className = 'mobile-nav-backdrop';
        document.body.appendChild(backdrop);
        const toggle = document.createElement('button');
        toggle.className = 'mobile-nav-toggle';
        toggle.setAttribute('aria-label', 'Toggle navigation');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('type', 'button');
        toggle.innerHTML = '<i class="fas fa-bars" aria-hidden="true"></i>';
        // Make toggle keyboard accessible (Enter / Space)
        toggle.addEventListener('keydown', function(e){
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle.click(); }
        });
        document.body.appendChild(toggle);

        function openMobileNav(){
            sidebar.classList.add('open');
            backdrop.classList.add('visible');
            sidebar.classList.remove('collapsed');
            toggle.setAttribute('aria-expanded', 'true');
        }
        function closeMobileNav(){
            sidebar.classList.remove('open');
            backdrop.classList.remove('visible');
            sidebar.classList.add('collapsed');
            toggle.setAttribute('aria-expanded', 'false');
        }
        toggle.addEventListener('click', function(){
            if (sidebar.classList.contains('open')) { closeMobileNav(); } else { openMobileNav(); }
        });
        backdrop.addEventListener('click', closeMobileNav);

        // Desktop: hover expand/collapse (active at ≥992px)
        function expandSidebar() {
            if (desktopQuery.matches) {
                sidebar.classList.remove('collapsed');
                body.classList.remove('sidebar-collapsed');
                if (container) container.classList.remove('sidebar-collapsed');
                window.dispatchEvent(new Event('resize'));
            }
        }
        function collapseSidebar() {
            if (desktopQuery.matches) {
                sidebar.classList.add('collapsed');
                body.classList.add('sidebar-collapsed');
                if (container) container.classList.add('sidebar-collapsed');
                window.dispatchEvent(new Event('resize'));
            }
        }
        
        // Only attach hover handlers when on desktop (≥992px) and device is not touch-capable
        if (!('ontouchstart' in window) && desktopQuery.matches) {
            sidebar.addEventListener('mouseenter', expandSidebar);
            sidebar.addEventListener('mouseleave', collapseSidebar);
        } else {
            // On touch devices or tablets/mobile, keep sidebar collapsed by default and rely on toggle
            sidebar.classList.add('collapsed');
        }
        
        // Update behavior on window resize to handle responsive transitions
        function updateSidebarBehavior() {
            // Remove all event listeners and re-attach based on current breakpoint
            sidebar.removeEventListener('mouseenter', expandSidebar);
            sidebar.removeEventListener('mouseleave', collapseSidebar);
            
            if (!('ontouchstart' in window) && desktopQuery.matches) {
                sidebar.addEventListener('mouseenter', expandSidebar);
                sidebar.addEventListener('mouseleave', collapseSidebar);
            }
            
            // Close mobile nav when transitioning to tablet/desktop
            if (!mobileQuery.matches && sidebar.classList.contains('open')) {
                closeMobileNav();
            }
        }
        
        // Listen for responsive changes
        desktopQuery.addListener(updateSidebarBehavior);
        tabletQuery.addListener(updateSidebarBehavior);
        mobileQuery.addListener(updateSidebarBehavior);
    }
});

// Sync current theme to the document body so `[data-theme]` CSS rules apply globally
document.addEventListener('DOMContentLoaded', function() {
    try {
        document.body.setAttribute('data-theme', '<?php echo $current_theme; ?>');
        if ('<?php echo $current_theme; ?>' === 'dark') {
            document.body.classList.add('dark-mode');
        } else {
            document.body.classList.remove('dark-mode');
        }
    } catch (e) {}
});

// Toggle Theme Function
window.toggleTheme = function() {
    const currentPath = window.location.pathname + window.location.search;
    window.location.href = '<?php echo $base_path; ?>toggle_theme.php?redirect=' + encodeURIComponent(currentPath);
};

// Re-Auth Modal Logic (Preserved)
(function(){
    var timeoutMs=300000;var warningMs=240000;var timer=null;var warningTimer=null;
    function resetTimer(){if(timer)clearTimeout(timer);if(warningTimer)clearTimeout(warningTimer);var modal=document.getElementById('reauthModal');if(modal)modal.style.display='none';warningTimer=setTimeout(function(){showReauthModal(true);},warningMs);timer=setTimeout(function(){try{window.location.href='<?php echo $base_path; ?>logout.php?expired=1&redirect='+encodeURIComponent(window.location.pathname+window.location.search);}catch(e){window.location.href='<?php echo $base_path; ?>logout.php?expired=1';}},timeoutMs);}window.showReauthModal=function(isWarning){var modal=document.getElementById('reauthModal');if(!modal)return;modal.style.display='flex';var title=modal.querySelector('.reauth-modal-title');var message=modal.querySelector('.reauth-modal-message');if(isWarning){title.textContent='Session Expiring Soon';message.textContent='Your session will expire in 1 minute due to inactivity. Please re-authenticate to continue.';}};window.reauthenticateUser=function(){var username=document.getElementById('reauthUsername').value;var password=document.getElementById('reauthPassword').value;var modal=document.getElementById('reauthModal');var statusDiv=modal.querySelector('.reauth-status');if(!username||!password){statusDiv.innerHTML='<div class="alert alert-warning">Enter username and password.</div>';return;}statusDiv.innerHTML='<div class="alert alert-info">Authenticating...</div>';fetch('<?php echo $base_path; ?>api/check_session.php?action=reauth',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'username='+encodeURIComponent(username)+'&password='+encodeURIComponent(password)}).then(response=>response.json()).then(data=>{if(data.status==='success'){modal.style.display='none';document.getElementById('reauthUsername').value='';document.getElementById('reauthPassword').value='';resetTimer();}else{statusDiv.innerHTML='<div class="alert alert-danger">'+data.message+'</div>';document.getElementById('reauthPassword').value='';}}).catch(error=>{statusDiv.innerHTML='<div class="alert alert-danger">Authentication failed.</div>';});};window.reauthLogout=function(){try{window.location.href='<?php echo $base_path; ?>logout.php';}catch(e){}};window.closeReauthModal=function(){var modal=document.getElementById('reauthModal');if(modal)modal.style.display='none';};['mousemove','mousedown','keydown','touchstart','scroll','visibilitychange'].forEach(function(evt){document.addEventListener(evt,function(e){if(evt==='visibilitychange'&&document.hidden)return;if(evt==='keydown'&&e.target&&(e.target.id==='reauthUsername'||e.target.id==='reauthPassword'))return;resetTimer();},{passive:true});});document.addEventListener('DOMContentLoaded',function(){resetTimer();});})();
</script>
<script>
</script>

<div id="reauthModal" class="reauth-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; justify-content:center; align-items:center;">
    <div class="reauth-modal-content" style="background:white; padding:20px; border-radius:12px; width:320px; box-shadow:0 4px 20px rgba(0,0,0,0.2);">
        <h2 class="reauth-modal-title" style="margin-top:0; font-size:18px; color:#333;">Session Expiring</h2>
        <p class="reauth-modal-message" style="font-size:14px; color:#666;">Please re-authenticate.</p>
        <div class="reauth-status"></div>
        <form onsubmit="event.preventDefault(); reauthenticateUser();">
            <input type="text" id="reauthUsername" class="form-control" style="width:100%; padding:8px; margin-bottom:10px; border:1px solid #ddd; border-radius:4px;" placeholder="Username" autocomplete="off">
            <input type="password" id="reauthPassword" class="form-control" style="width:100%; padding:8px; margin-bottom:15px; border:1px solid #ddd; border-radius:4px;" placeholder="Password" autocomplete="off">
            <div style="display:flex; gap:10px;">
                <button type="submit" style="flex:1; padding:8px; background:#0ea5e9; color:white; border:none; border-radius:4px; cursor:pointer;">Login</button>
                <button type="button" onclick="reauthLogout()" style="flex:1; padding:8px; background:#f1f5f9; color:#333; border:1px solid #ddd; border-radius:4px; cursor:pointer;">Logout</button>
            </div>
        </form>
    </div>
</div>

<script>
// Badge refresher + storage listener
(function(){
    var apiUrl = '<?php echo (isset($base_path) ? rtrim($base_path, '/') : ''); ?>/api/get_unread_count.php';
    if (!apiUrl || apiUrl.indexOf('get_unread_count.php') === -1) apiUrl = 'api/get_unread_count.php';

    window.updateNotificationBadge = function(){
        try{
            fetch(apiUrl, { credentials: 'same-origin' })
                .then(function(r){ return r.json(); })
                .then(function(j){
                    var count = parseInt(j.unread_count) || 0;
                    var links = document.querySelectorAll('.sidebar-nav a');
                    links.forEach(function(a){
                        try{
                            var href = a.getAttribute('href') || '';
                            if(href.indexOf('notifications.php') !== -1){
                                var badge = a.querySelector('.notification-badge');
                                if(count > 0){
                                    if(!badge){ badge = document.createElement('span'); badge.className = 'notification-badge'; a.appendChild(badge); }
                                    badge.textContent = count;
                                } else {
                                    if(badge) badge.remove();
                                }
                            }
                        }catch(e){}
                    });
                }).catch(function(){/* ignore errors */});
        }catch(e){}
    };

    document.addEventListener('DOMContentLoaded', function(){
        window.updateNotificationBadge();
    });

    window.addEventListener('storage', function(e){
        try {
            if(!e) return;
            if (e.key === 'notifications_updated') {
                if (typeof window.updateNotificationBadge === 'function') window.updateNotificationBadge();
            }
        } catch(err) {}
    });
})();
</script>

<!-- Mobile sidebar overlay and toggle script (removed duplicate - using mobile-nav-toggle from earlier script) -->
<div id="sidebarOverlay" class="sidebar-overlay" aria-hidden="true"></div>
