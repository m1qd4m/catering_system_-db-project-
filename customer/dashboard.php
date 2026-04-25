<?php
// customer/dashboard.php — Customer Dashboard
require_once '../config/db.php';
requireRole('customer');

$pdo = getDB();
$uid = $_SESSION['user_id'];

// Customer stats
$myOrders    = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE customer_id=?"); $myOrders->execute([$uid]); $myOrders = $myOrders->fetchColumn();
$myPending   = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE customer_id=? AND booking_status='Pending'"); $myPending->execute([$uid]); $myPending = $myPending->fetchColumn();
$totalSpent  = $pdo->prepare("SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN orders o ON o.id=p.order_id WHERE o.customer_id=?"); $totalSpent->execute([$uid]); $totalSpent = $totalSpent->fetchColumn();
$upcoming    = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE customer_id=? AND event_date >= CURDATE() AND booking_status NOT IN ('Cancelled','Completed')"); $upcoming->execute([$uid]); $upcoming = $upcoming->fetchColumn();

// Recent orders
$stmt = $pdo->prepare("
    SELECT o.*, p.name AS package_name
    FROM orders o
    LEFT JOIN packages p ON p.id = o.package_id
    WHERE o.customer_id = ?
    ORDER BY o.created_at DESC LIMIT 5
");
$stmt->execute([$uid]);
$orders = $stmt->fetchAll();

$pageTitle = 'My Dashboard'; $activePage = 'dashboard';
require_once '../includes/header.php';
?>

<!-- Welcome banner -->
<div class="cp-card mb-4" style="background:linear-gradient(135deg,#C9A84C22,#C9A84C08);border-color:rgba(201,168,76,0.2)">
  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px">
    <div>
      <h4 style="font-family:'Playfair Display',serif;color:var(--gold);margin-bottom:4px">
        Welcome back, <?= e(explode(' ',$_SESSION['full_name'])[0]) ?>! 👋
      </h4>
      <p style="color:var(--muted);font-size:0.875rem;margin:0">Ready to plan your next event?</p>
    </div>
    <a href="booking.php" class="btn-gold" style="text-decoration:none;padding:12px 24px">
      <i class="bi bi-calendar-plus me-2"></i>Book an Event
    </a>
  </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card gold"><div class="stat-icon gold"><i class="bi bi-calendar-check"></i></div>
      <div><div class="stat-label">My Bookings</div><div class="stat-value"><?= $myOrders ?></div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card blue"><div class="stat-icon blue"><i class="bi bi-clock"></i></div>
      <div><div class="stat-label">Upcoming</div><div class="stat-value"><?= $upcoming ?></div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card red"><div class="stat-icon red"><i class="bi bi-hourglass-split"></i></div>
      <div><div class="stat-label">Pending</div><div class="stat-value"><?= $myPending ?></div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card green"><div class="stat-icon green"><i class="bi bi-currency-dollar"></i></div>
      <div><div class="stat-label">Total Spent</div><div class="stat-value" style="font-size:1.3rem"><?= formatCurrency($totalSpent) ?></div></div>
    </div>
  </div>
</div>

<!-- Recent Bookings -->
<div class="cp-card">
  <div class="cp-card-title">
    Recent Bookings
    <a href="my_bookings.php" class="btn-outline-gold" style="font-size:0.8rem;padding:6px 14px;text-decoration:none">View All</a>
  </div>
  <?php if ($orders): ?>
  <div class="table-wrap">
    <table class="cp-table">
      <thead><tr><th>#</th><th>Event</th><th>Date</th><th>Guests</th><th>Package</th><th>Total</th><th>Booking</th><th>Payment</th></tr></thead>
      <tbody>
        <?php foreach($orders as $o): ?>
        <tr>
          <td style="color:var(--gold)">#<?= $o['id'] ?></td>
          <td><strong><?= e($o['event_type']) ?></strong></td>
          <td><?= formatDate($o['event_date']) ?></td>
          <td><?= number_format($o['num_guests']) ?></td>
          <td><?= $o['package_name'] ? e($o['package_name']) : '<span style="color:var(--muted)">Custom</span>' ?></td>
          <td><?= formatCurrency($o['total_amount']) ?></td>
          <td><?= statusBadge($o['booking_status']) ?></td>
          <td><?= statusBadge($o['payment_status']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
  <div class="empty-state">
    <i class="bi bi-calendar-x"></i>
    <h5>No bookings yet</h5>
    <p>Start by browsing our menu and creating your first booking.</p>
    <a href="booking.php" class="btn-gold mt-3" style="text-decoration:none;padding:10px 24px">Book Now</a>
  </div>
  <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
