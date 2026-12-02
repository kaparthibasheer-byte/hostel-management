<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
require_admin();

/*
 * Add payment columns safely for existing SQLite databases.
 * Existing booking totals are never recalculated when room prices change.
 */
$existingColumns = $pdo->query("PRAGMA table_info(bookings)")->fetchAll();
$columnNames = array_column($existingColumns, 'name');
$migrations = [
    'advance_requested' => "ALTER TABLE bookings ADD COLUMN advance_requested REAL NOT NULL DEFAULT 0",
    'advance_received' => "ALTER TABLE bookings ADD COLUMN advance_received REAL NOT NULL DEFAULT 0",
    'payment_method' => "ALTER TABLE bookings ADD COLUMN payment_method TEXT NOT NULL DEFAULT ''",
    'payment_verified' => "ALTER TABLE bookings ADD COLUMN payment_verified INTEGER NOT NULL DEFAULT 0",
];
foreach ($migrations as $column => $sql) {
    if (!in_array($column, $columnNames, true)) {
        $pdo->exec($sql);
    }
}

$allowedStatuses = ['Pending', 'Contacted', 'Awaiting Advance', 'Confirmed', 'Cancelled'];
$message = '';
$messageType = 'notice';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_price') {
        $roomId = (int)($_POST['room_id'] ?? 0);
        $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($roomId < 1 || $price === false || $price <= 0 || $price > 10000000) {
            $_SESSION['admin_message'] = 'Enter a valid room price greater than zero.';
            $_SESSION['admin_message_type'] = 'error';
        } else {
            $stmt = $pdo->prepare('UPDATE rooms SET price = ? WHERE id = ?');
            $stmt->execute([$price, $roomId]);
            $_SESSION['admin_message'] = $stmt->rowCount() ? 'Room price updated. This applies to new bookings only; existing booking totals are unchanged.' : 'Room price was not changed.';
            $_SESSION['admin_message_type'] = 'notice';
        }
    } elseif ($action === 'update_booking') {
        $id = (int)($_POST['id'] ?? 0);
        $status = (string)($_POST['status'] ?? 'Pending');
        $requested = filter_var($_POST['advance_requested'] ?? 0, FILTER_VALIDATE_FLOAT);
        $received = filter_var($_POST['advance_received'] ?? 0, FILTER_VALIDATE_FLOAT);
        $method = (string)($_POST['payment_method'] ?? '');
        $verified = isset($_POST['payment_verified']) ? 1 : 0;

        if ($id < 1 || !in_array($status, $allowedStatuses, true) ||
            $requested === false || $received === false ||
            $requested < 0 || $received < 0 ||
            $requested > 10000000 || $received > 10000000 ||
            !in_array($method, ['', 'UPI', 'Cash'], true)) {
            $_SESSION['admin_message'] = 'Invalid booking or payment details. Please check the values.';
            $_SESSION['admin_message_type'] = 'error';
        } elseif ($received > 0 && $method === '') {
            $_SESSION['admin_message'] = 'Choose UPI or Cash for the advance payment received.';
            $_SESSION['admin_message_type'] = 'error';
        } elseif ($verified && $received <= 0) {
            $_SESSION['admin_message'] = 'Enter the advance amount received before verifying payment.';
            $_SESSION['admin_message_type'] = 'error';
        } elseif ($status === 'Confirmed' && (!$verified || $received <= 0)) {
            $_SESSION['admin_message'] = 'To confirm this booking, enter the advance received and tick Payment verified.';
            $_SESSION['admin_message_type'] = 'error';
        } else {
            $stmt = $pdo->prepare(
                'UPDATE bookings
                 SET status = ?, advance_requested = ?, advance_received = ?,
                     payment_method = ?, payment_verified = ?
                 WHERE id = ?'
            );
            $stmt->execute([$status, $requested, $received, $method, $verified, $id]);
            $_SESSION['admin_message'] = 'Booking and advance-payment details saved.';
            $_SESSION['admin_message_type'] = 'notice';
        }
    } else {
        $_SESSION['admin_message'] = 'Unknown action.';
        $_SESSION['admin_message_type'] = 'error';
    }

    header('Location: admin.php');
    exit;
}

$rooms = $pdo->query('SELECT id, name, type, price FROM rooms ORDER BY id')->fetchAll();
$rows = $pdo->query(
    'SELECT b.*, r.name AS room_name
     FROM bookings b JOIN rooms r ON r.id = b.room_id
     ORDER BY b.created_at DESC, b.id DESC'
)->fetchAll();
$total = (int)$pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
$pending = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status IN ('Pending','Contacted','Awaiting Advance')")->fetchColumn();
$message = (string)($_SESSION['admin_message'] ?? '');
$messageType = (string)($_SESSION['admin_message_type'] ?? 'notice');
unset($_SESSION['admin_message'], $_SESSION['admin_message_type']);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="assets/style.css">
<title>StayNest Admin</title>
<style>
.admin-section{margin:28px 0;padding:22px;background:#fff;border:1px solid #e8e8e8;border-radius:14px}
.admin-section h2{margin-top:0}
.price-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px}
.price-card{border:1px solid #e8e8e8;border-radius:12px;padding:16px}
.price-card form{display:flex;gap:8px;align-items:end;flex-wrap:wrap}
.price-card label{flex:1;min-width:100px}
.price-card input,.booking-edit input,.booking-edit select{width:100%;padding:9px;border:1px solid #ccc;border-radius:7px;box-sizing:border-box}
.booking-edit{min-width:245px;display:grid;gap:8px}
.booking-edit .two-fields{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.booking-edit label{font-size:12px;font-weight:600;display:grid;gap:4px}
.booking-edit .checkline{display:flex;align-items:center;gap:7px}
.booking-edit .checkline input{width:auto}
.booking-edit button{justify-self:start}
.table-wrap table{min-width:1100px}
.call-link{display:inline-block;margin-top:6px}
.error{background:#fff0f0;color:#a32222;padding:12px;border-radius:8px}
@media(max-width:600px){.admin-section{padding:14px}.booking-edit{min-width:220px}}
</style>
</head>
<body>
<header class="nav">
  <a class="brand" href="index.php">Stay<span>Nest</span> Admin</a>
  <nav><a href="index.php">View site</a><a href="status-check.php">Guest status page</a><a href="logout.php">Log out</a></nav>
</header>
<main class="admin">
  <p class="eyebrow">OVERVIEW</p>
  <h1>Booking management</h1>
  <?php if ($message): ?><p class="<?= $messageType === 'error' ? 'error' : 'notice' ?>"><?=e($message)?></p><?php endif; ?>
  <div class="stats">
    <div><small>Total bookings</small><strong><?=$total?></strong></div>
    <div><small>Awaiting action</small><strong><?=$pending?></strong></div>
  </div>

  <section class="admin-section">
    <p class="eyebrow">ROOM SETTINGS</p>
    <h2>Change room prices</h2>
    <p class="muted">New prices apply only to bookings created after the change. Existing booking totals stay the same.</p>
    <div class="price-grid">
      <?php foreach ($rooms as $room): ?>
      <div class="price-card">
        <strong><?=e($room['name'])?></strong>
        <p class="muted"><?=e($room['type'])?> · Current: ₹<?=number_format((float)$room['price'], 2)?></p>
        <form method="post">
          <input type="hidden" name="csrf" value="<?=csrf_token()?>">
          <input type="hidden" name="action" value="update_price">
          <input type="hidden" name="room_id" value="<?=$room['id']?>">
          <label>New price (₹)<input type="number" name="price" min="1" max="10000000" step="0.01" value="<?=e((string)$room['price'])?>" required></label>
          <button class="button tiny" type="submit">Save price</button>
        </form>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="admin-section">
    <p class="eyebrow">GUEST REQUESTS</p>
    <h2>All booking requests</h2>
    <p class="muted">Call the guest, request an advance, record whether it was paid by UPI or cash, and tick verification only after you check the payment yourself.</p>
    <div class="table-wrap">
    <table>
      <thead><tr><th>ID / Guest</th><th>Room</th><th>Dates</th><th>Guests</th><th>Booking total</th><th>Payment &amp; status</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td>
          <strong>#<?=$r['id']?> · <?=e($r['guest_name'])?></strong><br>
          <small><?=e($r['email'])?></small><br>
          <small><?=e($r['phone'])?></small><br>
          <a class="call-link" href="tel:<?=e($r['phone'])?>">Call guest</a>
        </td>
        <td><?=e($r['room_name'])?></td>
        <td><?=e($r['check_in'])?><br>to <?=e($r['check_out'])?></td>
        <td><?=$r['guests']?></td>
        <td><strong>₹<?=number_format((float)$r['total'],2)?></strong></td>
        <td>
          <form method="post" class="booking-edit">
            <input type="hidden" name="csrf" value="<?=csrf_token()?>">
            <input type="hidden" name="action" value="update_booking">
            <input type="hidden" name="id" value="<?=$r['id']?>">
            <label>Status
              <select name="status">
                <?php foreach ($allowedStatuses as $v): ?>
                <option value="<?=e($v)?>" <?=$r['status']===$v?'selected':''?>><?=e($v)?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <div class="two-fields">
              <label>Advance requested (₹)
                <input type="number" name="advance_requested" min="0" step="0.01" value="<?=e((string)$r['advance_requested'])?>">
              </label>
              <label>Advance received (₹)
                <input type="number" name="advance_received" min="0" step="0.01" value="<?=e((string)$r['advance_received'])?>">
              </label>
            </div>
            <label>Payment method
              <select name="payment_method">
                <option value="" <?=$r['payment_method']===''?'selected':''?>>Not received yet</option>
                <option value="UPI" <?=$r['payment_method']==='UPI'?'selected':''?>>UPI</option>
                <option value="Cash" <?=$r['payment_method']==='Cash'?'selected':''?>>Cash</option>
              </select>
            </label>
            <label class="checkline">
              <input type="checkbox" name="payment_verified" value="1" <?=$r['payment_verified']?'checked':''?>>
              Payment verified manually
            </label>
            <button class="button tiny" type="submit">Save booking</button>
            <small class="muted">Saved advance: ₹<?=number_format((float)$r['advance_received'],2)?> · <?= $r['payment_verified'] ? 'Verified' : 'Not verified' ?></small>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="6">No bookings yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </section>
  <p class="muted">A booking can be marked Confirmed only after an advance amount has been entered and manually verified. This website does not automatically collect or verify UPI payments.</p>
</main>
</body>
</html>
