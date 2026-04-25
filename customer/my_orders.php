<?php
// customer/my_orders.php — Customer Order History
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../auth/login.php"); exit;
}
require_once '../config/db.php';

$pageTitle   = 'My Orders';
$currentPage = 'my_orders';
$uid         = $_SESSION['user_id'];

// Cancel own order
if (isset($_GET['cancel'])) {
    $oid = (int)$_GET['cancel'];
    $conn->query("UPDATE orders SET order_status='Cancelled', payment_status='Cancelled'
                  WHERE id=$oid AND customer_id=$uid AND order_status='New'");
    setFlash('info', "Order #$oid cancelled.");
    redirect('my_orders.php');
}

$orders = $conn->query("
    SELECT o.*, p.name AS package_name
    FROM orders o LEFT JOIN packages p ON o.package_id=p.id
    WHERE o.customer_id=$uid ORDER BY o.created_at DESC
");

$flash = getFlash();
require_once '../includes/header.php';
require_once '../includes/sidebar_customer.php';
?>
<div class="dash-wrapper">
  <div class="dash-header">
    <span class="page-title">📋 My Orders</span>
    <a href="booking.php" class="btn-gold" style="padding:0.5rem 1.2rem;font-size:0.85rem">
      <i class="fas fa-plus"></i> New Booking
    </a>
  </div>
  <div class="dash-content">
    <?php if ($flash): ?>
      <div class="alert-flash <?= $flash['type'] ?>"><i class="fas fa-info-circle"></i> <?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <?php if ($orders->num_rows === 0): ?>
      <div style="text-align:center;padding:5rem;background:#fff;border-radius:var(--radius-lg);border:1px solid var(--border)">
        <div style="font-size:4rem;margin-bottom:1rem">📭</div>
        <h3 style="font-family:var(--font-display);margin-bottom:0.5rem">No Bookings Yet</h3>
        <p style="color:var(--text-muted);margin-bottom:1.5rem">You haven't made any bookings. Let's change that!</p>
        <a href="booking.php" class="btn-gold"><i class="fas fa-calendar-plus"></i> Book an Event</a>
      </div>
    <?php else: ?>
      <div style="display:flex;flex-direction:column;gap:1rem">
        <?php while ($o = $orders->fetch_assoc()): ?>
        <div class="panel">
          <div class="panel-body">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap">
              <div>
                <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:0.5rem">
                  <strong style="font-size:1rem">Booking #<?= $o['id'] ?></strong>
                  <span class="badge-status <?= strtolower($o['payment_status']) ?>"><?= $o['payment_status'] ?></span>
                  <span class="badge-status <?= strtolower(str_replace(' ','-',$o['order_status'])) ?>"><?= $o['order_status'] ?></span>
                </div>
                <div style="display:grid;grid-template-columns:repeat(3,auto);gap:0.5rem 2rem;font-size:0.875rem;color:var(--text-muted)">
                  <span>🎉 <?= htmlspecialchars($o['event_type']) ?></span>
                  <span>📅 <?= date('d M Y', strtotime($o['event_date'])) ?></span>
                  <span>👥 <?= $o['num_guests'] ?> guests</span>
                  <?php if ($o['event_location']): ?>
                  <span>📍 <?= htmlspecialchars($o['event_location']) ?></span>
                  <?php endif; ?>
                  <?php if ($o['package_name']): ?>
                  <span>📦 <?= htmlspecialchars($o['package_name']) ?></span>
                  <?php endif; ?>
                </div>
                <?php if ($o['special_notes']): ?>
                <div style="margin-top:0.5rem;font-size:0.8rem;color:var(--text-muted);font-style:italic">
                  Note: <?= htmlspecialchars($o['special_notes']) ?>
                </div>
                <?php endif; ?>
              </div>
              <div style="text-align:right">
                <div style="font-family:var(--font-display);font-size:1.5rem;color:var(--primary);font-weight:700">
                  Rs. <?= number_format($o['total_amount'],0) ?>
                </div>
                <div style="font-size:0.75rem;color:var(--text-muted)">
                  Booked: <?= date('d M Y', strtotime($o['created_at'])) ?>
                </div>
                <?php if ($o['order_status'] === 'New'): ?>
                <a href="?cancel=<?= $o['id'] ?>"
                   data-confirm="Cancel this booking? This cannot be undone."
                   class="btn-danger-sm" style="margin-top:0.5rem;display:inline-block">
                  <i class="fas fa-times"></i> Cancel
                </a>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
        <?php endwhile; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php require_once '../includes/footer.php'; ?>
