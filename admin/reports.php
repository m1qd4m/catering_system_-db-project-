<?php
// admin/reports.php — Revenue & Booking Reports
require_once '../config/db.php';
requireRole('admin');

$pdo = getDB();

// Total revenue
$totalRevenue  = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments")->fetchColumn();
$totalOrders   = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$completedOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE booking_status='Completed'")->fetchColumn();
$avgOrderValue = $totalOrders > 0 ? ($totalRevenue / $totalOrders) : 0;

// Monthly bookings & revenue (last 12 months)
$monthly = $pdo->query("
    SELECT
        DATE_FORMAT(o.event_date,'%Y-%m') AS ym,
        DATE_FORMAT(o.event_date,'%b %Y') AS label,
        COUNT(o.id) AS bookings,
        COALESCE(SUM(pay.amount),0) AS revenue
    FROM orders o
    LEFT JOIN payments pay ON pay.order_id = o.id
    WHERE o.event_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY ym ORDER BY ym ASC
")->fetchAll();

// Top customers
$topCustomers = $pdo->query("
    SELECT u.full_name, u.email,
           COUNT(o.id) AS bookings,
           COALESCE(SUM(p.amount),0) AS spent
    FROM users u
    LEFT JOIN orders o ON o.customer_id = u.id
    LEFT JOIN payments p ON p.order_id = o.id
    WHERE u.role = 'customer'
    GROUP BY u.id
    ORDER BY spent DESC LIMIT 10
")->fetchAll();

// Top menu items
$topMenu = $pdo->query("
    SELECT mi.name, c.name AS category, SUM(od.quantity) AS qty, SUM(od.subtotal) AS revenue
    FROM order_details od
    JOIN menu_items mi ON mi.id = od.item_id
    LEFT JOIN categories c ON c.id = mi.category_id
    GROUP BY od.item_id
    ORDER BY qty DESC LIMIT 10
")->fetchAll();

// Revenue by event type
$revenueByEvent = $pdo->query("
    SELECT o.event_type, COUNT(o.id) AS cnt, COALESCE(SUM(pay.amount),0) AS revenue
    FROM orders o
    LEFT JOIN payments pay ON pay.order_id = o.id
    GROUP BY o.event_type ORDER BY revenue DESC
")->fetchAll();

$pageTitle = 'Reports & Analytics'; $activePage = 'reports';
require_once '../includes/header.php';
?>

<!-- Summary Stats -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card gold"><div class="stat-icon gold"><i class="bi bi-currency-dollar"></i></div>
      <div><div class="stat-label">Total Revenue</div><div class="stat-value" style="font-size:1.4rem"><?= formatCurrency($totalRevenue) ?></div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card blue"><div class="stat-icon blue"><i class="bi bi-calendar-check"></i></div>
      <div><div class="stat-label">Total Bookings</div><div class="stat-value"><?= number_format($totalOrders) ?></div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card green"><div class="stat-icon green"><i class="bi bi-check-circle"></i></div>
      <div><div class="stat-label">Completed</div><div class="stat-value"><?= number_format($completedOrders) ?></div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card red"><div class="stat-icon red"><i class="bi bi-graph-up"></i></div>
      <div><div class="stat-label">Avg. Order Value</div><div class="stat-value" style="font-size:1.3rem"><?= formatCurrency($avgOrderValue) ?></div></div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <!-- Monthly Bookings + Revenue -->
  <div class="col-lg-8">
    <div class="cp-card">
      <div class="cp-card-title">Monthly Overview (Last 12 Months)</div>
      <canvas id="monthlyChart" height="100"></canvas>
    </div>
  </div>
  <!-- Revenue by Event Type -->
  <div class="col-lg-4">
    <div class="cp-card">
      <div class="cp-card-title">Revenue by Event Type</div>
      <?php foreach($revenueByEvent as $ev): ?>
      <div style="margin-bottom:14px">
        <div style="display:flex;justify-content:space-between;font-size:0.85rem;margin-bottom:4px">
          <span><?= e($ev['event_type']) ?></span>
          <span style="color:var(--gold)"><?= formatCurrency($ev['revenue']) ?></span>
        </div>
        <div style="height:6px;background:rgba(255,255,255,0.08);border-radius:3px">
          <?php $pct = $totalRevenue > 0 ? ($ev['revenue'] / $totalRevenue * 100) : 0; ?>
          <div style="height:100%;background:var(--gold);border-radius:3px;width:<?= $pct ?>%"></div>
        </div>
        <div style="font-size:0.72rem;color:var(--muted);margin-top:2px"><?= $ev['cnt'] ?> bookings</div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="row g-3">
  <!-- Top Customers -->
  <div class="col-lg-6">
    <div class="cp-card">
      <div class="cp-card-title">Top Customers by Spending</div>
      <div class="table-wrap">
        <table class="cp-table">
          <thead><tr><th>#</th><th>Customer</th><th>Bookings</th><th>Total Spent</th></tr></thead>
          <tbody>
            <?php foreach($topCustomers as $i => $c): ?>
            <tr>
              <td style="color:var(--gold);font-weight:700"><?= $i+1 ?></td>
              <td><div style="font-weight:500"><?= e($c['full_name']) ?></div><div style="font-size:0.75rem;color:var(--muted)"><?= e($c['email']) ?></div></td>
              <td><?= $c['bookings'] ?></td>
              <td style="color:var(--success);font-weight:600"><?= formatCurrency($c['spent']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Top Menu Items -->
  <div class="col-lg-6">
    <div class="cp-card">
      <div class="cp-card-title">Most Ordered Menu Items</div>
      <div class="table-wrap">
        <table class="cp-table">
          <thead><tr><th>#</th><th>Item</th><th>Category</th><th>Qty Ordered</th><th>Revenue</th></tr></thead>
          <tbody>
            <?php foreach($topMenu as $i => $m): ?>
            <tr>
              <td style="color:var(--gold);font-weight:700"><?= $i+1 ?></td>
              <td style="font-weight:500"><?= e($m['name']) ?></td>
              <td style="font-size:0.8rem;color:var(--muted)"><?= e($m['category'] ?? '—') ?></td>
              <td><?= number_format($m['qty']) ?></td>
              <td style="color:var(--success)"><?= formatCurrency($m['revenue']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
Chart.defaults.color = 'rgba(255,255,255,0.5)';
Chart.defaults.borderColor = 'rgba(255,255,255,0.06)';
const ctx = document.getElementById('monthlyChart').getContext('2d');
new Chart(ctx, {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_column($monthly,'label')) ?>,
    datasets: [
      { label:'Bookings', data: <?= json_encode(array_column($monthly,'bookings')) ?>, backgroundColor:'rgba(79,195,247,0.25)', borderColor:'#4FC3F7', borderWidth:2, borderRadius:4, yAxisID:'y1' },
      { label:'Revenue (PKR)', data: <?= json_encode(array_column($monthly,'revenue')) ?>, type:'line', borderColor:'#C9A84C', backgroundColor:'rgba(201,168,76,0.1)', tension:0.4, fill:true, yAxisID:'y' }
    ]
  },
  options: {
    responsive: true,
    interaction: { mode:'index', intersect:false },
    plugins: { legend:{ labels:{ boxWidth:12 } } },
    scales: {
      y:  { beginAtZero:true, ticks:{ callback: v=>'PKR '+Number(v).toLocaleString() }, position:'left' },
      y1: { beginAtZero:true, position:'right', grid:{ drawOnChartArea:false }, ticks:{ callback:v=>v+' orders' } }
    }
  }
});
</script>

<?php require_once '../includes/footer.php'; ?>
