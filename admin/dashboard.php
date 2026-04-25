<?php
// admin/dashboard.php — Admin Dashboard
require_once '../config/db.php';
requireRole('admin');

$pdo = getDB();

// --- Stats ---
$totalOrders   = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalRevenue  = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments")->fetchColumn();
$totalClients  = $pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
$pendingOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE booking_status='Pending'")->fetchColumn();

// --- Recent Bookings ---
$recentOrders = $pdo->query("
    SELECT o.*, u.full_name AS customer_name, p.name AS package_name
    FROM orders o
    LEFT JOIN users u ON u.id = o.customer_id
    LEFT JOIN packages p ON p.id = o.package_id
    ORDER BY o.created_at DESC LIMIT 6
")->fetchAll();

// --- Monthly revenue (last 6 months) ---
$monthly = $pdo->query("
    SELECT DATE_FORMAT(paid_at,'%b %Y') AS month,
           SUM(amount) AS total
    FROM payments
    WHERE paid_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY YEAR(paid_at), MONTH(paid_at)
    ORDER BY paid_at ASC
")->fetchAll();

// --- Top menu items ---
$topItems = $pdo->query("
    SELECT mi.name, SUM(od.quantity) AS total_qty
    FROM order_details od
    JOIN menu_items mi ON mi.id = od.item_id
    GROUP BY od.item_id
    ORDER BY total_qty DESC LIMIT 5
")->fetchAll();

// --- Bookings by event type ---
$eventTypes = $pdo->query("
    SELECT event_type, COUNT(*) AS cnt
    FROM orders GROUP BY event_type ORDER BY cnt DESC
")->fetchAll();

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
require_once '../includes/header.php';
?>

<!-- Stats Row -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card gold">
      <div class="stat-icon gold"><i class="bi bi-calendar-check"></i></div>
      <div>
        <div class="stat-label">Total Bookings</div>
        <div class="stat-value"><?= number_format($totalOrders) ?></div>
        <div class="stat-sub"><?= $pendingOrders ?> pending</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card green">
      <div class="stat-icon green"><i class="bi bi-currency-dollar"></i></div>
      <div>
        <div class="stat-label">Total Revenue</div>
        <div class="stat-value"><?= formatCurrency($totalRevenue) ?></div>
        <div class="stat-sub">Payments received</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card blue">
      <div class="stat-icon blue"><i class="bi bi-people"></i></div>
      <div>
        <div class="stat-label">Total Clients</div>
        <div class="stat-value"><?= number_format($totalClients) ?></div>
        <div class="stat-sub">Registered customers</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card red">
      <div class="stat-icon red"><i class="bi bi-clock-history"></i></div>
      <div>
        <div class="stat-label">Pending</div>
        <div class="stat-value"><?= number_format($pendingOrders) ?></div>
        <div class="stat-sub">Awaiting confirmation</div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <!-- Revenue Chart -->
  <div class="col-lg-8">
    <div class="cp-card">
      <div class="cp-card-title">
        Monthly Revenue
        <span style="font-size:0.75rem;color:var(--muted);font-weight:400">Last 6 months</span>
      </div>
      <canvas id="revenueChart" height="90"></canvas>
    </div>
  </div>

  <!-- Event Type Distribution -->
  <div class="col-lg-4">
    <div class="cp-card">
      <div class="cp-card-title">Bookings by Event Type</div>
      <canvas id="eventChart" height="170"></canvas>
    </div>
  </div>
</div>

<div class="row g-3">
  <!-- Recent Bookings -->
  <div class="col-lg-8">
    <div class="cp-card">
      <div class="cp-card-title">
        Recent Bookings
        <a href="bookings.php" class="btn-outline-gold" style="font-size:0.8rem;padding:6px 14px;text-decoration:none">View All</a>
      </div>
      <div class="table-wrap">
        <table class="cp-table">
          <thead>
            <tr>
              <th>#</th><th>Customer</th><th>Event</th><th>Date</th><th>Guests</th><th>Status</th><th>Payment</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($recentOrders): foreach ($recentOrders as $o): ?>
            <tr>
              <td style="color:var(--muted)">#<?= $o['id'] ?></td>
              <td><strong><?= e($o['customer_name']) ?></strong></td>
              <td><?= e($o['event_type']) ?></td>
              <td><?= formatDate($o['event_date']) ?></td>
              <td><?= number_format($o['num_guests']) ?></td>
              <td><?= statusBadge($o['booking_status']) ?></td>
              <td><?= statusBadge($o['payment_status']) ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="7" class="text-center" style="color:var(--muted);padding:40px">No bookings yet</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Top Menu Items -->
  <div class="col-lg-4">
    <div class="cp-card">
      <div class="cp-card-title">Top Ordered Items</div>
      <?php if ($topItems): foreach ($topItems as $i => $item): ?>
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px">
        <div style="width:28px;height:28px;border-radius:8px;background:rgba(201,168,76,0.1);display:flex;align-items:center;justify-content:center;color:var(--gold);font-weight:700;font-size:0.8rem"><?= $i+1 ?></div>
        <div style="flex:1">
          <div style="font-size:0.875rem;font-weight:500"><?= e($item['name']) ?></div>
          <div style="font-size:0.75rem;color:var(--muted)"><?= $item['total_qty'] ?> orders</div>
        </div>
        <div style="width:60px;height:6px;background:rgba(255,255,255,0.08);border-radius:3px;overflow:hidden">
          <div style="height:100%;background:var(--gold);width:<?= min(100, $item['total_qty'] * 20) ?>%;border-radius:3px"></div>
        </div>
      </div>
      <?php endforeach; else: ?>
      <p style="color:var(--muted);font-size:0.875rem">No data yet</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
Chart.defaults.color = 'rgba(255,255,255,0.5)';
Chart.defaults.borderColor = 'rgba(255,255,255,0.06)';

// Revenue chart
const rCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(rCtx, {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_column($monthly,'month')) ?>,
    datasets: [{
      label: 'Revenue (PKR)',
      data: <?= json_encode(array_column($monthly,'total')) ?>,
      backgroundColor: 'rgba(201,168,76,0.25)',
      borderColor: '#C9A84C',
      borderWidth: 2,
      borderRadius: 6,
    }]
  },
  options: { responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true, ticks:{callback:v=>'PKR '+v.toLocaleString()}}} }
});

// Event type doughnut
const eCtx = document.getElementById('eventChart').getContext('2d');
new Chart(eCtx, {
  type: 'doughnut',
  data: {
    labels: <?= json_encode(array_column($eventTypes,'event_type')) ?>,
    datasets: [{
      data: <?= json_encode(array_column($eventTypes,'cnt')) ?>,
      backgroundColor: ['#C9A84C','#20c997','#4FC3F7','#ef5350','#ab47bc','#ffa726'],
      borderWidth: 0,
    }]
  },
  options: { responsive:true, cutout:'70%', plugins:{legend:{position:'bottom',labels:{boxWidth:12,padding:14}}} }
});
</script>

<?php require_once '../includes/footer.php'; ?>
