<?php
// admin/orders.php — Manage All Bookings
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php"); exit;
}
require_once '../config/db.php';

$pageTitle   = 'Manage Orders';
$currentPage = 'orders';

// ── Handle status updates ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oid  = (int)($_POST['order_id'] ?? 0);
    $pay  = sanitize($conn, $_POST['payment_status'] ?? '');
    $ord  = sanitize($conn, $_POST['order_status']   ?? '');
    if ($oid) {
        $stmt = $conn->prepare("UPDATE orders SET payment_status=?, order_status=? WHERE id=?");
        $stmt->bind_param('ssi', $pay, $ord, $oid);
        $stmt->execute(); $stmt->close();
        setFlash('success', "Order #$oid updated successfully.");
    }
    redirect('orders.php');
}

// ── Handle delete ─────────────────────────────────────────
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $conn->query("DELETE FROM orders WHERE id = $did");
    setFlash('success', "Order #$did deleted.");
    redirect('orders.php');
}

// ── Filters ───────────────────────────────────────────────
$where   = '1=1';
$params  = [];

$filter_pay = $_GET['payment'] ?? '';
$filter_ord = $_GET['status']  ?? '';
$search     = trim($_GET['q']  ?? '');

if ($filter_pay) { $where .= " AND o.payment_status = '$filter_pay'"; }
if ($filter_ord) { $where .= " AND o.order_status   = '$filter_ord'"; }
if ($search)     { $where .= " AND (u.name LIKE '%".sanitize($conn,$search)."%' OR o.event_type LIKE '%".sanitize($conn,$search)."%')"; }

$orders = $conn->query("
    SELECT o.*, u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
           p.name AS package_name
    FROM orders o
    JOIN users u ON o.customer_id = u.id
    LEFT JOIN packages p ON o.package_id = p.id
    WHERE $where
    ORDER BY o.created_at DESC
");

$flash = getFlash();
require_once '../includes/header.php';
require_once '../includes/sidebar_admin.php';
?>

<div class="dash-wrapper">
  <div class="dash-header">
    <span class="page-title">📋 All Bookings</span>
    <span style="font-size:0.85rem;color:var(--text-muted)"><?= $orders->num_rows ?> orders found</span>
  </div>

  <div class="dash-content">
    <?php if ($flash): ?>
      <div class="alert-flash <?= $flash['type'] ?>"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <!-- Filter Bar -->
    <form method="GET" class="filter-bar">
      <div class="search-bar">
        <i class="fas fa-search"></i>
        <input type="text" name="q" placeholder="Search orders..." value="<?= htmlspecialchars($search) ?>">
      </div>
      <select name="payment" class="form-select" style="width:180px;padding:0.5rem 1rem">
        <option value="">All Payments</option>
        <option value="Pending"   <?= $filter_pay==='Pending'   ? 'selected':'' ?>>Pending</option>
        <option value="Paid"      <?= $filter_pay==='Paid'      ? 'selected':'' ?>>Paid</option>
        <option value="Cancelled" <?= $filter_pay==='Cancelled' ? 'selected':'' ?>>Cancelled</option>
      </select>
      <select name="status" class="form-select" style="width:200px;padding:0.5rem 1rem">
        <option value="">All Statuses</option>
        <option value="New"         <?= $filter_ord==='New'         ? 'selected':'' ?>>New</option>
        <option value="Confirmed"   <?= $filter_ord==='Confirmed'   ? 'selected':'' ?>>Confirmed</option>
        <option value="In Progress" <?= $filter_ord==='In Progress' ? 'selected':'' ?>>In Progress</option>
        <option value="Completed"   <?= $filter_ord==='Completed'   ? 'selected':'' ?>>Completed</option>
        <option value="Cancelled"   <?= $filter_ord==='Cancelled'   ? 'selected':'' ?>>Cancelled</option>
      </select>
      <button type="submit" class="btn-gold" style="padding:0.5rem 1.2rem">Filter</button>
      <a href="orders.php" class="btn-ghost">Reset</a>
    </form>

    <div class="panel">
      <div style="overflow-x:auto">
        <table class="table-catering">
          <thead>
            <tr>
              <th>#</th><th>Customer</th><th>Event</th><th>Date</th><th>Guests</th>
              <th>Package</th><th>Amount</th><th>Payment</th><th>Status</th><th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($orders->num_rows === 0): ?>
              <tr><td colspan="10" style="text-align:center;color:var(--text-muted);padding:2.5rem">No orders found.</td></tr>
            <?php else: ?>
              <?php while ($o = $orders->fetch_assoc()): ?>
              <tr>
                <td><strong>#<?= $o['id'] ?></strong></td>
                <td>
                  <strong><?= htmlspecialchars($o['customer_name']) ?></strong><br>
                  <small style="color:var(--text-muted)"><?= htmlspecialchars($o['customer_email']) ?></small>
                </td>
                <td><?= htmlspecialchars($o['event_type']) ?></td>
                <td><?= date('d M Y', strtotime($o['event_date'])) ?></td>
                <td><?= $o['num_guests'] ?></td>
                <td><?= $o['package_name'] ? htmlspecialchars($o['package_name']) : '— Custom —' ?></td>
                <td><strong style="color:var(--primary)">Rs. <?= number_format($o['total_amount'],0) ?></strong></td>
                <td><span class="badge-status <?= strtolower($o['payment_status']) ?>"><?= $o['payment_status'] ?></span></td>
                <td><span class="badge-status <?= strtolower(str_replace(' ','-',$o['order_status'])) ?>"><?= $o['order_status'] ?></span></td>
                <td>
                  <button class="btn-gold" style="padding:0.3rem 0.8rem;font-size:0.8rem"
                          data-modal-open="modal-<?= $o['id'] ?>">
                    <i class="fas fa-edit"></i> Edit
                  </button>
                  <a href="?delete=<?= $o['id'] ?>" class="btn-danger-sm"
                     data-confirm="Delete order #<?= $o['id'] ?>? This cannot be undone.">
                    <i class="fas fa-trash"></i>
                  </a>
                </td>
              </tr>

              <!-- Edit Modal for this order -->
              <div class="modal-overlay" id="modal-<?= $o['id'] ?>">
                <div class="modal-box">
                  <div class="modal-header">
                    <h3>Update Order #<?= $o['id'] ?></h3>
                    <button class="modal-close" data-modal-close><i class="fas fa-times"></i></button>
                  </div>
                  <form method="POST">
                    <div class="modal-body">
                      <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                      <div class="form-group">
                        <label class="form-label">Payment Status</label>
                        <select name="payment_status" class="form-select">
                          <?php foreach (['Pending','Paid','Cancelled'] as $p): ?>
                            <option value="<?= $p ?>" <?= $o['payment_status']===$p ? 'selected':'' ?>><?= $p ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div class="form-group">
                        <label class="form-label">Order Status</label>
                        <select name="order_status" class="form-select">
                          <?php foreach (['New','Confirmed','In Progress','Completed','Cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= $o['order_status']===$s ? 'selected':'' ?>><?= $s ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div style="background:var(--bg-light);border-radius:var(--radius-md);padding:1rem;font-size:0.875rem">
                        <strong>Customer:</strong> <?= htmlspecialchars($o['customer_name']) ?><br>
                        <strong>Event:</strong> <?= htmlspecialchars($o['event_type']) ?> — <?= date('d M Y', strtotime($o['event_date'])) ?><br>
                        <strong>Guests:</strong> <?= $o['num_guests'] ?><br>
                        <strong>Total:</strong> Rs. <?= number_format($o['total_amount'],0) ?><br>
                        <?php if ($o['special_notes']): ?>
                        <strong>Notes:</strong> <?= htmlspecialchars($o['special_notes']) ?>
                        <?php endif; ?>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn-ghost" data-modal-close>Cancel</button>
                      <button type="submit" class="btn-gold"><i class="fas fa-save"></i> Save Changes</button>
                    </div>
                  </form>
                </div>
              </div>
              <?php endwhile; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>
