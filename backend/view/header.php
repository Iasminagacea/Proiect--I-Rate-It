<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;

// Function to check if current page is active
function isActive($pageName) {
    $currentPage = basename($_SERVER['PHP_SELF']);
    return $currentPage === $pageName ? 'class="active"' : '';
}

// Determine the correct base path for assets based on current file location
$currentDir = dirname($_SERVER['SCRIPT_NAME']);
$pathParts = explode('/', trim($currentDir, '/'));

// Check if we're in frontend or backend directory
if (in_array('frontend', $pathParts)) {
    // We're calling from frontend
    $basePath = '.';
} elseif (in_array('backend', $pathParts)) {
    // We're calling from backend
    $basePath = '../../frontend';
} else {
    // Default fallback
    $basePath = 'frontend';
}
?>
<!DOCTYPE html>
<html lang="ro">
<head>    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">    <title>IRI - I Rate It!</title>
    <link rel="stylesheet" href="<?= $basePath ?>/styles/styles.css">
    <link rel="stylesheet" href="<?= $basePath ?>/styles/dropdown.css">
    <link rel="stylesheet" href="<?= $basePath ?>/styles/mobile-menu.css">
    <link rel="stylesheet" href="<?= $basePath ?>/styles/nav-icons.css">
    <link rel="stylesheet" href="<?= $basePath ?>/styles/enhanced-navbar.css">
    <script src="<?= $basePath ?>/script.js" defer></script>
    <script src="<?= $basePath ?>/ajax.js" defer></script>
</head>
<body>
    <header>
        <div class="logo-container">
            <div class="logo">
                <span class="logo-star">★</span>
                <span class="logo-text">IRI</span>
            </div>
            <div class="logo-details">
                <span class="logo-subtitle">I Rate It!</span>
                <div class="logo-stars">
                    <span>★</span>
                    <span>★</span>
                    <span>★</span>
                </div>
            </div>
        </div>        <div class="mobile-menu-toggle" aria-label="Toggle mobile menu">
            <span></span>
            <span></span>
            <span></span>
        </div>
        <nav>
            <ul>                
                <?php if (in_array('frontend', $pathParts)): ?>
                    <!-- Navigation for frontend pages -->
                    <li><a href="index.php" <?= isActive('index.php') ?>>Acasă</a></li>
                    <li><a href="top-rated.php" <?= isActive('top-rated.php') ?>>Top Rated</a></li>
                    <li><a href="categories.php" <?= isActive('categories.php') ?>>Categorii</a></li>
                    <?php if ($isAdmin): ?>
                        <li><a href="add-entity.html" <?= isActive('add-entity.html') ?>>Adaugă entitate</a></li>
                    <?php endif; ?>
                    <li><a href="dashboard.php" <?= isActive('dashboard.php') ?>>Dashboard</a></li>
                    <?php if ($isLoggedIn): ?>
                        <li><a href="profile.php" <?= isActive('profile.php') ?>>Profil</a></li>
                        <li><a href="logout.php">Logout (<?= htmlspecialchars($_SESSION['username']) ?>)</a></li>
                    <?php else: ?>
                        <li><a href="login.php" <?= isActive('login.php') ?>><i class="nav-icon login-icon"></i>Login</a></li>
                        <li><a href="register.php" <?= isActive('register.php') ?>><i class="nav-icon register-icon"></i>Register</a></li>
                    <?php endif; ?>
                    
                    <?php if ($isAdmin): ?>
                        <li class="dropdown">
                            <a href="#" class="dropdown-toggle">
                                <i class="nav-icon admin-icon"></i>Admin <span class="caret">▼</span>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a href="../backend/controller/admin-entities.php" <?= isActive('admin-entities.php') ?>>Entități</a></li>
                                <li><a href="../backend/controller/admin-reviews.php" <?= isActive('admin-reviews.php') ?>>Recenzii</a></li>
                                <li><a href="import.php" <?= isActive('import.php') ?>>Import/Export</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                    
                    <li><a href="documentation.php" <?= isActive('documentation.php') ?> class="doc-link">📄 Docs</a></li>
                <?php else: ?>
                    <!-- Navigation for backend pages -->
                    <li><a href="../../frontend/index.php" <?= isActive('index.php') ?>>Acasă</a></li>
                    <li><a href="../../frontend/top-rated.php" <?= isActive('top-rated.php') ?>>Top Rated</a></li>
                    <li><a href="../../frontend/categories.php" <?= isActive('categories.php') ?>>Categorii</a></li>
                    <?php if ($isAdmin): ?>
                        <li><a href="../../frontend/add-entity.html" <?= isActive('add-entity.html') ?>>Adaugă entitate</a></li>
                    <?php endif; ?>
                    <li><a href="../../frontend/dashboard.php" <?= isActive('dashboard.php') ?>>Dashboard</a></li>
                    <?php if ($isLoggedIn): ?>
                        <li><a href="../../frontend/profile.php" <?= isActive('profile.php') ?>>Profil</a></li>
                        <li><a href="../../frontend/logout.php">Logout (<?= htmlspecialchars($_SESSION['username']) ?>)</a></li>
                    <?php else: ?>
                        <li><a href="../../frontend/login.php" <?= isActive('login.php') ?>><i class="nav-icon login-icon"></i>Login</a></li>
                        <li><a href="../../frontend/register.php" <?= isActive('register.php') ?>><i class="nav-icon register-icon"></i>Register</a></li>
                    <?php endif; ?>
                    
                    <?php if ($isAdmin): ?>
                        <li class="dropdown">
                            <a href="#" class="dropdown-toggle">
                                <i class="nav-icon admin-icon"></i>Admin <span class="caret">▼</span>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a href="admin-entities.php" <?= isActive('admin-entities.php') ?>>Entități</a></li>
                                <li><a href="admin-reviews.php" <?= isActive('admin-reviews.php') ?>>Recenzii</a></li>
                                <li><a href="../../frontend/import.php" <?= isActive('import.php') ?>>Import/Export</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                    
                    <li><a href="../../frontend/documentation.php" <?= isActive('documentation.php') ?> class="doc-link">📄 Docs</a></li>
                <?php endif; ?>
            </ul>
        </nav>
        <div class="mobile-nav-overlay"></div>
    </header>
      <script>
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuToggle = document.querySelector('.mobile-menu-toggle');
            const mobileCloseBtn = document.querySelector('.mobile-close-btn');
            const navMenu = document.querySelector('nav ul');
            const overlay = document.querySelector('.mobile-nav-overlay');
            const dropdowns = document.querySelectorAll('.dropdown-toggle');
            const menuItems = document.querySelectorAll('nav ul li');
            
            // Add animation delay to menu items
            menuItems.forEach((item, index) => {
                item.style.setProperty('--i', index);
            });
            
            // Open mobile menu
            mobileMenuToggle.addEventListener('click', function() {
                this.classList.toggle('active');
                navMenu.classList.toggle('active');
                overlay.classList.toggle('active');
                document.body.classList.toggle('menu-open');
            });
            
            // Close with X button in mobile nav header
            if (mobileCloseBtn) {
                mobileCloseBtn.addEventListener('click', function() {
                    mobileMenuToggle.classList.remove('active');
                    navMenu.classList.remove('active');
                    overlay.classList.remove('active');
                    document.body.classList.remove('menu-open');
                });
            }
            
            // Close when clicking on overlay
            overlay.addEventListener('click', function() {
                mobileMenuToggle.classList.remove('active');
                navMenu.classList.remove('active');
                this.classList.remove('active');
                document.body.classList.remove('menu-open');
            });
            
            // For mobile, make dropdowns toggleable with click
            dropdowns.forEach(dropdown => {
                dropdown.addEventListener('click', function(e) {
                    if (window.innerWidth <= 768) {
                        e.preventDefault();
                        
                        // Close other open dropdowns
                        const allDropdowns = document.querySelectorAll('.dropdown');
                        allDropdowns.forEach(dd => {
                            if (dd !== this.closest('.dropdown') && dd.classList.contains('active')) {
                                dd.classList.remove('active');
                            }
                        });
                        
                        this.closest('.dropdown').classList.toggle('active');
                    }
                });
            });
            
            // Close mobile menu when a link is clicked (except dropdown toggles)
            const navLinks = document.querySelectorAll('nav a:not(.dropdown-toggle)');
            navLinks.forEach(link => {
                link.addEventListener('click', function() {
                    if (window.innerWidth <= 768 && navMenu.classList.contains('active')) {
                        // If inside a dropdown, don't close menu
                        if (!this.closest('.dropdown-menu')) {
                            mobileMenuToggle.classList.remove('active');
                            navMenu.classList.remove('active');
                            overlay.classList.remove('active');
                            document.body.classList.remove('menu-open');
                        }
                    }
                });
            });        });
    </script>
