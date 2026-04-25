<?php
// staff/bookings.php — Staff: View & Update Bookings
require_once '../config/db.php';
requireRole('staff');

$pdo = getDB();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $oid    = (int)($_POST['order_id'] ?? 0);

    if ($action === 'update_status') {
        $bStatus = $_POST['booking_status'] ?? '';
        $pStatus = $_POST['payment_status'] ?? '';
        $pdo->prepare("UPDATE orders SET booking_status=?, payment_status=? WHERE id=?")
            ->execute([$bStatus, $pStatus, $oid]);
        setFlash('success', "Booking #$oid updated.");
    }
    redirect(SITE_URL.'/staff/bookings.php');
}

// Filters
$search  = trim($_GET['q']      ?? '');
$statusF = $_GET['status']      ?? '';
$myOnly  = isset($_GET['mine']);

$where  = ['1=1']; $params = [];
if ($search) { $where[] = "(u.full_name LIKE ? OR o.venue LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%"]); }
if ($statusF){ $where[] = "o.booking_status = ?"; $params[] = $statusF; }
if ($myOnly) { $where[] = "o.assigned_staff = ?"; $params[] = $_SESSION['user_id']; }

$stmt = $pdo->prepare("
    SELECT o.*, u.full_name AS customer_name, u.phone, p.name AS package_name,
           COALESCE(SUM(pay.amount),0) AS paid_amount
    FROM orders o
    LEFT JOIN users u    ON u.id = o.customer_id
    LEFT JOIN packages p ON p.id = o.package_id
    LEFT JOIN payments pay ON pay.order_id = o.id
    WHERE " . implode(' AND ',$where) . "
    GROUP BY o.id ORDER BY o.event_date ASC
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

$pageTitle = 'Manage Bookings'; $activePage = 'bookings';
require_once '../includes/header.php';
?>

<!-- Filters -->
<div class="cp-card mb-4">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-md-4">
      <div class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" name="q" placeholder="Search customer or venue..." value="<?= e($search) ?>">
      </div>
    </div>
    <div class="col-md-3">
      <select name="status" class="form-select form-select-sm">
        <option value="">All Status</option>
        <?php foreach(['Pending','Confirmed','In Progress','Completed','Cancelled'] as $s): ?>
        <option <?= $statusF===$s?'selected':'' ?> value="<?= $s ?>"><?= $s ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex align-items-center gap-2">
      <div class="form-check" style="margin:0">
        <input type="checkbox" name="mine" id="mineCheck" class="form-check-input" <?= $myOnly?'checked':'' ?>>
        <label for="mineCheck" class="form-check-label" style="color:rgba(255,255,255,0.7);font-size:0.85rem">My bookings only</label>
      </div>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button class="btn-gold" type="submit" style="flex:1">Filter</button>
      <a href="bookings.php" class="btn-outline-gold" style="text-decoration:none;display:flex;align-items:center;padding:9px 14px">✕</a>
    </div>
  </form>
</div>

<div class="cp-card">
  <div class="cp-card-title">Bookings <span style="font-size:0.8rem;color:var(--muted)"><?= count($orders) ?> records</span></div>
  <div class="table-wrap">
    <table class="cp-table">
      <thead>
        <tr><th>#</th><th>Customer</th><th>Event Type</th><th>Event Date</th><th>Guests</th><th>Venue</th><th>Total</th><th>Paid</th><th>Status</th><th>Payment</th><th>Action</th></tr>
      </thead>
      <tbody>
        <?php if ($orders): foreach($orders as $o): ?>
        <tr>
          <td style="color:var(--gold);font-weight:600">#<?= $o['id'] ?></td>
          <td>
            <div style="font-weight:500"><?= e($o['customer_name']) ?></div>
            <div style="font-size:0.75rem;color:var(--muted)"><?= e($o['phone']??'') ?></div>
          </td>
          <td><?= e($o['event_type']) ?></td>
          <td><?= formatDate($o['event_date']) ?></td>
          <td><?= number_format($o['num_guests']) ?></td>
          <td style="font-size:0.82rem;max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= e($o['venue']) ?></td>
          <td><?= formatCurrency($o['total_amount']) ?></td>
          <td style="color:var(--success)"><?= formatCurrency($o['paid_amount']) ?></td>
          <td><?= statusBadge($o['booking_status']) ?></td>
          <td><?= statusBadge($o['payment_status']) ?></td>
          <td>
            <button class="btn btn-sm btn-outline-secondary" style="border-radius:6px;font-size:0.75rem"
              data-bs-toggle="modal" data-bs-target="#updateModal"
              data-id="<?= $o['id'] ?>"
              data-bstatus="<?= $o['booking_status'] ?>"
              data-pstatus="<?= $o['payment_status'] ?>"
              onclick="fillUpdate(this)">
              <i class="bi bi-pencil-square me-1"></i>Update
            </button>
          </td>
        </tr>
        <?php endforeach; else: ?>
        <tr><td colspan="11"><div class="empty-state"><i class="bi bi-calendar-x"></i><h5>No bookings found</h5></div></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Update Modal -->
<div class="modal fade" id="updateModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Update Booking <span id="updateId"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="order_id" id="updateOrderId">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Booking Status</label>
            <select name="booking_status" id="updateBStatus" class="form-select">
              <?php foreach(['Pending','Confirmed','In Progress','Completed','Cancelled'] as $s): ?>
              <option value="<?= $s ?>"><?= $s ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Payment Status</label>
            <select name="payment_status" id="updatePStatus" class="form-select">
              <?php foreach(['Pending','Partial','Paid','Refunded'] as $s): ?>
              <option value="<?= $s ?>"><?= $s ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-gold">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function fillUpdate(btn) {
  document.getElementById('updateOrderId').value = btn.dataset.id;
  document.getElementById('updateId').textContent = '#' + btn.dataset.id;
  document.getElementById('updateBStatus').value = btn.dataset.bstatus;
  document.getElementById('updatePStatus').value = btn.dataset.pstatus;
}
</script>

<?php require_once '../includes/footer.php'; ?>
