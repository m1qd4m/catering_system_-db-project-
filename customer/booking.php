<?php
// customer/booking.php — Create a New Booking
require_once '../config/db.php';
requireRole('customer');

$pdo = getDB();
$uid = $_SESSION['user_id'];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $eventType   = $_POST['event_type']  ?? '';
    $eventDate   = $_POST['event_date']  ?? '';
    $eventTime   = $_POST['event_time']  ?? '';
    $venue       = trim($_POST['venue']  ?? '');
    $numGuests   = (int)($_POST['num_guests'] ?? 0);
    $bookingType = $_POST['booking_type'] ?? 'package'; // 'package' or 'custom'
    $packageId   = (int)($_POST['package_id'] ?? 0);
    $notes       = trim($_POST['special_notes'] ?? '');

    // Item quantities from custom order
    $itemIds  = $_POST['item_id']  ?? [];
    $itemQtys = $_POST['item_qty'] ?? [];

    // Validation
    if (!$eventType || !$eventDate || !$venue || $numGuests < 1) {
        $error = 'Please fill in all required fields.';
    } elseif (strtotime($eventDate) < strtotime('today')) {
        $error = 'Event date must be in the future.';
    } elseif ($bookingType === 'package' && !$packageId) {
        $error = 'Please select a package.';
    } elseif ($bookingType === 'custom' && empty(array_filter($itemQtys))) {
        $error = 'Please select at least one menu item.';
    } else {
        // Calculate total
        $total = 0;

        if ($bookingType === 'package') {
            $pkgStmt = $pdo->prepare("SELECT price FROM packages WHERE id=? AND is_active=1");
            $pkgStmt->execute([$packageId]);
            $pkg = $pkgStmt->fetch();
            if (!$pkg) { $error = 'Invalid package selected.'; goto done; }
            $total = $pkg['price'] * $numGuests;
        } else {
            $packageId = null;
            foreach ($itemIds as $idx => $iid) {
                $qty = (int)($itemQtys[$idx] ?? 0);
                if ($qty <= 0) continue;
                $priceStmt = $pdo->prepare("SELECT price FROM menu_items WHERE id=?");
                $priceStmt->execute([$iid]);
                $priceRow = $priceStmt->fetch();
                if ($priceRow) $total += $priceRow['price'] * $qty * $numGuests;
            }
        }

        if ($total <= 0 && $bookingType === 'custom') { $error = 'Please select valid items with quantities.'; goto done; }

        // Insert order
        $stmt = $pdo->prepare("INSERT INTO orders (customer_id,event_type,event_date,event_time,venue,num_guests,package_id,special_notes,total_amount) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$uid, $eventType, $eventDate, $eventTime ?: null, $venue, $numGuests, $packageId, $notes, $total]);
        $orderId = $pdo->lastInsertId();

        // Insert order details for custom orders
        if ($bookingType === 'custom') {
            foreach ($itemIds as $idx => $iid) {
                $qty = (int)($itemQtys[$idx] ?? 0);
                if ($qty <= 0) continue;
                $priceStmt = $pdo->prepare("SELECT price FROM menu_items WHERE id=?");
                $priceStmt->execute([$iid]);
                $p = $priceStmt->fetchColumn();
                $pdo->prepare("INSERT INTO order_details (order_id,item_id,quantity,unit_price) VALUES (?,?,?,?)")
                    ->execute([$orderId, $iid, $qty, $p]);
            }
        }

        // Notify admin
        $adminIds = $pdo->query("SELECT id FROM users WHERE role='admin'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($adminIds as $aid) {
            $pdo->prepare("INSERT INTO notifications (user_id,message) VALUES (?,?)")
                ->execute([$aid, "New booking #$orderId received from {$_SESSION['full_name']} ($eventType on " . formatDate($eventDate) . ")."]);
        }

        setFlash('success', "Booking #$orderId submitted successfully! We'll confirm within 24 hours.");
        redirect(SITE_URL.'/customer/my_bookings.php');
    }
}
done:

// Load packages and menu items
$packages = $pdo->query("SELECT * FROM packages WHERE is_active=1 ORDER BY price ASC")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$menuItems = $pdo->query("
    SELECT mi.*, c.name AS category_name
    FROM menu_items mi LEFT JOIN categories c ON c.id = mi.category_id
    WHERE mi.is_available = 1 ORDER BY c.name, mi.name
")->fetchAll();

// Group menu items by category
$grouped = [];
foreach ($menuItems as $item) { $grouped[$item['category_name']][] = $item; }

$pageTitle = 'Book an Event'; $activePage = 'booking';
require_once '../includes/header.php';
?>

<div class="row g-4">
  <!-- Booking Form -->
  <div class="col-lg-8">
    <form method="POST" id="bookingForm">
      <!-- Event Details -->
      <div class="cp-card mb-4">
        <div class="cp-card-title">📅 Event Details</div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Event Type *</label>
            <select name="event_type" class="form-select" required>
              <option value="">Select event type...</option>
              <?php foreach(['Wedding','Birthday','Corporate','Anniversary','Graduation','Other'] as $et): ?>
              <option value="<?= $et ?>" <?= ($_POST['event_type']??'')===$et?'selected':'' ?>><?= $et ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Number of Guests *</label>
            <input type="number" name="num_guests" class="form-control" placeholder="e.g. 150" min="1" max="5000"
                   value="<?= e($_POST['num_guests'] ?? '') ?>" required id="guestCount">
          </div>
          <div class="col-md-6">
            <label class="form-label">Event Date *</label>
            <input type="date" name="event_date" class="form-control" required
                   min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                   value="<?= e($_POST['event_date'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Event Time</label>
            <input type="time" name="event_time" class="form-control" value="<?= e($_POST['event_time'] ?? '') ?>">
          </div>
          <div class="col-12">
            <label class="form-label">Venue / Location *</label>
            <input type="text" name="venue" class="form-control" placeholder="e.g. Pearl Continental Hotel, Peshawar"
                   value="<?= e($_POST['venue'] ?? '') ?>" required>
          </div>
          <div class="col-12">
            <label class="form-label">Special Notes / Requirements</label>
            <textarea name="special_notes" class="form-control" rows="3"
                      placeholder="Any dietary requirements, special arrangements..."><?= e($_POST['special_notes'] ?? '') ?></textarea>
          </div>
        </div>
      </div>

      <!-- Booking Type Toggle -->
      <div class="cp-card mb-4">
        <div class="cp-card-title">🍽️ Menu Selection</div>
        <div style="display:flex;gap:12px;margin-bottom:24px">
          <label style="flex:1;cursor:pointer">
            <input type="radio" name="booking_type" value="package" id="typePackage" <?= ($_POST['booking_type']??'package')==='package'?'checked':'' ?> onchange="switchType()">
            <div class="pkg-card" style="padding:16px;margin-top:8px" id="labelPackage">
              <div style="font-weight:600;margin-bottom:4px"><i class="bi bi-box-seam me-2" style="color:var(--gold)"></i>Package</div>
              <div style="font-size:0.8rem;color:var(--muted)">Pre-defined all-inclusive packages</div>
            </div>
          </label>
          <label style="flex:1;cursor:pointer">
            <input type="radio" name="booking_type" value="custom" id="typeCustom" <?= ($_POST['booking_type']??'')==='custom'?'checked':'' ?> onchange="switchType()">
            <div class="pkg-card" style="padding:16px;margin-top:8px" id="labelCustom">
              <div style="font-weight:600;margin-bottom:4px"><i class="bi bi-grid me-2" style="color:var(--gold)"></i>Custom</div>
              <div style="font-size:0.8rem;color:var(--muted)">Pick individual menu items</div>
            </div>
          </label>
        </div>

        <!-- Package Selection -->
        <div id="packageSection">
          <div class="row g-3">
            <?php foreach($packages as $pkg): ?>
            <div class="col-md-6">
              <label style="cursor:pointer;display:block">
                <input type="radio" name="package_id" value="<?= $pkg['id'] ?>"
                       data-price="<?= $pkg['price'] ?>"
                       class="pkg-radio d-none" onchange="calcTotal()">
                <div class="pkg-card" style="padding:18px">
                  <div class="pkg-name" style="font-size:1rem"><?= e($pkg['name']) ?></div>
                  <div class="pkg-price" style="font-size:1.3rem"><?= formatCurrency($pkg['price']) ?> <span>/ guest</span></div>
                  <div class="pkg-meta"><i class="bi bi-people me-1"></i><?= $pkg['min_guests'] ?>–<?= $pkg['max_guests'] ?> guests</div>
                  <div class="pkg-desc" style="font-size:0.8rem"><?= e($pkg['description'] ?? '') ?></div>
                </div>
              </label>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Custom Item Selection -->
        <div id="customSection" style="display:none">
          <?php foreach($grouped as $catName => $items): ?>
          <div class="mb-4">
            <h6 style="color:var(--gold);font-size:0.78rem;text-transform:uppercase;letter-spacing:1px;margin-bottom:12px;padding-bottom:8px;border-bottom:1px solid var(--border)">
              <?= e($catName ?? 'Other') ?>
            </h6>
            <div class="row g-2">
              <?php foreach($items as $item): ?>
              <div class="col-sm-6 col-md-4">
                <div class="menu-card" style="padding:0">
                  <div class="menu-card-body">
                    <div class="menu-card-name"><?= e($item['name']) ?></div>
                    <div class="menu-card-desc"><?= e(substr($item['description']??'',0,60)) ?>...</div>
                    <div class="menu-card-price"><?= formatCurrency($item['price']) ?> <span style="font-size:0.75rem;color:var(--muted);font-weight:400">/ person</span></div>
                  </div>
                  <div class="menu-card-footer">
                    <div class="qty-ctrl">
                      <input type="hidden" name="item_id[]" value="<?= $item['id'] ?>">
                      <button type="button" class="qty-btn" onclick="changeQty(this,-1)">−</button>
                      <span class="qty-num" id="qty_<?= $item['id'] ?>">0</span>
                      <button type="button" class="qty-btn" onclick="changeQty(this,1)">+</button>
                    </div>
                    <input type="hidden" name="item_qty[]" id="qtyInput_<?= $item['id'] ?>"
                           value="0" data-price="<?= $item['price'] ?>" data-itemid="<?= $item['id'] ?>" onchange="calcTotal()">
                    <span style="font-size:0.72rem;color:var(--muted)">×guests</span>
                  </div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <?php if ($error): ?>
      <div class="alert alert-danger"><i class="bi bi-exclamation-circle me-2"></i><?= e($error) ?></div>
      <?php endif; ?>

      <button type="submit" class="btn-gold" style="width:100%;padding:16px;font-size:1.05rem">
        <i class="bi bi-calendar-check me-2"></i>Submit Booking
      </button>
    </form>
  </div>

  <!-- Order Summary Sidebar -->
  <div class="col-lg-4">
    <div class="cp-card" style="position:sticky;top:80px">
      <div class="cp-card-title">📋 Order Summary</div>

      <div id="summaryItems" style="margin-bottom:16px;min-height:40px">
        <p style="color:var(--muted);font-size:0.85rem">Select a package or items to see summary.</p>
      </div>

      <div style="border-top:1px solid var(--border);padding-top:14px">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
          <span style="color:var(--muted);font-size:0.85rem">Guests</span>
          <span id="summaryGuests" style="font-weight:600">—</span>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center">
          <span style="color:var(--muted);font-size:0.85rem">Estimated Total</span>
          <span id="summaryTotal" style="font-weight:700;font-size:1.3rem;color:var(--gold)">PKR 0</span>
        </div>
      </div>

      <div style="margin-top:16px;padding:12px;background:rgba(201,168,76,0.08);border-radius:8px;font-size:0.8rem;color:rgba(255,255,255,0.6)">
        <i class="bi bi-info-circle me-1"></i>
        Final pricing confirmed after admin review. A 50% deposit may be required.
      </div>
    </div>
  </div>
</div>

<script>
let currentType = '<?= ($_POST['booking_type']??'package') ?>';

function switchType() {
  currentType = document.querySelector('input[name="booking_type"]:checked').value;
  document.getElementById('packageSection').style.display = currentType==='package' ? '' : 'none';
  document.getElementById('customSection').style.display  = currentType==='custom'  ? '' : 'none';
  calcTotal();
}
switchType();

function changeQty(btn, delta) {
  const footer = btn.closest('.menu-card-footer');
  const qtySpan = footer.querySelector('.qty-num');
  const hiddenInput = footer.querySelector('input[name="item_qty[]"]');
  const itemId = hiddenInput.dataset.itemid;
  let current = parseInt(qtySpan.textContent) || 0;
  current = Math.max(0, current + delta);
  qtySpan.textContent = current;
  hiddenInput.value = current;
  calcTotal();
}

function calcTotal() {
  const guests = parseInt(document.getElementById('guestCount').value) || 0;
  document.getElementById('summaryGuests').textContent = guests || '—';
  let total = 0;
  let summaryHtml = '';

  if (currentType === 'package') {
    const selectedPkg = document.querySelector('.pkg-radio:checked');
    if (selectedPkg && guests) {
      const price = parseFloat(selectedPkg.dataset.price);
      total = price * guests;
      const name = selectedPkg.closest('label').querySelector('.pkg-name').textContent;
      summaryHtml = `<div style="display:flex;justify-content:space-between;font-size:0.85rem;margin-bottom:8px"><span>${name}</span><span>PKR ${price.toLocaleString()} × ${guests}</span></div>`;
    }
  } else {
    document.querySelectorAll('input[name="item_qty[]"]').forEach(inp => {
      const qty = parseInt(inp.value) || 0;
      if (qty > 0 && guests) {
        const price = parseFloat(inp.dataset.price);
        const subtotal = price * qty * guests;
        const name = inp.closest('.menu-card').querySelector('.menu-card-name').textContent;
        total += subtotal;
        summaryHtml += `<div style="display:flex;justify-content:space-between;font-size:0.82rem;margin-bottom:6px;color:rgba(255,255,255,0.8)"><span>${name} ×${qty}</span><span>PKR ${subtotal.toLocaleString()}</span></div>`;
      }
    });
  }

  document.getElementById('summaryItems').innerHTML = summaryHtml || '<p style="color:var(--muted);font-size:0.85rem">Select items to see summary.</p>';
  document.getElementById('summaryTotal').textContent = 'PKR ' + total.toLocaleString();
}

// Recalc when guest count changes
document.getElementById('guestCount').addEventListener('input', calcTotal);

// Highlight selected package card
document.querySelectorAll('.pkg-radio').forEach(r => {
  r.addEventListener('change', () => {
    document.querySelectorAll('.pkg-radio').forEach(x => x.closest('label').querySelector('.pkg-card').classList.remove('selected'));
    r.closest('label').querySelector('.pkg-card').classList.add('selected');
  });
});
</script>

<?php require_once '../includes/footer.php'; ?>
