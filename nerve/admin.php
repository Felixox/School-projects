<?php
// Simple admin view of bookings. CHANGE THE PASSWORD below.
const ADMIN_PASSWORD = 'nerve123';
session_start();
require __DIR__ . '/api/db.php';
if (isset($_GET['logout'])) { session_destroy(); header('Location: admin.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (hash_equals(ADMIN_PASSWORD, (string)($_POST['password'] ?? ''))) { $_SESSION['ok'] = true; }
    else $err = 'Wrong password.';
}
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Haven's Kitchen admin</title>
<style>body{font-family:system-ui,sans-serif;background:#0d0b1e;color:#eee;margin:0;padding:2rem}
table{border-collapse:collapse;width:100%}th,td{padding:.6rem;border-bottom:1px solid #2a2547;text-align:left;font-size:.9rem}
input,button{padding:.6rem;border-radius:8px;border:1px solid #444;background:#1a1633;color:#fff}button{background:#ff3d81;border:0;cursor:pointer}a{color:#6ee7ff}</style></head><body>
<h1>Haven's Kitchen bookings</h1>
<?php if (empty($_SESSION['ok'])): ?>
<form method="post"><input type="password" name="password" placeholder="Password" required> <button>Sign in</button>
<p style="color:#ff8aa8"><?= $h($err) ?></p></form>
<?php else:
$rows = db()->query("SELECT * FROM bookings ORDER BY event_date")->fetchAll(); ?>
<p><?= count($rows) ?> request(s) · <a href="?logout=1">Sign out</a></p>
<div style="overflow-x:auto"><table><tr><th>Date</th><th>Name</th><th>Contact</th><th>Event</th><th>Guests</th><th>Notes</th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= $h($r['event_date']) ?></td><td><?= $h($r['name']) ?></td>
<td><?= $h($r['email']) ?><br><?= $h($r['phone']) ?></td><td><?= $h($r['event_type']) ?></td>
<td><?= (int)$r['guests'] ?></td><td><?= $h($r['message']) ?></td></tr><?php endforeach; ?></table></div>
<h2>Orders</h2>
<?php $orders = db()->query("SELECT * FROM orders ORDER BY id DESC")->fetchAll();
$it = db()->prepare("SELECT dish, qty FROM order_items WHERE order_id=?"); ?>
<div style="overflow-x:auto"><table><tr><th>#</th><th>When</th><th>Customer</th><th>Deliver to</th><th>Items</th><th>Total</th></tr>
<?php foreach ($orders as $o): $it->execute([$o['id']]); $list = array_map(fn($x) => $x['qty'] . ' x ' . $x['dish'], $it->fetchAll()); ?>
<tr><td><?= (int)$o['id'] ?></td><td><?= $h($o['created_at']) ?></td><td><?= $h($o['name']) ?><br><?= $h($o['phone']) ?></td>
<td><?= $h($o['address']) ?><br><?= $h($o['notes']) ?></td><td><?= $h(implode(', ', $list)) ?></td><td>KES <?= number_format((int)$o['total']) ?></td></tr>
<?php endforeach; ?></table></div>
<?php endif; ?></body></html>
