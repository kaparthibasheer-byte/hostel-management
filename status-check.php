<?php
require __DIR__.'/config.php';
$booking = null;
$error = '';
$id = (int)($_POST['booking_id'] ?? $_GET['id'] ?? 0);
$email = trim($_POST['email'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($id < 1 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid Booking ID and email address.';
    } else {
        $s = $pdo->prepare('SELECT b.*, r.name AS room_name FROM bookings b JOIN rooms r ON r.id=b.room_id WHERE b.id=? AND lower(b.email)=lower(?)');
        $s->execute([$id, $email]);
        $booking = $s->fetch();
        if (!$booking) $error = 'No booking matched those details. Please check your Booking ID and email.';
    }
}
$descriptions = [
 'Pending' => 'Your request has been received. The StayNest team has not reviewed it yet.',
 'Contacted' => 'The StayNest team has contacted you about your booking.',
 'Awaiting Advance' => 'Your booking is waiting for the requested advance payment. Please contact StayNest if you need payment details.',
 'Confirmed' => 'Your booking is confirmed. We look forward to welcoming you!',
 'Cancelled' => 'This booking has been cancelled. Please contact StayNest if you need more information.'
];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="assets/style.css"><title>Check booking · StayNest</title></head><body>
<header class="nav"><a class="brand" href="index.php">Stay<span>Nest</span></a><nav><a href="index.php#rooms">Rooms</a><a href="index.php">Home</a></nav></header>
<main class="status-page"><p class="eyebrow">STAY UPDATED</p><h1>Check your booking</h1><p class="status-intro">Enter the Booking ID shown on your booking receipt and the email address used when booking.</p>
<?php if ($error): ?><p class="error"><?=e($error)?></p><?php endif; ?>
<form method="post" class="status-form"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><label>Booking ID<input required type="number" min="1" name="booking_id" value="<?=$id ?: ''?>" placeholder="e.g. 12"></label><label>Email address<input required type="email" name="email" value="<?=e($email)?>" placeholder="you@example.com"></label><button class="button full">Check status</button></form>
<?php if ($booking): ?>
<section class="status-result"><p class="eyebrow">BOOKING #<?=$booking['id']?></p><h2><?=e($booking['status'])?></h2><p><?=e($descriptions[$booking['status']] ?? 'Your booking status has been updated.')?></p><div class="receipt"><p><b>Guest:</b> <?=e($booking['guest_name'])?></p><p><b>Room:</b> <?=e($booking['room_name'])?></p><p><b>Dates:</b> <?=e($booking['check_in'])?> to <?=e($booking['check_out'])?></p><p><b>Guests:</b> <?=$booking['guests']?></p><p><b>Estimated total:</b> ₹<?=number_format((float)$booking['total'],2)?></p></div><p class="muted">If you have questions, please contact the StayNest team.</p></section>
<?php endif; ?>
<p class="status-back"><a href="index.php">← Back to StayNest</a></p></main><footer>© <?=date('Y')?> StayNest Hostel</footer></body></html>
