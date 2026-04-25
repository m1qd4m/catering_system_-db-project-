<?php
// staff/payments.php — Record & View Payments
require_once '../config/db.php';
requireRole('staff');

$pdo = getDB();

// Handle new payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_payment') {
    $orderId  = (int)$_POST['order_id'];
    $amount   = (float)$_POST['amount'];
    $method   = $_POST['payment_method'] ?? 'Cash';
    $ref      = trim($_POST['reference_no'] ?? '');
    $notes    = trim($_POST['notes'] ?? '');
    $recorder = $_SESSION['user_id'];

    if ($orderId && $amount > 0) {
        $pdo->prepare("INSERT INTO payments (order_id,amount,payment_method,reference_no,notes,recorded_by) VALUES (?,?,?,?,?,?)")
            ->execute([$orderId, $amount, $method, $ref ?: null, $notes ?: null, $recorder]);

        // Check if fully paid — update payment status
        $totalPaid = $pdo->prepare("SELECT SUM(amount) FROM payments WHERE order_id=?");
        $totalPaid->execute([$orderId]);
        $paid = (float)$totalPaid->fetchColumn();

        $orderTotal = $pdo->prepare("SELECT total_amount FROM orders WHERE id=?");
        $orderTotal->execute([$orderId]);
        $total = (float)$orderTotal->fetchColumn();

        $newStatus = 'Pending';
        if ($paid >= $total) $newStatus = 'Paid';
        elseif ($paid > 0)   $newStatus = 'Partial';

        $pdo->prepare("UPDATE orders SET payment_status=? WHERE id=?")->execute([$newStatus, $orderId]);
        setFlash('success', "Payment of " . formatCurrency($amount) . " recorded for booking #$orderId.");
    } else {
        setFlash('danger', 'Invalid payment data.');
    }
    redirect(SITE_URL.'/staff/payments.php');
}

// Load payments with order info
$payments = $pdo->query("
    SELECT pay.*, o.event_type, o.total_amount, o.payment_status,
           u.full_name AS customer_name,
           r.full_name AS recorded_by_name
    FROM payments pay
    JOIN orders o ON o.id = pay.order_id
    JOIN users u  ON u.id = o.customer_id
    LEFT JOIN users r ON r.id = pay.recorded_by
    ORDER BY pay.paid_at DESC LIMIT 50
")->fetchAll();

// Unpaid / partially paid orders (for the form)
$unpaidOrders = $pdo->query("
    SELECT o.id, o.event_type, o.event_date, o.total_amount, o.payment_status,
           u.full_name AS customer_name,
           COALESCE(SUM(pay.amount),0) AS paid_amount
    FROM orders o
    JOIN users u ON u.id = o.customer_id
    LEFT JOIN payments pay ON pay.order_id = o.id
    WHERE o.payment_status IN ('Pending','Partial')
    AND o.booking_status NOT IN ('Cancelled')
    GROUP BY o.id ORDER BY o.event_date ASC
")->fetchAll();

$pageTitle = 'Payments'; $activePage = 'payments';
require_once '../includes/header.php';
?>

<div class="row g-4">
  <!-- Payment Form -->
  <div class="col-lg-4">
    <div class="cp-card">
      <div class="cp-card-title">Record Payment</div>
      <form method="POST">
        <input type="hidden" name="action" value="add_payment">
        <div class="mb-3">
          <label class="form-label">Select Booking *</label>
          <select name="order_id" class="form-select" required id="orderSelect" onchange="fillOrderDetails()">
            <option value="">Choose a booking...</option>
            <?php foreach($unpaidOrders as $o): ?>
            <option value="<?= $o['id'] ?>"
              data-total="<?= $o['total_amount'] ?>"
              data-paid="<?= $o['paid_amount'] ?>"
              data-customer="<?= e($o['customer_name']) ?>">
              #<?= $o['id'] ?> — <?= e($o['customer_name']) ?> (<?= $o['event_type'] ?>, <?= formatDate($o['event_date']) ?>)
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Order info preview -->
        <div id="orderInfo" style="display:none;background:rgba(201,168,76,0.08);border-radius:8px;padding:12px;margin-bottom:16px;font-size:0.85rem">
          <div style="display:flex;justify-content:space-between;margin-bottom:4px">
            <span style="color:var(--muted)">Total</span>
            <span id="infoTotal" style="font-weight:600"></span>
          </div>
          <div style="display:flex;justify-content:space-between;margin-bottom:4px">
            <span style="color:var(--muted)">Paid</span>
            <span id="infoPaid" style="color:var(--success);font-weight:600"></span>
          </div>
          <div style="display:flex;justify-content:space-between">
            <span style="color:var(--muted)">Remaining</span>
            <span id="infoRemaining" style="color:var(--danger);font-weight:700"></span>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label">Amount (PKR) *</label>
          <input type="number" name="amount" class="form-control" step="0.01" min="1" required id="amountInput">
        </div>
        <div class="mb-3">
          <label class="form-label">Payment Method *</label>
          <select name="payment_method" class="form-select" required>
            <option>Cash</option>
            <option>Bank Transfer</option>
            <option>Card</option>
            <option>Online</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Reference No.</label>
          <input type="text" name="reference_no" class="form-control" placeholder="Transaction / cheque no.">
        </div>
        <div class="mb-3">
          <label class="form-label">Notes</label>
          <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
        </div>
        <button type="submit" class="btn-gold w-100">
          <i class="bi bi-check-circle me-2"></i>Record Payment
        </button>
      </form>
    </div>
  </div>

  <!-- Payment History -->
  <div class="col-lg-8">
    <div class="cp-card">
      <div class="cp-card-title">Recent Payment Records</div>
      <div class="table-wrap">
        <table class="cp-table">
          <thead>
            <tr><th>Date</th><th>Booking</th><th>Customer</th><th>Amount</th><th>Method</th><th>Ref</th><th>Recorded By</th></tr>
          </thead>
          <tbody>
            <?php if ($payments): foreach($payments as $p): ?>
            <tr>
              <td style="font-size:0.8rem"><?= date('d M Y, g:i A', strtotime($p['paid_at'])) ?></td>
              <td style="color:var(--gold)">#<?= $p['order_id'] ?> <span style="font-size:0.75rem;color:var(--muted)">(<?= e($p['event_type']) ?>)</span></td>
              <td><?= e($p['customer_name']) ?></td>
              <td style="color:var(--success);font-weight:600"><?= formatCurrency($p['amount']) ?></td>
              <td><span class="badge bg-secondary"><?= e($p['payment_method']) ?></span></td>
              <td style="font-size:0.8rem;color:var(--muted)"><?= e($p['reference_no'] ?? '—') ?></td>
              <td style="font-size:0.8rem"><?= e($p['recorded_by_name'] ?? '—') ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="7"><div class="empty-state"><i class="bi bi-credit-card"></i><h5>No payments recorded</h5></div></td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
function fillOrderDetails() {
  const sel = document.getElementById('orderSelect');
  const opt = sel.options[sel.selectedIndex];
  const info = document.getElementById('orderInfo');

  if (!opt.value) { info.style.display='none'; return; }

  const total     = parseFloat(opt.dataset.total);
  const paid      = parseFloat(opt.dataset.paid);
  const remaining = total - paid;

  document.getElementById('infoTotal').textContent     = 'PKR ' + total.toLocaleString();
  document.getElementById('infoPaid').textContent      = 'PKR ' + paid.toLocaleString();
  document.getElementById('infoRemaining').textContent = 'PKR ' + remaining.toLocaleString();
  document.getElementById('amountInput').value         = remaining > 0 ? remaining : '';
  info.style.display = 'block';
}
</script>

<?php require_once '../includes/footer.php'; ?>
