<?php
// staff/orders.php — Staff: Manage Orders
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../auth/login.php"); exit;
}
require_once '../config/db.php';

$pageTitle   = 'Manage Orders';
$currentPage = 'orders';

// Update status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oid = (int)$_POST['order_id'];
    $pay = sanitize($conn, $_POST['payment_status']);
    $ord = sanitize($conn, $_POST['order_status']);
    $stmt = $conn->prepare("UPDATE orders SET payment_status=?, order_status=? WHERE id=?");
    $stmt->bind_param('ssi', $pay, $ord, $oid);
    $stmt->execute(); $stmt->close();
    setFlash('success', "Order #$oid updated.");
    redirect('orders.php');
}

$orders = $conn->query("
    SELECT o.*, u.name AS customer_name, u.phone AS customer_phone, p.name AS package_name
    FROM orders o
    JOIN users u ON o.customer_id = u.id
    LEFT JOIN packages p ON o.package_id = p.id
    ORDER BY o.created_at DESC
");

$flash = getFlash();
require_once '../includes/header.php';
require_once '../includes/sidebar_staff.php';
?>
<div class="dash-wrapper">
  <div class="dash-header">
    <span class="page-title">📋 Orders</span>
    <span style="font-size:0.85rem;color:var(--text-muted)"><?= $orders->num_rows ?> total</span>
  </div>
  <div class="dash-content">
    <?php if ($flash): ?>
      <div class="alert-flash <?= $flash['type'] ?>"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>
    <div class="panel">
      <div style="overflow-x:auto">
        <table class="table-catering">
          <thead>
            <tr><th>#</th><th>Customer</th><th>Event</th><th>Date</th><th>Guests</th><th>Amount</th><th>Payment</th><th>Status</th><th>Update</th></tr>
          </thead>
          <tbody>
            <?php if ($orders->num_rows === 0): ?>
              <tr><td colspan="9" style="text-align:center;color:var(--text-muted);padding:2rem">No orders yet.</td></tr>
            <?php else: ?>
              <?php while ($o = $orders->fetch_assoc()): ?>
              <tr>
                <td><strong>#<?= $o['id'] ?></strong></td>
                <td><?= htmlspecialchars($o['customer_name']) ?><br><small><?= htmlspecialchars($o['customer_phone'] ?: '') ?></small></td>
                <td><?= htmlspecialchars($o['event_type']) ?></td>
                <td><?= date('d M Y', strtotime($o['event_date'])) ?></td>
                <td><?= $o['num_guests'] ?></td>
                <td>Rs. <?= number_format($o['total_amount'],0) ?></td>
                <td><span class="badge-status <?= strtolower($o['payment_status']) ?>"><?= $o['payment_status'] ?></span></td>
                <td><span class="badge-status <?= strtolower(str_replace(' ','-',$o['order_status'])) ?>"><?= $o['order_status'] ?></span></td>
                <td>
                  <button class="btn-gold" style="padding:0.3rem 0.8rem;font-size:0.8rem"
                          data-modal-open="modal-staff-<?= $o['id'] ?>">
                    <i class="fas fa-edit"></i>
                  </button>
                </td>
              </tr>
              <div class="modal-overlay" id="modal-staff-<?= $o['id'] ?>">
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
                            <option value="<?= $p ?>" <?= $o['payment_status']===$p?'selected':'' ?>><?= $p ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div class="form-group">
                        <label class="form-label">Order Status</label>
                        <select name="order_status" class="form-select">
                          <?php foreach (['New','Confirmed','In Progress','Completed','Cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= $o['order_status']===$s?'selected':'' ?>><?= $s ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn-ghost" data-modal-close>Cancel</button>
                      <button type="submit" class="btn-gold"><i class="fas fa-save"></i> Update</button>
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
