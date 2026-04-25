<?php
// includes/sidebar_customer.php
$currentPage = $currentPage ?? '';
?>
<aside class="sidebar">
  <div class="sidebar-logo">
    Élite<span>My Account</span>
  </div>
  <nav>
    <div class="nav-section">Bookings</div>
    <a href="dashboard.php" class="<?= $currentPage==='dashboard' ? 'active' : '' ?>">
      <i class="fas fa-home"></i> My Dashboard
    </a>
    <a href="booking.php" class="<?= $currentPage==='booking' ? 'active' : '' ?>">
      <i class="fas fa-calendar-plus"></i> New Booking
    </a>
    <a href="my_orders.php" class="<?= $currentPage==='my_orders' ? 'active' : '' ?>">
      <i class="fas fa-list-alt"></i> My Orders
    </a>
    <div class="nav-section">Browse</div>
    <a href="../index.php" target="_blank">
      <i class="fas fa-globe"></i> View Menu
    </a>
    <div class="nav-section">Account</div>
    <a href="../auth/logout.php">
      <i class="fas fa-sign-out-alt"></i> Logout
    </a>
  </nav>
  <div class="sidebar-user">
    <div class="avatar"><?= strtoupper(substr($_SESSION['name'] ?? 'C', 0, 1)) ?></div>
    <div class="user-info">
      <div class="name"><?= htmlspecialchars($_SESSION['name'] ?? 'Customer') ?></div>
      <div class="role">Customer</div>
    </div>
  </div>
</aside>
