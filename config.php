<?php
declare(strict_types=1);
session_start();
date_default_timezone_set('Asia/Kolkata');

$dataDir = getenv('STAYNEST_DATA_DIR');
if ($dataDir === false || trim($dataDir) === '') {
    $dataDir = __DIR__ . '/storage';
}
define('DB_DIR', rtrim($dataDir, '/\\'));
define('DB_FILE', DB_DIR . '/Hotel.sqlite');
const APP_NAME = 'StayNest Hotel';

if (!is_dir(DB_DIR) && !mkdir(DB_DIR, 0755, true) && !is_dir(DB_DIR)) {
    throw new RuntimeException('Unable to create the database directory.');
}
$pdo = new PDO('sqlite:' . DB_FILE, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec("CREATE TABLE IF NOT EXISTS rooms (
 id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, type TEXT NOT NULL,
 description TEXT NOT NULL, price REAL NOT NULL, capacity INTEGER NOT NULL,
 image TEXT NOT NULL, amenities TEXT NOT NULL, active INTEGER NOT NULL DEFAULT 1
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
 id INTEGER PRIMARY KEY AUTOINCREMENT, room_id INTEGER NOT NULL,
 guest_name TEXT NOT NULL, email TEXT NOT NULL, phone TEXT NOT NULL,
 check_in TEXT NOT NULL, check_out TEXT NOT NULL, guests INTEGER NOT NULL,
 total REAL NOT NULL, status TEXT NOT NULL DEFAULT 'Pending',
 created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(room_id) REFERENCES rooms(id)
)");
$count = (int)$pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn();
if ($count === 0) {
    $seed = $pdo->prepare('INSERT INTO rooms(name,type,description,price,capacity,image,amenities) VALUES(?,?,?,?,?,?,?)');
    $rooms = [
      ['Cozy 6-Bed Shared Room','Shared room','Budget-friendly shared room with comfortable bunk beds and personal storage.',650,1,'https://images.unsplash.com/photo-1555854877-bab0e564b8d5?w=900','Wi-Fi, Locker, Shared bathroom, Reading light'],
      ['Premium 4-Bed Shared Room','Shared room','A quieter small dorm with privacy curtains and individual charging points.',850,1,'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=900','Wi-Fi, Locker, Privacy curtain, Charging point'],
      ['Private Twin Room','Private room','A simple private room for two guests with attached bathroom.',1800,2,'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=900','Wi-Fi, Attached bathroom, Air conditioning'],
      ['Private Deluxe Room','Private room','Extra space, a work desk and a relaxed atmosphere for your stay.',2400,2,'https://images.unsplash.com/photo-1616594039964-ae9021a400a0?w=900','Wi-Fi, Desk, Air conditioning, Attached bathroom']
    ];
    foreach ($rooms as $r) $seed->execute($r);
}
function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_check(): void { if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(400); exit('Invalid request token. Go back and try again.'); } }
function is_admin(): bool { return !empty($_SESSION['admin']); }
function require_admin(): void { if (!is_admin()) { header('Location: admin-login.php'); exit; } }
