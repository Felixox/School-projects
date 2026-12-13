<?php
require __DIR__ . '/db.php';
require __DIR__ . '/mail.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Use POST.'], 405);
try {
    $d = json_decode(file_get_contents('php://input'), true) ?: [];
    $clean = fn($k, $max) => mb_substr(trim((string)($d[$k] ?? '')), 0, $max);
    $name = $clean('name', 100); $phone = $clean('phone', 30); $email = $clean('email', 150);
    $addr = $clean('address', 255); $notes = $clean('notes', 500);

    $errors = [];
    if ($name === '') $errors['name'] = 'Enter your name.';
    if (!preg_match('/^[0-9+\s()-]{7,20}$/', $phone)) $errors['phone'] = 'Enter a valid phone number.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email or leave it blank.';
    if ($addr === '') $errors['address'] = 'Enter a delivery location.';

    // Prices always come from the database, never from the browser.
    $lines = []; $total = 0;
    $find = db()->prepare("SELECT name, price FROM menu WHERE name = ? LIMIT 1");
    foreach (array_slice((array)($d['items'] ?? []), 0, 60) as $it) {
        $qty = max(0, min(500, (int)($it['qty'] ?? 0)));
        $find->execute([(string)($it['name'] ?? '')]);
        if ($qty && ($row = $find->fetch())) { $lines[] = [$row['name'], $qty, (int)$row['price']]; $total += $qty * (int)$row['price']; }
    }
    if (!$lines) $errors['items'] = 'Add at least one dish.';
    if ($errors) json_out(['ok' => false, 'errors' => $errors], 422);

    $pdo = db(); $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO orders (name,phone,email,address,notes,total) VALUES (?,?,?,?,?,?)")
        ->execute([$name, $phone, $email, $addr, $notes, $total]);
    $id = (int)$pdo->lastInsertId();
    $li = $pdo->prepare("INSERT INTO order_items (order_id,dish,qty,price) VALUES (?,?,?,?)");
    foreach ($lines as $l) $li->execute([$id, $l[0], $l[1], $l[2]]);
    $pdo->commit();

    $body = "New order #$id (Haven's Kitchen)\n\nCustomer: $name\nPhone: $phone\nEmail: " . ($email ?: '-') . "\nDeliver to: $addr\nNotes: " . ($notes ?: '-') . "\n\n";
    foreach ($lines as $l) $body .= sprintf("%d x %s @ KES %s = KES %s\n", $l[1], $l[0], number_format($l[2]), number_format($l[1] * $l[2]));
    $body .= "\nTOTAL: KES " . number_format($total) . "\n";

    $emailed = false;
    try { $emailed = send_order_mail("Haven's Kitchen order #$id - KES " . number_format($total), $body, $email); }
    catch (Throwable $e) { @file_put_contents(__DIR__ . '/../mail_errors.log', date('c') . " order $id: " . $e->getMessage() . "\n", FILE_APPEND); }
    json_out(['ok' => true, 'id' => $id, 'total' => $total, 'emailed' => $emailed]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    json_out(['ok' => false, 'error' => 'Could not place your order. Try again.'], 500);
}
