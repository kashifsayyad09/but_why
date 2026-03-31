<?php
require_once __DIR__ . '/../includes/functions.php';
$categories = getCategories();
$theme = getUserTheme();
$csrf = generateCSRF();
$currentUser = getCurrentUser();
$notifications = isLoggedIn() ? getUnreadNotifications($_SESSION['user_id']) : [];
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' | ' : '' ?><?= APP_NAME ?></title>
    <meta name="description" content="<?= isset($pageDesc) ? sanitize($pageDesc) : 'Share tech problems and solutions with the community.' ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&family=Fraunces:ital,opsz,wght@0,9..144,400;1,9..144,300&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <?= isset($extraCSS) ? $extraCSS : '' ?>
</head>
<body class="<?= $theme ?>-theme">

<!-- ====== NAVBAR ====== -->
<nav class="navbar" id="navbar">
    <div class="nav-container">
        <!-- Logo -->
        <a href="<?= APP_URL ?>/index.php" class="nav-logo">
            <span class="logo-icon"><i class="fas fa-bolt"></i></span>
            <span class="logo-text">Tech<strong>Solver</strong></span>
        </a>

        <!-- Search Bar -->
        <div class="nav-search" id="navSearch">
            <form action="<?= APP_URL ?>/search.php" method="GET" class="search-form">
                <div class="search-wrapper">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" name="q" placeholder="Search problems &amp; solutions..." 
                           class="search-input" id="globalSearch"
                           value="<?= isset($_GET['q']) ? sanitize($_GET['q']) : '' ?>"
                           autocomplete="off">
                    <div class="search-dropdown" id="searchDropdown"></div>
                </div>
                <button type="submit" class="search-btn">Search</button>
            </form>
        </div>

        <!-- Nav Actions -->
        <div class="nav-actions">
            <!-- Theme Toggle -->
            <button class="theme-toggle" id="themeToggle" title="Toggle theme">
                <i class="fas fa-sun" id="themeIconLight"></i>
                <i class="fas fa-moon" id="themeIconDark"></i>
            </button>

            <?php if (isLoggedIn()): ?>
                <!-- Notifications -->
                <div class="notif-wrapper">
                    <button class="notif-btn" id="notifBtn">
                        <i class="fas fa-bell"></i>
                        <?php if (count($notifications) > 0): ?>
                            <span class="notif-badge"><?= count($notifications) ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="notif-dropdown" id="notifDropdown">
                        <div class="notif-header">
                            <span>Notifications</span>
                            <a href="<?= APP_URL ?>/notifications.php" class="notif-see-all">See all</a>
                        </div>
                        <?php if (empty($notifications)): ?>
                            <div class="notif-empty"><i class="fas fa-check-circle"></i> All caught up!</div>
                        <?php else: ?>
                            <?php foreach ($notifications as $n): ?>
                                <a href="<?= sanitize($n['link'] ?? '#') ?>" class="notif-item">
                                    <i class="fas fa-circle notif-dot"></i>
                                    <div>
                                        <p><?= sanitize($n['message']) ?></p>
                                        <small><?= timeAgo($n['created_at']) ?></small>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- User Menu -->
                <div class="user-menu-wrapper">
                    <button class="user-menu-btn" id="userMenuBtn">
                        <?php if ($currentUser['avatar']): ?>
                            <img src="<?= APP_URL . '/' . $currentUser['avatar'] ?>" alt="avatar" class="user-avatar">
                        <?php else: ?>
                            <div class="user-avatar-placeholder"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></div>
                        <?php endif; ?>
                        <span class="user-name-nav"><?= sanitize($_SESSION['user_name']) ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="user-dropdown" id="userDropdown">
                        <a href="<?= APP_URL ?>/profile.php?u=<?= $_SESSION['user_name'] ?>"><i class="fas fa-user"></i> My Profile</a>
                        <a href="<?= APP_URL ?>/my-posts.php"><i class="fas fa-file-alt"></i> My Posts</a>
                        <a href="<?= APP_URL ?>/bookmarks.php"><i class="fas fa-bookmark"></i> Bookmarks</a>
                        <a href="<?= APP_URL ?>/settings.php"><i class="fas fa-cog"></i> Settings</a>
                        <?php if (isAdmin()): ?>
                            <hr class="dropdown-divider">
                            <a href="<?= APP_URL ?>/admin/index.php" class="admin-link"><i class="fas fa-shield-alt"></i> Admin Panel</a>
                        <?php endif; ?>
                        <hr class="dropdown-divider">
                        <a href="<?= APP_URL ?>/logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>

                <a href="<?= APP_URL ?>/post-problem.php" class="btn btn-primary btn-nav">
                    <i class="fas fa-plus"></i> Share Solution
                </a>

            <?php else: ?>
                <a href="<?= APP_URL ?>/login.php" class="btn btn-ghost">Login</a>
                <a href="<?= APP_URL ?>/register.php" class="btn btn-primary">Sign Up</a>
            <?php endif; ?>

            <!-- Mobile Menu Toggle -->
            <button class="mobile-menu-btn" id="mobileMenuBtn">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>

    <!-- Category Navigation -->
    <div class="category-nav" id="categoryNav">
        <div class="category-nav-inner">
            <a href="<?= APP_URL ?>/index.php" class="cat-link <?= $currentPage === 'index.php' && !isset($_GET['cat']) ? 'active' : '' ?>">
                <i class="fas fa-home"></i> All
            </a>
            <?php foreach ($categories as $cat): ?>
                <a href="<?= APP_URL ?>/category.php?slug=<?= $cat['slug'] ?>" 
                   class="cat-link <?= (isset($_GET['cat']) && $_GET['cat'] === $cat['slug']) || (isset($_GET['slug']) && $_GET['slug'] === $cat['slug']) ? 'active' : '' ?>"
                   style="--cat-color: <?= $cat['color'] ?>">
                    <i class="fas fa-<?= $cat['icon'] ?>"></i>
                    <?= sanitize($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Mobile Dropdown Menu -->
    <div class="mobile-menu" id="mobileMenu">
        <div class="mobile-menu-inner">
            <form action="<?= APP_URL ?>/search.php" method="GET">
                <input type="text" name="q" placeholder="Search..." class="mobile-search">
            </form>
            <?php foreach ($categories as $cat): ?>
                <a href="<?= APP_URL ?>/category.php?slug=<?= $cat['slug'] ?>">
                    <i class="fas fa-<?= $cat['icon'] ?>" style="color: <?= $cat['color'] ?>"></i>
                    <?= sanitize($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</nav>

<div class="main-content-wrapper">
