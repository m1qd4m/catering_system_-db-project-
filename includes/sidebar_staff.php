<?php
// includes/sidebar_staff.php
$currentPage = $currentPage ?? '';
?>
<aside class="sidebar">
  <div class="sidebar-logo">
    Élite<span>Staff Panel</span>
  </div>
  <nav>
    <div class="nav-section">Orders</div>
    <a href="dashboard.php" class="<?= $currentPage==='dashboard' ? 'active' : '' ?>">
      <i class="fas fa-chart-pie"></i> Dashboard
    </a>
    <a href="orders.php" class="<?= $currentPage==='orders' ? 'active' : '' ?>">
      <i class="fas fa-clipboard-list"></i> Manage Orders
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
    <div class="avatar"><?= strtoupper(substr($_SESSION['name'] ?? 'S', 0, 1)) ?></div>
    <div class="user-info">
      <div class="name"><?= htmlspecialchars($_SESSION['name'] ?? 'Staff') ?></div>
      <div class="role">Staff Member</div>
    </div>
  </div>
</aside>
