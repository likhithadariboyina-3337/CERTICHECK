<?php
/**
 * CertiCheck – Shared Public/User Navigation Bar & Minimal Footer
 */
require_once __DIR__ . '/auth.php';

function render_public_head(string $title, bool $includeQrScript = false): void
{
    $safeTitle = e($title);
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{$safeTitle}</title>
  <link rel="icon" type="image/png" href="images/certicheck-seal.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="css/style.css" />
HTML;
    if ($includeQrScript) {
        echo "\n  <script src=\"js/qrcode.js\" defer></script>";
    }
    echo "\n</head>\n<body>\n";
}

function render_public_navbar(string $activePage = ''): void
{
    $user = current_user();
    $admin = current_admin();
    ?>
  <header class="navbar">
    <div class="container navbar-inner">
      <a href="index.html" class="brand-link" aria-label="CertiCheck Home">
        <img src="images/certicheck-seal-nav.png" alt="CertiCheck Verification Seal" class="brand-seal-nav" />
        <span class="brand-wordmark">
          <span class="word-certi">certi</span><span class="word-check">check</span>
        </span>
      </a>

      <nav aria-label="Primary Navigation">
        <ul class="nav-menu">
          <li><a href="index.html#home" class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>">Home</a></li>
          <li><a href="index.html#about" class="nav-link">About</a></li>
          <li><a href="verify.php" class="nav-link <?= $activePage === 'verify' ? 'active' : '' ?>">Verify Certificate</a></li>
          <li><a href="index.html#features" class="nav-link">Features</a></li>
          <li><a href="index.html#contact" class="nav-link">Contact</a></li>
        </ul>
      </nav>

      <div class="nav-actions">
        <?php if ($admin): ?>
          <a href="admin/dashboard.php" class="btn btn-outline-light">Admin Panel</a>
          <a href="logout.php" class="btn btn-primary">Logout</a>
        <?php elseif ($user): ?>
          <a href="dashboard.php" class="btn btn-outline-light">Dashboard</a>
          <a href="logout.php" class="btn btn-primary">Logout</a>
        <?php else: ?>
          <a href="login.php" class="btn btn-outline-light">Login</a>
          <a href="register.php" class="btn btn-primary">Get Started</a>
        <?php endif; ?>
      </div>

      <button type="button" class="nav-toggle" id="navToggle" aria-label="Toggle Navigation" aria-expanded="false">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
          <line x1="3" y1="6" x2="21" y2="6"></line>
          <line x1="3" y1="12" x2="21" y2="12"></line>
          <line x1="3" y1="18" x2="21" y2="18"></line>
        </svg>
      </button>
    </div>

    <div class="mobile-drawer" id="mobileDrawer">
      <ul class="mobile-nav-list">
        <li><a href="index.html#home">Home</a></li>
        <li><a href="index.html#about">About</a></li>
        <li><a href="verify.php">Verify Certificate</a></li>
        <li><a href="index.html#features">Features</a></li>
        <li><a href="index.html#contact">Contact</a></li>
      </ul>
      <div class="mobile-nav-actions">
        <?php if ($admin): ?>
          <a href="admin/dashboard.php" class="btn btn-outline-light">Admin Panel</a>
          <a href="logout.php" class="btn btn-primary">Logout</a>
        <?php elseif ($user): ?>
          <a href="dashboard.php" class="btn btn-outline-light">Dashboard</a>
          <a href="logout.php" class="btn btn-primary">Logout</a>
        <?php else: ?>
          <a href="login.php" class="btn btn-outline-light">Login</a>
          <a href="register.php" class="btn btn-primary">Get Started</a>
        <?php endif; ?>
      </div>
    </div>
  </header>
    <?php
}

function render_public_footer(): void
{
    ?>
  <footer class="footer">
    <div class="container footer-inner">
      <img src="images/certicheck-logo.png" alt="CertiCheck Official Logo" class="footer-logo" />
      <p class="footer-tagline">Digital Trust. Verified Confidence.</p>
      <p class="footer-copy">&copy; 2026 CertiCheck. All Rights Reserved.</p>
    </div>
  </footer>
  <script src="js/main.js"></script>
</body>
</html>
    <?php
}
