<?php
// admin/bookings.php — Manage All Bookings
require_once '../config/db.php';
requireRole('admin');

$pdo = getDB();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $id = (int)($_POST['order_id'] ?? 0);

    if ($_POST['action'] === 'update_status') {
        $bStatus = $_POST['booking_status'] ?? '';
        $pStatus = $_POST['payment_status'] ?? '';
        $stmt = $pdo->prepare("UPDATE orders SET booking_status=?, payment_status=? WHERE id=?");
        $stmt->execute([$bStatus, $pStatus, $id]);
        setFlash('success', 'Booking #'.$id.' updated.');
    } elseif ($_POST['action'] === 'delete') {
        $pdo->prepare("DELETE FROM orders WHERE id=?")->execute([$id]);
        setFlash('danger', 'Booking #'.$id.' deleted.');
    } elseif ($_POST['action'] === 'assign_staff') {
        $staffId = (int)$_POST['staff_id'];
        $pdo->prepare("UPDATE orders SET assigned_staff=? WHERE id=?")->execute([$staffId ?: null, $id]);
        setFlash('success', 'Staff assigned to booking #'.$id.'.');
    }
    redirect(SITE_URL.'/admin/bookings.php');
}

// Filters
$search     = trim($_GET['q']      ?? '');
$statusF    = $_GET['status']      ?? '';
$paymentF   = $_GET['payment']     ?? '';
$eventF     = $_GET['event']       ?? '';

$where = ['1=1']; $params = [];
if ($search) {
    $where[] = "(u.full_name LIKE ? OR o.venue LIKE ? OR o.id LIKE ?)";
    $params = array_merge($params, ["%$search%","%$search%","%$search%"]);
}
if ($statusF)  { $where[] = "o.booking_status = ?"; $params[] = $statusF; }
if ($paymentF) { $where[] = "o.payment_status = ?"; $params[] = $paymentF; }
if ($eventF)   { $where[] = "o.event_type = ?";     $params[] = $eventF; }

$whereStr = implode(' AND ', $where);
$stmt = $pdo->prepare("
    SELECT o.*, u.full_name AS customer_name, u.phone AS customer_phone,
           p.name AS package_name,
           s.full_name AS staff_name,
           COALESCE(SUM(pay.amount),0) AS paid_amount
    FROM orders o
    LEFT JOIN users u ON u.id = o.customer_id
    LEFT JOIN packages p ON p.id = o.package_id
    LEFT JOIN users s ON s.id = o.assigned_staff
    LEFT JOIN payments pay ON pay.order_id = o.id
    WHERE $whereStr
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Staff list for assignment
$staffList = $pdo->query("SELECT id, full_name FROM users WHERE role='staff' AND status='active'")->fetchAll();

$pageTitle  = 'Manage Bookings';
$activePage = 'bookings';
require_once '../includes/header.php';
?>

<!-- Filters Row -->
<div class="cp-card mb-4">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-md-4">
      <div class="search-bar">
        <i class="bi bi-search"></i>
        <input type="text" name="q" placeholder="Search by name, venue, ID..." value="<?= e($search) ?>">
      </div>
    </div>
    <div class="col-md-2">
      <select name="status" class="form-select form-select-sm">
        <option value="">All Status</option>
        <?php foreach(['Pending','Confirmed','In Progress','Completed','Cancelled'] as $s): ?>
        <option <?= $statusF===$s?'selected':'' ?> value="<?= $s ?>"><?= $s ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <select name="payment" class="form-select form-select-sm">
        <option value="">All Payments</option>
        <?php foreach(['Pending','Partial','Paid','Refunded'] as $s): ?>
        <option <?= $paymentF===$s?'selected':'' ?> value="<?= $s ?>"><?= $s ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <select name="event" class="form-select form-select-sm">
        <option value="">All Events</option>
        <?php foreach(['Wedding','Birthday','Corporate','Anniversary','Graduation','Other'] as $e): ?>
        <option <?= $eventF===$e?'selected':'' ?> value="<?= $e ?>"><?= $e ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn-gold" style="flex:1">Filter</button>
      <a href="bookings.php" class="btn-outline-gold" style="text-decoration:none;display:flex;align-items:center;padding:9px 14px">✕</a>
    </div>
  </form>
</div>

<!-- Bookings Table -->
<div class="cp-card">
  <div class="cp-card-title">
    All Bookings
    <span style="font-size:0.8rem;color:var(--muted)"><?= count($orders) ?> records</span>
  </div>
  <div class="table-wrap">
    <table class="cp-table" id="bookingsTable">
      <thead>
        <tr>
          <th>#ID</th><th>Customer</th><th>Event</th><th>Date</th><th>Guests</th>
          <th>Package</th><th>Total</th><th>Paid</th><th>Book.Status</th>
          <th>Pay.Status</th><th>Staff</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($orders): foreach ($orders as $o): ?>
        <tr>
          <td style="color:var(--gold);font-weight:600">#<?= $o['id'] ?></td>
          <td>
            <div style="font-weight:500"><?= e($o['customer_name']) ?></div>
            <div style="font-size:0.75rem;color:var(--muted)"><?= e($o['customer_phone'] ?? '') ?></div>
          </td>
          <td><?= e($o['event_type']) ?></td>
          <td><?= formatDate($o['event_date']) ?></td>
          <td><?= number_format($o['num_guests']) ?></td>
          <td><?= $o['package_name'] ? e($o['package_name']) : '<span style="color:var(--muted)">Custom</span>' ?></td>
          <td><?= formatCurrency($o['total_amount']) ?></td>
          <td><?= formatCurrency($o['paid_amount']) ?></td>
          <td><?= statusBadge($o['booking_status']) ?></td>
          <td><?= statusBadge($o['payment_status']) ?></td>
          <td style="font-size:0.8rem"><?= e($o['staff_name'] ?? '—') ?></td>
          <td>
            <div style="display:flex;gap:6px">
              <!-- Edit Modal trigger -->
              <button class="btn btn-sm btn-outline-secondary" style="border-radius:6px;font-size:0.75rem"
                data-bs-toggle="modal" data-bs-target="#editModal"
                data-id="<?= $o['id'] ?>"
                data-bstatus="<?= $o['booking_status'] ?>"
                data-pstatus="<?= $o['payment_status'] ?>"
                data-staffid="<?= $o['assigned_staff'] ?? '' ?>"
                onclick="fillEditModal(this)">
                <i class="bi bi-pencil"></i>
              </button>
              <!-- Delete -->
              <form method="POST" style="display:inline">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius:6px;font-size:0.75rem"
                  data-confirm="Delete booking #<?= $o['id'] ?>? This cannot be undone.">
                  <i class="bi bi-trash"></i>
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; else: ?>
        <tr><td colspan="12">
          <div class="empty-state">
            <i class="bi bi-calendar-x"></i>
            <h5>No bookings found</h5>
            <p>Try adjusting your filters.</p>
          </div>
        </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Edit Booking Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Update Booking <span id="editModalId"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <div class="modal-body">
          <input type="hidden" name="action" value="update_status">
          <input type="hidden" name="order_id" id="editOrderId">

          <div class="mb-3">
            <label class="form-label">Booking Status</label>
            <select name="booking_status" id="editBStatus" class="form-select">
              <?php foreach(['Pending','Confirmed','In Progress','Completed','Cancelled'] as $s): ?>
              <option value="<?= $s ?>"><?= $s ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Payment Status</label>
            <select name="payment_status" id="editPStatus" class="form-select">
              <?php foreach(['Pending','Partial','Paid','Refunded'] as $s): ?>
              <option value="<?= $s ?>"><?= $s ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-gold">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function fillEditModal(btn) {
  document.getElementById('editOrderId').value = btn.dataset.id;
  document.getElementById('editModalId').textContent = '#' + btn.dataset.id;
  document.getElementById('editBStatus').value = btn.dataset.bstatus;
  document.getElementById('editPStatus').value = btn.dataset.pstatus;
}
</script>

<?php require_once '../includes/footer.php'; ?>
