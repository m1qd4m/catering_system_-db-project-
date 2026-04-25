<?php
// admin/packages.php — Manage Packages
require_once '../config/db.php';
requireRole('admin');

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_package') {
        $name  = trim($_POST['name'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $price = (float)$_POST['price'];
        $min   = (int)$_POST['min_guests'];
        $max   = (int)$_POST['max_guests'];
        if ($name && $price > 0) {
            $pdo->prepare("INSERT INTO packages (name,description,price,min_guests,max_guests) VALUES (?,?,?,?,?)")
                ->execute([$name, $desc, $price, $min, $max]);
            setFlash('success', "Package '$name' added.");
        }
    } elseif ($action === 'edit_package') {
        $id    = (int)$_POST['pkg_id'];
        $name  = trim($_POST['name'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $price = (float)$_POST['price'];
        $min   = (int)$_POST['min_guests'];
        $max   = (int)$_POST['max_guests'];
        $active = isset($_POST['is_active']) ? 1 : 0;
        $pdo->prepare("UPDATE packages SET name=?,description=?,price=?,min_guests=?,max_guests=?,is_active=? WHERE id=?")
            ->execute([$name, $desc, $price, $min, $max, $active, $id]);
        setFlash('success', "Package updated.");
    } elseif ($action === 'delete_package') {
        $id = (int)$_POST['pkg_id'];
        $pdo->prepare("DELETE FROM packages WHERE id=?")->execute([$id]);
        setFlash('danger', "Package deleted.");
    }
    redirect(SITE_URL.'/admin/packages.php');
}

$packages = $pdo->query("
    SELECT p.*, COUNT(DISTINCT o.id) AS order_count
    FROM packages p
    LEFT JOIN orders o ON o.package_id = p.id
    GROUP BY p.id ORDER BY p.created_at DESC
")->fetchAll();

$pageTitle = 'Package Management'; $activePage = 'packages';
require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div style="color:var(--muted);font-size:0.875rem"><?= count($packages) ?> packages available</div>
  <button class="btn-gold" data-bs-toggle="modal" data-bs-target="#addPkgModal">
    <i class="bi bi-plus-lg me-1"></i>Add Package
  </button>
</div>

<div class="row g-3">
  <?php foreach($packages as $pkg): ?>
  <div class="col-md-6 col-xl-3">
    <div class="pkg-card" style="cursor:default">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px">
        <span class="badge <?= $pkg['is_active']?'bg-success':'bg-secondary' ?>"><?= $pkg['is_active']?'Active':'Inactive' ?></span>
        <span style="font-size:0.75rem;color:var(--muted)"><?= $pkg['order_count'] ?> bookings</span>
      </div>
      <div class="pkg-name"><?= e($pkg['name']) ?></div>
      <div class="pkg-price"><?= formatCurrency($pkg['price']) ?> <span>per event</span></div>
      <div class="pkg-meta"><i class="bi bi-people me-1"></i><?= $pkg['min_guests'] ?>–<?= $pkg['max_guests'] ?> guests</div>
      <div class="pkg-desc"><?= e($pkg['description'] ?? '') ?></div>
      <div style="display:flex;gap:8px;margin-top:16px">
        <button class="btn-outline-gold flex-fill" style="font-size:0.8rem;padding:8px 12px"
          data-bs-toggle="modal" data-bs-target="#editPkgModal"
          data-id="<?= $pkg['id'] ?>"
          data-name="<?= e($pkg['name']) ?>"
          data-desc="<?= e($pkg['description']??'') ?>"
          data-price="<?= $pkg['price'] ?>"
          data-min="<?= $pkg['min_guests'] ?>"
          data-max="<?= $pkg['max_guests'] ?>"
          data-active="<?= $pkg['is_active'] ?>"
          onclick="fillEditPkg(this)">
          <i class="bi bi-pencil me-1"></i>Edit
        </button>
        <form method="POST" style="display:inline">
          <input type="hidden" name="action" value="delete_package">
          <input type="hidden" name="pkg_id" value="<?= $pkg['id'] ?>">
          <button type="submit" class="btn btn-outline-danger" style="border-radius:8px;padding:8px 12px;font-size:0.8rem"
            data-confirm="Delete package '<?= e($pkg['name']) ?>'?">
            <i class="bi bi-trash"></i>
          </button>
        </form>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Add Package Modal -->
<div class="modal fade" id="addPkgModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Add Package</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="POST">
        <input type="hidden" name="action" value="add_package">
        <div class="modal-body row g-3">
          <div class="col-12"><label class="form-label">Package Name *</label><input type="text" name="name" class="form-control" required></div>
          <div class="col-12"><label class="form-label">Price (PKR per event) *</label><input type="number" name="price" class="form-control" step="0.01" min="0" required></div>
          <div class="col-md-6"><label class="form-label">Min Guests</label><input type="number" name="min_guests" class="form-control" value="10" min="1"></div>
          <div class="col-md-6"><label class="form-label">Max Guests</label><input type="number" name="max_guests" class="form-control" value="100" min="1"></div>
          <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn-gold">Add Package</button></div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Package Modal -->
<div class="modal fade" id="editPkgModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Edit Package</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="POST">
        <input type="hidden" name="action" value="edit_package">
        <input type="hidden" name="pkg_id" id="editPkgId">
        <div class="modal-body row g-3">
          <div class="col-12"><label class="form-label">Package Name *</label><input type="text" name="name" id="editPkgName" class="form-control" required></div>
          <div class="col-12"><label class="form-label">Price (PKR) *</label><input type="number" name="price" id="editPkgPrice" class="form-control" step="0.01" min="0" required></div>
          <div class="col-md-6"><label class="form-label">Min Guests</label><input type="number" name="min_guests" id="editPkgMin" class="form-control" min="1"></div>
          <div class="col-md-6"><label class="form-label">Max Guests</label><input type="number" name="max_guests" id="editPkgMax" class="form-control" min="1"></div>
          <div class="col-12"><label class="form-label">Description</label><textarea name="description" id="editPkgDesc" class="form-control" rows="3"></textarea></div>
          <div class="col-12"><div class="form-check"><input type="checkbox" name="is_active" id="editPkgActive" class="form-check-input"><label class="form-check-label" for="editPkgActive" style="color:rgba(255,255,255,0.7)">Active</label></div></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn-gold">Save Changes</button></div>
      </form>
    </div>
  </div>
</div>

<script>
function fillEditPkg(btn) {
  document.getElementById('editPkgId').value    = btn.dataset.id;
  document.getElementById('editPkgName').value  = btn.dataset.name;
  document.getElementById('editPkgDesc').value  = btn.dataset.desc;
  document.getElementById('editPkgPrice').value = btn.dataset.price;
  document.getElementById('editPkgMin').value   = btn.dataset.min;
  document.getElementById('editPkgMax').value   = btn.dataset.max;
  document.getElementById('editPkgActive').checked = btn.dataset.active == '1';
}
</script>

<?php require_once '../includes/footer.php'; ?>
