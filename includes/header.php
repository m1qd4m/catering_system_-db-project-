<?php
// includes/header.php — Shared top navigation
// Variables expected: $pageTitle (string), $activePage (string)
$user  = currentUser();
$role  = $user['role']  ?? 'customer';
$notif = countNotifications();

$roleColor = ['admin'=>'#C9A84C','staff'=>'#20c997','customer'=>'#4C8BC9'][$role] ?? '#888';
$roleLabel = ucfirst($role);

// Build nav links per role
$navLinks = [];
if ($role === 'admin') {
    $navLinks = [
        'dashboard' => ['icon'=>'speedometer2','label'=>'Dashboard','href'=>SITE_URL.'/admin/dashboard.php'],
        'bookings'  => ['icon'=>'calendar3','label'=>'Bookings','href'=>SITE_URL.'/admin/bookings.php'],
        'menu'      => ['icon'=>'grid','label'=>'Menu','href'=>SITE_URL.'/admin/menu.php'],
        'packages'  => ['icon'=>'box-seam','label'=>'Packages','href'=>SITE_URL.'/admin/packages.php'],
        'users'     => ['icon'=>'people','label'=>'Users','href'=>SITE_URL.'/admin/users.php'],
        'reports'   => ['icon'=>'bar-chart-line','label'=>'Reports','href'=>SITE_URL.'/admin/reports.php'],
    ];
} elseif ($role === 'staff') {
    $navLinks = [
        'dashboard' => ['icon'=>'speedometer2','label'=>'Dashboard','href'=>SITE_URL.'/staff/dashboard.php'],
        'bookings'  => ['icon'=>'calendar3','label'=>'Bookings','href'=>SITE_URL.'/staff/bookings.php'],
        'payments'  => ['icon'=>'credit-card','label'=>'Payments','href'=>SITE_URL.'/staff/payments.php'],
    ];
} else {
    $navLinks = [
        'dashboard' => ['icon'=>'speedometer2','label'=>'Dashboard','href'=>SITE_URL.'/customer/dashboard.php'],
        'menu'      => ['icon'=>'grid','label'=>'Menu','href'=>SITE_URL.'/customer/menu.php'],
        'booking'   => ['icon'=>'calendar-plus','label'=>'Book Now','href'=>SITE_URL.'/customer/booking.php'],
        'mybookings'=> ['icon'=>'list-ul','label'=>'My Bookings','href'=>SITE_URL.'/customer/my_bookings.php'],
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? 'CaterPro') ?> — CaterPro</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="<?= SITE_URL ?>/assets/css/app.css" rel="stylesheet">
</head>
<body>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <span class="brand-icon">🍽️</span>
    <span class="brand-name">CaterPro</span>
  </div>

  <div class="role-badge">
    <span style="background:<?= $roleColor ?>20; color:<?= $roleColor ?>; border:1px solid <?= $roleColor ?>40; padding:4px 12px; border-radius:20px; font-size:0.72rem; font-weight:600; text-transform:uppercase; letter-spacing:1px;">
      <?= $roleLabel ?>
    </span>
  </div>

  <nav class="sidebar-nav">
    <?php foreach ($navLinks as $key => $link): ?>
    <a href="<?= $link['href'] ?>" class="nav-item <?= ($activePage ?? '') === $key ? 'active' : '' ?>">
      <i class="bi bi-<?= $link['icon'] ?>"></i>
      <span><?= $link['label'] ?></span>
    </a>
    <?php endforeach; ?>
  </nav>

  <div class="sidebar-footer">
    <a href="<?= SITE_URL ?>/auth/logout.php" class="nav-item text-danger">
      <i class="bi bi-box-arrow-left"></i>
      <span>Logout</span>
    </a>
  </div>
</div>

<!-- Main content area -->
<div class="main-content">
  <!-- Top bar -->
  <div class="topbar">
    <div class="topbar-left">
      <button class="sidebar-toggle" onclick="toggleSidebar()" aria-label="Toggle menu">
        <i class="bi bi-list"></i>
      </button>
      <div class="page-title"><?= e($pageTitle ?? '') ?></div>
    </div>
    <div class="topbar-right">
      <!-- Notifications -->
      <div class="dropdown">
        <button class="icon-btn position-relative" data-bs-toggle="dropdown">
          <i class="bi bi-bell"></i>
          <?php if ($notif > 0): ?>
          <span class="notif-badge"><?= $notif ?></span>
          <?php endif; ?>
        </button>
        <div class="dropdown-menu dropdown-menu-end notif-dropdown shadow">
          <div class="dropdown-header">Notifications</div>
          <?php
          $pdo = getDB();
          $ns  = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 5");
          $ns->execute([$user['id']]);
          $notifs = $ns->fetchAll();
          if ($notifs): foreach ($notifs as $n): ?>
            <div class="notif-item <?= $n['is_read']?'':'unread' ?>">
              <div class="notif-msg"><?= e($n['message']) ?></div>
              <div class="notif-time"><?= formatDate($n['created_at']) ?></div>
            </div>
          <?php endforeach; else: ?>
            <div class="notif-empty">No new notifications</div>
          <?php endif; ?>
        </div>
      </div>

      <!-- User avatar/menu -->
      <div class="dropdown">
        <button class="user-btn" data-bs-toggle="dropdown">
          <div class="user-avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
          <div class="user-info d-none d-md-block">
            <div class="user-name"><?= e(explode(' ',$user['name'])[0]) ?></div>
            <div class="user-role"><?= $roleLabel ?></div>
          </div>
          <i class="bi bi-chevron-down ms-1" style="font-size:.7rem;color:#888"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow">
          <li><a class="dropdown-item" href="<?= SITE_URL ?>/auth/logout.php"><i class="bi bi-box-arrow-left me-2"></i>Logout</a></li>
        </ul>
      </div>
    </div>
  </div>

  <!-- Page content starts -->
  <div class="page-body">
  <?php
  // Show flash message if any
  $flash = getFlash();
  if ($flash):
    $cls = $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'danger' ? 'danger' : 'warning');
  ?>
  <div class="alert alert-<?= $cls ?> alert-dismissible fade show" role="alert">
    <?= e($flash['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php endif; ?>
