<?php
require __DIR__ . '/config.php';
if (is_admin()) { header('Location: admin.php'); exit; }
$error = '';
$isProduction = (getenv('APP_ENV') ?: '') === 'production';
$adminPassword = getenv('ADMIN_PASSWORD');
if ($adminPassword === false || $adminPassword === '') {
    $adminPassword = $isProduction ? '' : 'change-this-admin-password';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($adminPassword !== '' && hash_equals($adminPassword, $_POST['password'] ?? '')) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        header('Location: admin.php');
        exit;
    }
    $error = $adminPassword === ''
        ? 'Admin password is not configured. Set ADMIN_PASSWORD in hosting variables.'
        : 'Incorrect password.';
}
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="assets/style.css"><title>Admin login</title></head><body><main class="login"><a class="brand" href="index.php">Stay<span>Nest</span></a><p class="eyebrow">MANAGEMENT PORTAL</p><h1>Admin login</h1><?php if (!$isProduction && getenv('ADMIN_PASSWORD') === false): ?><p class="muted">Local demo password: <b>change-this-admin-password</b></p><?php endif; ?><?php if($error):?><p class="error"><?=e($error)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><label>Password<input type="password" name="password" required autofocus></label><button class="button full">Sign in</button></form><p><a href="index.php">← Back to website</a></p></main></body></html>