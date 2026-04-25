<?php
// staff/dashboard.php — Staff Dashboard
require_once '../config/db.php';
requireRole('staff');

$pdo = getDB();
$uid = $_SESSION['user_id'];

// Stats for assigned orders
$myAssigned   = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE assigned_staff=?"); $myAssigned->execute([$uid]); $myAssigned = $myAssigned->fetchColumn();
$pendingCount = $pdo->query("SELECT COUNT(*) FROM orders WHERE booking_status='Pending'")->fetchColumn();
$todayEvents  = $pdo->query("SELECT COUNT(*) FROM orders WHERE event_date = CURDATE() AND booking_status NOT IN ('Cancelled')")->fetchColumn();
$thisMonthRev = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE MONTH(paid_at)=MONTH(NOW()) AND YEAR(paid_at)=YEAR(NOW())")->fetchColumn();

// Assigned bookings
$assigned = $pdo->prepare("
    SELECT o.*, u.full_name AS customer_name, u.phone AS customer_phone, p.name AS package_name
    FROM orders o
    LEFT JOIN users u ON u.id = o.customer_id
    LEFT JOIN packages p ON p.id = o.package_id
    WHERE o.assigned_staff = ?
    ORDER BY o.event_date ASC LIMIT 10
");
$assigned->execute([$uid]);
$assignedOrders = $assigned->fetchAll();

// Upcoming events (all)
$upcoming = $pdo->query("
    SELECT o.*, u.full_name AS customer_name
    FROM orders o LEFT JOIN users u ON u.id=o.customer_id
    WHERE o.event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    AND o.booking_status NOT IN ('Cancelled')
    ORDER BY o.event_date ASC
")->fetchAll();

$pageTitle = 'Staff Dashboard'; $activePage = 'dashboard';
require_once '../includes/header.php';
?>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card gold"><div class="stat-icon gold"><i class="bi bi-person-check"></i></div>
      <div><div class="stat-label">My Assignments</div><div class="stat-value"><?= $myAssigned ?></div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card red"><div class="stat-icon red"><i class="bi bi-clock-history"></i></div>
      <div><div class="stat-label">Pending Bookings</div><div class="stat-value"><?= $pendingCount ?></div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card blue"><div class="stat-icon blue"><i class="bi bi-calendar-event"></i></div>
      <div><div class="stat-label">Events Today</div><div class="stat-value"><?= $todayEvents ?></div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card green"><div class="stat-icon green"><i class="bi bi-currency-dollar"></i></div>
      <div><div class="stat-label">This Month Revenue</div><div class="stat-value" style="font-size:1.2rem"><?= formatCurrency($thisMonthRev) ?></div></div>
    </div>
  </div>
</div>

<div class="row g-3">
  <!-- My Assigned Bookings -->
  <div class="col-lg-8">
    <div class="cp-card">
      <div class="cp-card-title">
        My Assigned Bookings
        <a href="bookings.php" class="btn-outline-gold" style="font-size:0.8rem;padding:6px 14px;text-decoration:none">All Bookings</a>
      </div>
      <?php if ($assignedOrders): ?>
      <div class="table-wrap">
        <table class="cp-table">
          <thead><tr><th>#</th><th>Customer</th><th>Event</th><th>Date</th><th>Guests</th><th>Status</th><th>Payment</th></tr></thead>
          <tbody>
            <?php foreach($assignedOrders as $o): ?>
            <tr>
              <td style="color:var(--gold)">#<?= $o['id'] ?></td>
              <td><div style="font-weight:500"><?= e($o['customer_name']) ?></div><div style="font-size:0.75rem;color:var(--muted)"><?= e($o['customer_phone']??'') ?></div></td>
              <td><?= e($o['event_type']) ?></td>
              <td><?= formatDate($o['event_date']) ?></td>
              <td><?= number_format($o['num_guests']) ?></td>
              <td><?= statusBadge($o['booking_status']) ?></td>
              <td><?= statusBadge($o['payment_status']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
      <div class="empty-state"><i class="bi bi-person-check"></i><h5>No assignments yet</h5><p>Bookings assigned to you will appear here.</p></div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Upcoming Events (7 days) -->
  <div class="col-lg-4">
    <div class="cp-card">
      <div class="cp-card-title">Upcoming (Next 7 Days)</div>
      <?php if ($upcoming): foreach($upcoming as $u): ?>
      <div style="padding:12px 0;border-bottom:1px solid var(--border)">
        <div style="display:flex;justify-content:space-between;align-items:flex-start">
          <div>
            <div style="font-weight:600;font-size:0.9rem"><?= e($u['event_type']) ?></div>
            <div style="font-size:0.78rem;color:var(--muted)"><?= e($u['customer_name']) ?></div>
          </div>
          <div style="text-align:right">
            <div style="font-size:0.78rem;color:var(--gold);font-weight:600"><?= formatDate($u['event_date']) ?></div>
            <div style="font-size:0.72rem;color:var(--muted)"><?= number_format($u['num_guests']) ?> guests</div>
          </div>
        </div>
      </div>
      <?php endforeach; else: ?>
      <p style="color:var(--muted);font-size:0.875rem">No events in the next 7 days.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>
