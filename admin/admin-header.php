<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' | ' : '' ?>MZU Admin Panel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
</head>
<body>
<div class="admin-layout">
    <!-- Sidebar -->
    <aside class="sidebar" id="adminSidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo"><i class="fas fa-microchip"></i></div>
            <div>
                <div class="sidebar-title">MZU Admin</div>
                <div class="sidebar-sub">Faculty Information System</div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section-label">Main</div>
            <a href="<?= BASE_URL ?>/admin/dashboard.php" class="sidebar-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="<?= BASE_URL ?>/admin/faculty.php" class="sidebar-link"><i class="fas fa-users"></i> Faculty Members</a>
            <a href="<?= BASE_URL ?>/admin/add-faculty.php" class="sidebar-link"><i class="fas fa-user-plus"></i> Add Faculty</a>
            <div class="nav-section-label">Data</div>
            <a href="<?= BASE_URL ?>/admin/departments.php" class="sidebar-link"><i class="fas fa-building"></i> Departments</a>
            <a href="<?= BASE_URL ?>/admin/publications.php" class="sidebar-link"><i class="fas fa-book-open"></i> Publications</a>
            <a href="<?= BASE_URL ?>/admin/projects.php" class="sidebar-link"><i class="fas fa-project-diagram"></i> Projects</a>
            <div class="nav-section-label">System</div>
            <a href="<?= BASE_URL ?>/index.php" class="sidebar-link" target="_blank"><i class="fas fa-external-link-alt"></i> View Site</a>
            <a href="<?= BASE_URL ?>/admin/change-password.php" class="sidebar-link"><i class="fas fa-key"></i> Change Password</a>
        </nav>
        <div class="sidebar-footer">
            <div class="admin-user-info">
                <div class="admin-avatar"><i class="fas fa-shield-alt"></i></div>
                <div>
                    <div class="admin-user-name"><?= sanitize($_SESSION['admin_name'] ?? 'Admin') ?></div>
                    <div class="admin-user-role">System Administrator</div>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/admin/logout.php" class="sidebar-logout">
                <i class="fas fa-sign-out-alt"></i> Sign Out
            </a>
        </div>
    </aside>

    <!-- Main -->
    <div class="admin-main">
        <!-- Topbar -->
        <div class="topbar">
            <div class="topbar-left">
                <button class="topbar-btn" id="sidebarToggle" style="display:none; border:none; background:var(--bg-card); cursor:pointer;">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <div class="topbar-title"><?= isset($pageTitle) ? sanitize($pageTitle) : 'Admin Panel' ?></div>
                    <?php if (isset($breadcrumbs)): ?>
                    <div class="topbar-breadcrumb">
                        <?php foreach ($breadcrumbs as $i => $b): ?>
                        <?php if ($i > 0): ?><i class="fas fa-chevron-right"></i><?php endif; ?>
                        <?php if (isset($b['url'])): ?>
                        <a href="<?= $b['url'] ?>"><?= sanitize($b['label']) ?></a>
                        <?php else: ?>
                        <span><?= sanitize($b['label']) ?></span>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="topbar-right">
                <a href="<?= BASE_URL ?>/index.php" target="_blank" class="topbar-btn" title="View Public Site"><i class="fas fa-eye"></i></a>
                <a href="<?= BASE_URL ?>/admin/add-faculty.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Add Faculty
                </a>
            </div>
        </div>
        <div class="page-content">
