<?php
// admin/users.php — Manage Users
require_once '../config/db.php';
requireRole('admin');

$pdo = getDB();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_user') {
        $name  = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $role  = $_POST['role'] ?? 'customer';
        $pass  = trim($_POST['password'] ?? '');

        if ($name && $email && $pass) {
            // Check duplicate email
            $chk = $pdo->prepare("SELECT id FROM users WHERE email=?");
            $chk->execute([$email]);
            if ($chk->fetch()) {
                setFlash('danger', 'Email already exists.');
            } else {
                $hash = password_hash($pass, PASSWORD_BCRYPT);
                $pdo->prepare("INSERT INTO users (full_name,email,phone,password,role) VALUES (?,?,?,?,?)")
                    ->execute([$name, $email, $phone, $hash, $role]);
                setFlash('success', "User '$name' added successfully.");
            }
        } else {
            setFlash('danger', 'Please fill all required fields.');
        }
    } elseif ($action === 'toggle_status') {
        $id = (int)$_POST['user_id'];
        $pdo->prepare("UPDATE users SET status = IF(status='active','inactive','active') WHERE id=?")->execute([$id]);
        setFlash('success', 'User status updated.');
    } elseif ($action === 'delete_user') {
        $id = (int)$_POST['user_id'];
        if ($id === (int)$_SESSION['user_id']) {
            setFlash('danger', 'You cannot delete your own account.');
        } else {
            $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
            setFlash('danger', 'User deleted.');
        }
    } elseif ($action === 'reset_password') {
        $id   = (int)$_POST['user_id'];
        $pass = trim($_POST['new_password'] ?? '');
        if (strlen($pass) >= 6) {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $id]);
            setFlash('success', 'Password reset successfully.');
        } else {
            setFlash('danger', 'Password must be at least 6 characters.');
        }
    }
    redirect(SITE_URL.'/admin/users.php');
}

$search   = trim($_GET['q'] ?? '');
$roleF    = $_GET['role'] ?? '';

$where = ['1=1']; $params = [];
if ($search) { $where[] = "(full_name LIKE ? OR email LIKE ? OR phone LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }
if ($roleF)  { $where[] = "role = ?"; $params[] = $roleF; }

$stmt = $pdo->prepare("SELECT *, (SELECT COUNT(*) FROM orders WHERE customer_id=users.id) AS order_count FROM users WHERE " . implode(' AND ',$where) . " ORDER BY created_at DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'User Management'; $activePage = 'users';
require_once '../includes/header.php';
?>

<div class="d-flex gap-3 mb-4 flex-wrap align-items-end">
  <form method="GET" class="d-flex gap-2 flex-grow-1">
    <div class="search-bar flex-grow-1">
      <i class="bi bi-search"></i>
      <input type="text" name="q" placeholder="Search users..." value="<?= e($search) ?>">
    </div>
    <select name="role" class="form-select" style="width:140px">
      <option value="">All Roles</option>
      <option value="admin" <?= $roleF==='admin'?'selected':'' ?>>Admin</option>
      <option value="staff" <?= $roleF==='staff'?'selected':'' ?>>Staff</option>
      <option value="customer" <?= $roleF==='customer'?'selected':'' ?>>Customer</option>
    </select>
    <button class="btn-gold" type="submit">Search</button>
  </form>
  <button class="btn-gold" data-bs-toggle="modal" data-bs-target="#addUserModal">
    <i class="bi bi-person-plus me-1"></i>Add User
  </button>
</div>

<div class="cp-card">
  <div class="cp-card-title">All Users <span style="font-size:0.8rem;color:var(--muted)"><?= count($users) ?> records</span></div>
  <div class="table-wrap">
    <table class="cp-table">
      <thead>
        <tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Orders</th><th>Status</th><th>Joined</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach($users as $u): ?>
        <tr>
          <td style="color:var(--muted)"><?= $u['id'] ?></td>
          <td>
            <div style="display:flex;align-items:center;gap:10px">
              <div style="width:34px;height:34px;border-radius:8px;background:linear-gradient(135deg,#C9A84C,#8B6914);display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:0.85rem">
                <?= strtoupper(substr($u['full_name'],0,1)) ?>
              </div>
              <strong><?= e($u['full_name']) ?></strong>
            </div>
          </td>
          <td style="font-size:0.85rem"><?= e($u['email']) ?></td>
          <td style="font-size:0.85rem"><?= e($u['phone'] ?? '—') ?></td>
          <td>
            <?php
            $roleColors = ['admin'=>'warning','staff'=>'info','customer'=>'secondary'];
            $rc = $roleColors[$u['role']] ?? 'secondary';
            echo "<span class='badge bg-{$rc}'>" . ucfirst(e($u['role'])) . "</span>";
            ?>
          </td>
          <td><?= $u['order_count'] ?></td>
          <td><?= statusBadge($u['status'] === 'active' ? 'Confirmed' : 'Cancelled') ?></td>
          <td style="font-size:0.8rem"><?= formatDate($u['created_at']) ?></td>
          <td>
            <div style="display:flex;gap:6px">
              <!-- Reset Password -->
              <button class="btn btn-sm btn-outline-secondary" style="border-radius:6px;font-size:0.72rem"
                data-bs-toggle="modal" data-bs-target="#resetPassModal"
                data-id="<?= $u['id'] ?>" data-name="<?= e($u['full_name']) ?>"
                onclick="fillResetPass(this)" title="Reset Password">
                <i class="bi bi-key"></i>
              </button>
              <!-- Toggle status -->
              <form method="POST" style="display:inline">
                <input type="hidden" name="action" value="toggle_status">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <button type="submit" class="btn btn-sm <?= $u['status']==='active'?'btn-outline-warning':'btn-outline-success' ?>"
                  style="border-radius:6px;font-size:0.72rem" title="<?= $u['status']==='active'?'Deactivate':'Activate' ?>">
                  <i class="bi bi-<?= $u['status']==='active'?'person-dash':'person-check' ?>"></i>
                </button>
              </form>
              <!-- Delete -->
              <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
              <form method="POST" style="display:inline">
                <input type="hidden" name="action" value="delete_user">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius:6px;font-size:0.72rem"
                  data-confirm="Delete user '<?= e($u['full_name']) ?>'?">
                  <i class="bi bi-trash"></i>
                </button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Add New User</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="POST">
        <input type="hidden" name="action" value="add_user">
        <div class="modal-body row g-3">
          <div class="col-12"><label class="form-label">Full Name *</label><input type="text" name="full_name" class="form-control" required></div>
          <div class="col-md-6"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required></div>
          <div class="col-md-6"><label class="form-label">Phone</label><input type="tel" name="phone" class="form-control"></div>
          <div class="col-md-6">
            <label class="form-label">Role *</label>
            <select name="role" class="form-select" required>
              <option value="customer">Customer</option>
              <option value="staff">Staff</option>
              <option value="admin">Admin</option>
            </select>
          </div>
          <div class="col-md-6"><label class="form-label">Password *</label><input type="password" name="password" class="form-control" required minlength="6"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn-gold">Add User</button></div>
      </form>
    </div>
  </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPassModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Reset Password</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="POST">
        <input type="hidden" name="action" value="reset_password">
        <input type="hidden" name="user_id" id="resetUserId">
        <div class="modal-body">
          <p style="color:var(--muted);font-size:0.875rem">Resetting password for: <strong id="resetUserName" style="color:var(--text)"></strong></p>
          <label class="form-label mt-2">New Password *</label>
          <input type="password" name="new_password" class="form-control" required minlength="6" placeholder="Min 6 characters">
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn-gold">Reset</button></div>
      </form>
    </div>
  </div>
</div>

<script>
function fillResetPass(btn) {
  document.getElementById('resetUserId').value = btn.dataset.id;
  document.getElementById('resetUserName').textContent = btn.dataset.name;
}
</script>

<?php require_once '../includes/footer.php'; ?>
