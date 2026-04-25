<?php
// customer/my_bookings.php — View Customer's Own Bookings
require_once '../config/db.php';
requireRole('customer');

$pdo = getDB();
$uid = $_SESSION['user_id'];

// Cancel booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $oid = (int)$_POST['order_id'];
    // Only allow cancel if Pending
    $check = $pdo->prepare("SELECT id FROM orders WHERE id=? AND customer_id=? AND booking_status='Pending'");
    $check->execute([$oid, $uid]);
    if ($check->fetch()) {
        $pdo->prepare("UPDATE orders SET booking_status='Cancelled' WHERE id=?")->execute([$oid]);
        setFlash('success', "Booking #$oid cancelled.");
    } else {
        setFlash('danger', "Cannot cancel this booking (not in Pending status).");
    }
    redirect(SITE_URL.'/customer/my_bookings.php');
}

$statusF = $_GET['status'] ?? '';
$where = ["o.customer_id = $uid"];
$params = [];
if ($statusF) { $where[] = "o.booking_status = ?"; $params[] = $statusF; }

$stmt = $pdo->prepare("
    SELECT o.*, p.name AS package_name,
           COALESCE(SUM(pay.amount),0) AS paid_amount
    FROM orders o
    LEFT JOIN packages p ON p.id = o.package_id
    LEFT JOIN payments pay ON pay.order_id = o.id
    WHERE " . implode(' AND ',$where) . "
    GROUP BY o.id ORDER BY o.created_at DESC
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

$pageTitle = 'My Bookings'; $activePage = 'mybookings';
require_once '../includes/header.php';
?>

<!-- Filter tabs -->
<div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap">
  <?php
  $statuses = [''=>'All', 'Pending'=>'Pending', 'Confirmed'=>'Confirmed', 'In Progress'=>'In Progress', 'Completed'=>'Completed', 'Cancelled'=>'Cancelled'];
  foreach($statuses as $val => $lbl):
  ?>
  <a href="my_bookings.php?status=<?= urlencode($val) ?>"
     style="padding:8px 16px;border-radius:8px;text-decoration:none;font-size:0.85rem;font-weight:500;transition:all 0.2s;
            <?= $statusF===$val ? 'background:var(--gold);color:#fff;' : 'background:rgba(255,255,255,0.06);color:var(--muted);border:1px solid var(--border);' ?>">
    <?= $lbl ?>
  </a>
  <?php endforeach; ?>
</div>

<?php if ($orders): ?>
<div class="row g-3">
  <?php foreach($orders as $o): ?>
  <div class="col-md-6 col-xl-4">
    <div class="cp-card" style="height:100%;display:flex;flex-direction:column">
      <!-- Header -->
      <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:14px">
        <div>
          <div style="font-size:0.7rem;color:var(--muted);text-transform:uppercase;letter-spacing:1px">Booking #<?= $o['id'] ?></div>
          <div style="font-weight:700;font-size:1.05rem;margin-top:2px"><?= e($o['event_type']) ?></div>
        </div>
        <?= statusBadge($o['booking_status']) ?>
      </div>

      <!-- Details -->
      <div style="flex:1;font-size:0.875rem">
        <div style="display:flex;gap:8px;color:var(--muted);margin-bottom:8px">
          <i class="bi bi-calendar3"></i>
          <span><?= formatDate($o['event_date']) ?> <?= $o['event_time'] ? 'at '.date('g:i A', strtotime($o['event_time'])) : '' ?></span>
        </div>
        <div style="display:flex;gap:8px;color:var(--muted);margin-bottom:8px">
          <i class="bi bi-geo-alt"></i>
          <span><?= e($o['venue']) ?></span>
        </div>
        <div style="display:flex;gap:8px;color:var(--muted);margin-bottom:8px">
          <i class="bi bi-people"></i>
          <span><?= number_format($o['num_guests']) ?> guests</span>
        </div>
        <?php if ($o['package_name']): ?>
        <div style="display:flex;gap:8px;color:var(--muted);margin-bottom:8px">
          <i class="bi bi-box-seam"></i>
          <span><?= e($o['package_name']) ?></span>
        </div>
        <?php endif; ?>
        <?php if ($o['special_notes']): ?>
        <div style="background:rgba(255,255,255,0.04);border-radius:8px;padding:10px;margin-top:10px;font-size:0.8rem;color:rgba(255,255,255,0.6)">
          <i class="bi bi-chat-text me-1"></i><?= e(substr($o['special_notes'],0,100)) ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- Footer -->
      <div style="border-top:1px solid var(--border);margin-top:14px;padding-top:14px">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
          <div>
            <div style="font-size:0.72rem;color:var(--muted)">Total / Paid</div>
            <div style="font-weight:700;color:var(--gold)"><?= formatCurrency($o['total_amount']) ?> / <?= formatCurrency($o['paid_amount']) ?></div>
          </div>
          <?= statusBadge($o['payment_status']) ?>
        </div>
        <?php if ($o['booking_status'] === 'Pending'): ?>
        <form method="POST" style="margin-top:8px">
          <input type="hidden" name="action" value="cancel">
          <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
          <button type="submit" class="btn btn-sm btn-outline-danger w-100" style="border-radius:8px"
            data-confirm="Cancel booking #<?= $o['id'] ?>?">
            <i class="bi bi-x-circle me-1"></i>Cancel Booking
          </button>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php else: ?>
<div class="empty-state">
  <i class="bi bi-calendar-x"></i>
  <h5>No bookings found</h5>
  <p>You haven't made any bookings yet.</p>
  <a href="booking.php" class="btn-gold mt-3" style="text-decoration:none;padding:10px 24px">Create Booking</a>
</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
