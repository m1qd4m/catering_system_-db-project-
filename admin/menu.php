<?php
// admin/menu.php — Manage Menu Items
require_once '../config/db.php';
requireRole('admin');

$pdo = getDB();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_item') {
        $name   = trim($_POST['name'] ?? '');
        $catId  = (int)$_POST['category_id'];
        $desc   = trim($_POST['description'] ?? '');
        $price  = (float)$_POST['price'];
        $avail  = isset($_POST['is_available']) ? 1 : 0;
        if ($name && $price > 0) {
            $pdo->prepare("INSERT INTO menu_items (category_id,name,description,price,is_available) VALUES (?,?,?,?,?)")
                ->execute([$catId, $name, $desc, $price, $avail]);
            setFlash('success', "Menu item '$name' added.");
        }
    } elseif ($action === 'edit_item') {
        $id    = (int)$_POST['item_id'];
        $name  = trim($_POST['name'] ?? '');
        $catId = (int)$_POST['category_id'];
        $desc  = trim($_POST['description'] ?? '');
        $price = (float)$_POST['price'];
        $avail = isset($_POST['is_available']) ? 1 : 0;
        $pdo->prepare("UPDATE menu_items SET category_id=?,name=?,description=?,price=?,is_available=? WHERE id=?")
            ->execute([$catId, $name, $desc, $price, $avail, $id]);
        setFlash('success', "Item updated.");
    } elseif ($action === 'delete_item') {
        $id = (int)$_POST['item_id'];
        $pdo->prepare("DELETE FROM menu_items WHERE id=?")->execute([$id]);
        setFlash('danger', "Item deleted.");
    } elseif ($action === 'add_category') {
        $name = trim($_POST['cat_name'] ?? '');
        if ($name) {
            $pdo->prepare("INSERT INTO categories (name,description) VALUES (?,?)")
                ->execute([$name, trim($_POST['cat_desc'] ?? '')]);
            setFlash('success', "Category '$name' added.");
        }
    }
    redirect(SITE_URL.'/admin/menu.php');
}

$search  = trim($_GET['q'] ?? '');
$catFilter = (int)($_GET['cat'] ?? 0);

$where = ['1=1']; $params = [];
if ($search) { $where[] = "mi.name LIKE ?"; $params[] = "%$search%"; }
if ($catFilter) { $where[] = "mi.category_id = ?"; $params[] = $catFilter; }

$stmt = $pdo->prepare("
    SELECT mi.*, c.name AS category_name
    FROM menu_items mi
    LEFT JOIN categories c ON c.id = mi.category_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY c.name, mi.name
");
$stmt->execute($params);
$items = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$pageTitle = 'Menu Management'; $activePage = 'menu';
require_once '../includes/header.php';
?>

<!-- Toolbar -->
<div class="d-flex gap-3 mb-4 flex-wrap">
  <form method="GET" class="d-flex gap-2 flex-grow-1">
    <div class="search-bar flex-grow-1">
      <i class="bi bi-search"></i>
      <input type="text" name="q" placeholder="Search menu items..." value="<?= e($search) ?>">
    </div>
    <select name="cat" class="form-select" style="width:180px">
      <option value="0">All Categories</option>
      <?php foreach($categories as $cat): ?>
      <option value="<?= $cat['id'] ?>" <?= $catFilter==$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn-gold" type="submit">Search</button>
  </form>
  <button class="btn-gold" data-bs-toggle="modal" data-bs-target="#addItemModal">
    <i class="bi bi-plus-lg me-1"></i>Add Item
  </button>
  <button class="btn-outline-gold" data-bs-toggle="modal" data-bs-target="#addCatModal">
    <i class="bi bi-tag me-1"></i>Add Category
  </button>
</div>

<!-- Menu Grid -->
<?php
$grouped = [];
foreach ($items as $item) {
    $grouped[$item['category_name']][] = $item;
}
?>
<?php if ($grouped): foreach ($grouped as $catName => $catItems): ?>
<div class="mb-4">
  <h6 style="color:var(--gold);font-size:0.8rem;text-transform:uppercase;letter-spacing:1px;margin-bottom:14px;padding-bottom:8px;border-bottom:1px solid var(--border)">
    <i class="bi bi-tag me-2"></i><?= e($catName ?? 'Uncategorized') ?>
    <span style="color:var(--muted);font-weight:400">(<?= count($catItems) ?>)</span>
  </h6>
  <div class="row g-3">
    <?php foreach($catItems as $item): ?>
    <div class="col-sm-6 col-md-4 col-xl-3">
      <div class="cp-card" style="padding:0;overflow:hidden">
        <div style="padding:18px 18px 14px">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:6px">
            <div style="font-weight:600;font-size:0.95rem"><?= e($item['name']) ?></div>
            <span class="badge <?= $item['is_available'] ? 'bg-success' : 'bg-secondary' ?>" style="font-size:0.65rem">
              <?= $item['is_available'] ? 'Available' : 'Unavailable' ?>
            </span>
          </div>
          <div style="font-size:0.8rem;color:var(--muted);line-height:1.5;min-height:36px"><?= e($item['description'] ?? '') ?></div>
          <div style="color:var(--gold);font-weight:700;font-size:1.1rem;margin-top:10px"><?= formatCurrency($item['price']) ?></div>
        </div>
        <div style="padding:10px 18px;border-top:1px solid var(--border);display:flex;gap:8px">
          <button class="btn btn-sm btn-outline-secondary flex-fill" style="font-size:0.75rem;border-radius:6px"
            data-bs-toggle="modal" data-bs-target="#editItemModal"
            data-id="<?= $item['id'] ?>"
            data-name="<?= e($item['name']) ?>"
            data-cat="<?= $item['category_id'] ?>"
            data-desc="<?= e($item['description'] ?? '') ?>"
            data-price="<?= $item['price'] ?>"
            data-avail="<?= $item['is_available'] ?>"
            onclick="fillEditItem(this)">
            <i class="bi bi-pencil me-1"></i>Edit
          </button>
          <form method="POST" style="display:inline">
            <input type="hidden" name="action" value="delete_item">
            <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
            <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius:6px;font-size:0.75rem"
              data-confirm="Delete '<?= e($item['name']) ?>'?">
              <i class="bi bi-trash"></i>
            </button>
          </form>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endforeach; else: ?>
<div class="empty-state"><i class="bi bi-grid"></i><h5>No menu items found</h5></div>
<?php endif; ?>

<!-- Add Item Modal -->
<div class="modal fade" id="addItemModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Add Menu Item</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="POST">
        <input type="hidden" name="action" value="add_item">
        <div class="modal-body row g-3">
          <div class="col-12"><label class="form-label">Item Name *</label><input type="text" name="name" class="form-control" required></div>
          <div class="col-md-6">
            <label class="form-label">Category *</label>
            <select name="category_id" class="form-select" required>
              <option value="">Select...</option>
              <?php foreach($categories as $cat): ?><option value="<?= $cat['id'] ?>"><?= e($cat['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6"><label class="form-label">Price (PKR) *</label><input type="number" name="price" class="form-control" step="0.01" min="0" required></div>
          <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
          <div class="col-12"><div class="form-check"><input type="checkbox" name="is_available" class="form-check-input" id="availCheck" checked><label class="form-check-label" for="availCheck" style="color:rgba(255,255,255,0.7)">Available for booking</label></div></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn-gold">Add Item</button></div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Item Modal -->
<div class="modal fade" id="editItemModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Edit Menu Item</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="POST">
        <input type="hidden" name="action" value="edit_item">
        <input type="hidden" name="item_id" id="editItemId">
        <div class="modal-body row g-3">
          <div class="col-12"><label class="form-label">Item Name *</label><input type="text" name="name" id="editItemName" class="form-control" required></div>
          <div class="col-md-6">
            <label class="form-label">Category *</label>
            <select name="category_id" id="editItemCat" class="form-select" required>
              <?php foreach($categories as $cat): ?><option value="<?= $cat['id'] ?>"><?= e($cat['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6"><label class="form-label">Price (PKR) *</label><input type="number" name="price" id="editItemPrice" class="form-control" step="0.01" min="0" required></div>
          <div class="col-12"><label class="form-label">Description</label><textarea name="description" id="editItemDesc" class="form-control" rows="3"></textarea></div>
          <div class="col-12"><div class="form-check"><input type="checkbox" name="is_available" class="form-check-input" id="editItemAvail"><label class="form-check-label" for="editItemAvail" style="color:rgba(255,255,255,0.7)">Available</label></div></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn-gold">Save Changes</button></div>
      </form>
    </div>
  </div>
</div>

<!-- Add Category Modal -->
<div class="modal fade" id="addCatModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Add Category</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="POST">
        <input type="hidden" name="action" value="add_category">
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Category Name *</label><input type="text" name="cat_name" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Description</label><textarea name="cat_desc" class="form-control" rows="2"></textarea></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn-gold">Add</button></div>
      </form>
    </div>
  </div>
</div>

<script>
function fillEditItem(btn) {
  document.getElementById('editItemId').value = btn.dataset.id;
  document.getElementById('editItemName').value = btn.dataset.name;
  document.getElementById('editItemCat').value = btn.dataset.cat;
  document.getElementById('editItemDesc').value = btn.dataset.desc;
  document.getElementById('editItemPrice').value = btn.dataset.price;
  document.getElementById('editItemAvail').checked = btn.dataset.avail == '1';
}
</script>

<?php require_once '../includes/footer.php'; ?>
