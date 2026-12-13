<?php
require __DIR__ . '/db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Use POST.'], 405);
try {
    $d = json_decode(file_get_contents('php://input'), true) ?: [];
    $clean = fn($k, $max = 200) => mb_substr(trim((string)($d[$k] ?? '')), 0, $max);
    $name = $clean('name', 100); $email = $clean('email', 150); $phone = $clean('phone', 30);
    $type = $clean('event_type', 50); $date = $clean('event_date', 10);
    $msg = $clean('message', 1000); $guests = (int)($d['guests'] ?? 0);

    $errors = [];
    if ($name === '') $errors['name'] = 'Enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email.';
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dt || $dt->format('Y-m-d') !== $date || $date < date('Y-m-d')) $errors['event_date'] = 'Pick a future date.';
    if ($guests < 1 || $guests > 5000) $errors['guests'] = 'Guests must be between 1 and 5000.';
    if ($errors) json_out(['ok' => false, 'errors' => $errors], 422);

    $st = db()->prepare("INSERT INTO bookings (name,email,phone,event_type,event_date,guests,message) VALUES (?,?,?,?,?,?,?)");
    $st->execute([$name, $email, $phone, $type, $date, $guests, $msg]);
    json_out(['ok' => true, 'id' => (int)db()->lastInsertId()]);
} catch (Throwable $e) {
    json_out(['ok' => false, 'error' => 'Could not save your request. Try again.'], 500);
}
