<?php
// includes/sidebar_admin.php
$currentPage = $currentPage ?? '';
?>
<aside class="sidebar">
  <div class="sidebar-logo">
    Élite<span>Admin Panel</span>
  </div>

  <nav>
    <div class="nav-section">Main</div>
    <a href="dashboard.php" class="<?= $currentPage==='dashboard' ? 'active' : '' ?>">
      <i class="fas fa-chart-pie"></i> Dashboard
    </a>
    <a href="orders.php" class="<?= $currentPage==='orders' ? 'active' : '' ?>">
      <i class="fas fa-clipboard-list"></i> All Orders
    </a>
    <a href="reports.php" class="<?= $currentPage==='reports' ? 'active' : '' ?>">
      <i class="fas fa-chart-bar"></i> Reports
    </a>

    <div class="nav-section">Manage</div>
    <a href="users.php" class="<?= $currentPage==='users' ? 'active' : '' ?>">
      <i class="fas fa-users"></i> Users
    </a>
    <a href="menu.php" class="<?= $currentPage==='menu' ? 'active' : '' ?>">
      <i class="fas fa-utensils"></i> Menu Items
    </a>
    <a href="packages.php" class="<?= $currentPage==='packages' ? 'active' : '' ?>">
      <i class="fas fa-box-open"></i> Packages
    </a>

    <div class="nav-section">Account</div>
    <a href="../index.php" target="_blank">
      <i class="fas fa-globe"></i> View Website
    </a>
    <a href="../auth/logout.php">
      <i class="fas fa-sign-out-alt"></i> Logout
    </a>
  </nav>

  <div class="sidebar-user">
    <div class="avatar"><?= strtoupper(substr($_SESSION['name'] ?? 'A', 0, 1)) ?></div>
    <div class="user-info">
      <div class="name"><?= htmlspecialchars($_SESSION['name'] ?? 'Admin') ?></div>
      <div class="role">Administrator</div>
    </div>
  </div>
</aside>
