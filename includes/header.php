<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' | ' : '' ?><?= SITE_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<!-- Particle Background -->
<div class="particle-bg" id="particles"></div>

<!-- Navigation -->
<nav class="navbar" id="navbar">
    <div class="nav-container">
        <a href="<?= BASE_URL ?>/index.php" class="nav-brand">
            <div class="nav-logo">
                <i class="fas fa-microchip"></i>
            </div>
            <div class="nav-title">
                <span class="nav-title-main">MZU FIS</span>
                <span class="nav-title-sub">Faculty Information System</span>
            </div>
        </a>
        <div class="nav-links" id="navLinks">
            <a href="<?= BASE_URL ?>/index.php" class="nav-link"><i class="fas fa-home"></i> Home</a>
            <a href="<?= BASE_URL ?>/faculty.php" class="nav-link"><i class="fas fa-users"></i> Faculty</a>
            <a href="<?= BASE_URL ?>/departments.php" class="nav-link"><i class="fas fa-building"></i> Departments</a>
            <a href="<?= BASE_URL ?>/publications.php" class="nav-link"><i class="fas fa-book-open"></i> Publications</a>
            <a href="<?= BASE_URL ?>/research.php" class="nav-link"><i class="fas fa-flask"></i> Research</a>
        </div>
        <div class="nav-actions">
            <a href="<?= BASE_URL ?>/admin/login.php" class="btn-admin">
                <i class="fas fa-shield-alt"></i> Admin
            </a>
            <button class="nav-toggle" id="navToggle">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>
</nav>
