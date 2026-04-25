<?php
// customer/menu.php — Browse Menu (read-only)
require_once '../config/db.php';
requireRole('customer');

$pdo     = getDB();
$search  = trim($_GET['q']   ?? '');
$catF    = (int)($_GET['cat'] ?? 0);

$where   = ['mi.is_available = 1']; $params = [];
if ($search) { $where[] = "mi.name LIKE ?"; $params[] = "%$search%"; }
if ($catF)   { $where[] = "mi.category_id = ?"; $params[] = $catF; }

$stmt = $pdo->prepare("
    SELECT mi.*, c.name AS category_name
    FROM menu_items mi LEFT JOIN categories c ON c.id = mi.category_id
    WHERE " . implode(' AND ',$where) . " ORDER BY c.name, mi.name
");
$stmt->execute($params);
$items = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$packages   = $pdo->query("SELECT * FROM packages WHERE is_active=1 ORDER BY price ASC")->fetchAll();

// Group by category
$grouped = [];
foreach ($items as $item) { $grouped[$item['category_name']][] = $item; }

$pageTitle = 'Our Menu'; $activePage = 'menu';
require_once '../includes/header.php';
?>

<!-- Menu Hero -->
<div class="cp-card mb-4" style="background:linear-gradient(135deg,#C9A84C1A,#C9A84C08);border-color:rgba(201,168,76,0.2);text-align:center;padding:36px">
  <h3 style="font-family:'Playfair Display',serif;color:var(--gold);margin-bottom:8px">Explore Our Menu</h3>
  <p style="color:var(--muted);font-size:0.9rem;max-width:480px;margin:0 auto 20px">Handcrafted dishes using the finest ingredients. Build your perfect event menu.</p>
  <a href="booking.php" class="btn-gold" style="text-decoration:none;padding:12px 28px">
    <i class="bi bi-calendar-plus me-2"></i>Book Now
  </a>
</div>

<!-- Search + Filter -->
<div class="d-flex gap-2 mb-4 flex-wrap">
  <form method="GET" class="d-flex gap-2 flex-grow-1">
    <div class="search-bar flex-grow-1">
      <i class="bi bi-search"></i>
      <input type="text" name="q" placeholder="Search dishes..." value="<?= e($search) ?>">
      <?php if ($catF): ?><input type="hidden" name="cat" value="<?= $catF ?>"><?php endif; ?>
    </div>
    <button class="btn-gold" type="submit">Search</button>
  </form>
</div>

<!-- Category Pills -->
<div style="display:flex;gap:8px;margin-bottom:24px;flex-wrap:wrap">
  <a href="menu.php" style="padding:8px 16px;border-radius:20px;text-decoration:none;font-size:0.82rem;font-weight:500;
     <?= !$catF ? 'background:var(--gold);color:#fff' : 'background:rgba(255,255,255,0.06);color:var(--muted);border:1px solid var(--border)' ?>">
     All
  </a>
  <?php foreach($categories as $cat): ?>
  <a href="menu.php?cat=<?= $cat['id'] ?>" style="padding:8px 16px;border-radius:20px;text-decoration:none;font-size:0.82rem;font-weight:500;
     <?= $catF==$cat['id'] ? 'background:var(--gold);color:#fff' : 'background:rgba(255,255,255,0.06);color:var(--muted);border:1px solid var(--border)' ?>">
     <?= e($cat['name']) ?>
  </a>
  <?php endforeach; ?>
</div>

<!-- Packages Section -->
<?php if (!$search && !$catF): ?>
<div class="mb-5">
  <h5 style="font-family:'Playfair Display',serif;color:var(--text);margin-bottom:16px">
    <i class="bi bi-box-seam me-2" style="color:var(--gold)"></i>Catering Packages
  </h5>
  <div class="row g-3">
    <?php foreach($packages as $pkg): ?>
    <div class="col-md-6 col-xl-3">
      <div class="pkg-card" style="cursor:default">
        <div class="pkg-name"><?= e($pkg['name']) ?></div>
        <div class="pkg-price"><?= formatCurrency($pkg['price']) ?> <span>/ guest</span></div>
        <div class="pkg-meta"><i class="bi bi-people me-1"></i><?= $pkg['min_guests'] ?>–<?= $pkg['max_guests'] ?> guests</div>
        <div class="pkg-desc"><?= e($pkg['description'] ?? '') ?></div>
        <a href="booking.php" class="btn-gold" style="display:block;text-align:center;text-decoration:none;margin-top:14px;padding:10px">
          Book This Package
        </a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- Menu Items -->
<?php if ($grouped): ?>
  <?php foreach($grouped as $catName => $catItems): ?>
  <div class="mb-5">
    <h5 style="font-family:'Playfair Display',serif;margin-bottom:16px">
      <span style="color:var(--gold)">—</span> <?= e($catName ?? 'Other') ?>
      <span style="font-size:0.75rem;color:var(--muted);font-family:'DM Sans',sans-serif;font-weight:400;margin-left:8px">(<?= count($catItems) ?> items)</span>
    </h5>
    <div class="row g-3">
      <?php foreach($catItems as $item): ?>
      <div class="col-sm-6 col-md-4 col-xl-3">
        <div class="menu-card">
          <!-- Icon placeholder -->
          <div class="menu-card-img">🍽️</div>
          <div class="menu-card-body">
            <div class="menu-card-name"><?= e($item['name']) ?></div>
            <div class="menu-card-desc"><?= e($item['description'] ?? 'A delicious catering item.') ?></div>
            <div class="menu-card-price"><?= formatCurrency($item['price']) ?> <span style="font-size:0.72rem;font-weight:400;color:var(--muted)">/ person</span></div>
          </div>
          <div class="menu-card-footer">
            <span class="badge bg-secondary" style="font-size:0.68rem"><?= e($catName) ?></span>
            <a href="booking.php" style="font-size:0.78rem;color:var(--gold);text-decoration:none;font-weight:500">
              Order <i class="bi bi-arrow-right"></i>
            </a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>
<?php else: ?>
  <div class="empty-state">
    <i class="bi bi-search"></i>
    <h5>No items found</h5>
    <p>Try a different search or category filter.</p>
  </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
