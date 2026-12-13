<?php
// XAMPP MySQL/MariaDB connection. Defaults match a fresh XAMPP install (user root, no password).
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'nerve';
const DB_USER = 'root';
const DB_PASS = '';

function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 3];
    // XAMPP: create the database automatically. Web hosts usually forbid this (you create it in cPanel), so failure is fine.
    try {
        $boot = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS, $opts);
        $boot->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    } catch (Throwable $e) { /* database already exists on the host */ }
    $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $opts);

    $pdo->exec("CREATE TABLE IF NOT EXISTS menu (
        id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL,
        category VARCHAR(50) NOT NULL, description VARCHAR(255), price INT NOT NULL,
        image VARCHAR(80) DEFAULT NULL, emoji VARCHAR(16) DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
        id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, email VARCHAR(150) NOT NULL,
        phone VARCHAR(30), event_type VARCHAR(50), event_date DATE NOT NULL, guests INT NOT NULL,
        message TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, phone VARCHAR(30) NOT NULL,
        email VARCHAR(150), address VARCHAR(255) NOT NULL, notes VARCHAR(500),
        total INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, dish VARCHAR(120) NOT NULL,
        qty INT NOT NULL, price INT NOT NULL, INDEX(order_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Older installs: add the image/emoji columns.
    if (!$pdo->query("SHOW COLUMNS FROM menu LIKE 'image'")->fetch()) {
        $pdo->exec("ALTER TABLE menu ADD COLUMN image VARCHAR(80) DEFAULT NULL, ADD COLUMN emoji VARCHAR(16) DEFAULT NULL");
    }
    // Keep the database menu in sync with assets/dishes.json: edit that file and reload the page.
    $pdo->exec("CREATE TABLE IF NOT EXISTS meta (k VARCHAR(40) PRIMARY KEY, v VARCHAR(64)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $raw = @file_get_contents(__DIR__ . '/../assets/dishes.json');
    $dishes = $raw ? json_decode($raw, true) : null;
    if (is_array($dishes) && $dishes) {                     // a broken JSON file never wipes your menu
        $hash = md5($raw);
        $cur = $pdo->query("SELECT v FROM meta WHERE k='menu_hash'")->fetchColumn();
        if ($cur !== $hash) {
            $pdo->beginTransaction();
            $pdo->exec("DELETE FROM menu");
            $st = $pdo->prepare("INSERT INTO menu (name,category,description,price,image,emoji) VALUES (?,?,?,?,?,?)");
            foreach ($dishes as $d) {
                if (empty($d['name']) || empty($d['category']) || !isset($d['price'])) continue;
                $st->execute([$d['name'], $d['category'], $d['description'] ?? '', (int)$d['price'], $d['image'] ?? null, $d['emoji'] ?? null]);
            }
            $pdo->prepare("REPLACE INTO meta (k,v) VALUES ('menu_hash', ?)")->execute([$hash]);
            $pdo->commit();
        }
    }
    return $pdo;
}
