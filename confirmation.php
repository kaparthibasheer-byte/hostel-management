<?php
require __DIR__.'/config.php';
$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare('SELECT b.*, r.name room_name FROM bookings b JOIN rooms r ON r.id=b.room_id WHERE b.id=?');
$s->execute([$id]);
$b = $s->fetch();
if (!$b) { http_response_code(404); exit('Booking not found.'); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="assets/style.css"><title>Booking received</title></head><body><main class="success"><div class="check">✓</div><p class="eyebrow">REQUEST RECEIVED</p><h1>Thank you, <?=e($b['guest_name'])?>!</h1><p>Your booking request has been recorded. It is not confirmed yet; our team will contact you.</p><div class="receipt"><p><b>Booking ID:</b> #<?=$b['id']?></p><p><b>Room:</b> <?=e($b['room_name'])?></p><p><b>Dates:</b> <?=e($b['check_in'])?> to <?=e($b['check_out'])?></p><p><b>Guests:</b> <?=$b['guests']?></p><p><b>Estimated total:</b> ₹<?=number_format((float)$b['total'],2)?></p><p><b>Current status:</b> <?=e($b['status'])?></p></div><a class="button" href="status-check.php?id=<?=$b['id']?>">Track booking status</a><p class="muted" style="margin-top:18px">Keep your Booking ID and remember to use the same email address when checking status.</p><p><a href="index.php">Back to home</a></p></main></body></html>
