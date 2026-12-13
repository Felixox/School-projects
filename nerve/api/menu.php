<?php
require __DIR__ . '/db.php';

// Auto-pick photos from assets/img: no editing needed.
// A photo is matched to a dish when the filename matches the dish name
// (case, spaces, dashes and extension don't matter), e.g. "Nyama Choma.JPG" -> Nyama Choma.
// Photos that match no dish are returned as a gallery.
function norm(string $s): string { return preg_replace('/[^a-z0-9]/', '', strtolower($s)); }

try {
    try { $items = db()->query("SELECT * FROM menu ORDER BY id")->fetchAll(); }
    catch (Throwable $e) {   // database down: still show the menu from dishes.json
        $items = json_decode((string)@file_get_contents(__DIR__ . '/../assets/dishes.json'), true) ?: [];
        if (!$items) throw $e;
    }
    $files = [];
    $dir = __DIR__ . '/../assets/img';
    if (is_dir($dir)) {
        foreach (scandir($dir) as $f) {
            if (preg_match('/\.(jpe?g|png|webp|gif|avif|svg)$/i', $f)) {
                $k = norm(pathinfo($f, PATHINFO_FILENAME));
                // Your own photos (jpg, png...) always win over the built-in illustrations (svg).
                if (!isset($files[$k]) || preg_match('/\.svg$/i', $files[$k])) $files[$k] = $f;
            }
        }
        ksort($files);
    }
    $used = [];
    foreach ($items as &$it) {
        $k = norm($it['name']);
        $k2 = !empty($it['image']) ? norm(pathinfo($it['image'], PATHINFO_FILENAME)) : '';
        $hit = $files[$k] ?? ($k2 !== '' ? ($files[$k2] ?? null) : null);
        $it['image'] = $hit;
        if ($hit) $used[$hit] = true;
    }
    unset($it);
    $gallery = [];
    foreach ($files as $f) {
        if (isset($used[$f])) continue;
        $label = ucfirst(trim(preg_replace('/[-_\s]+/', ' ', pathinfo($f, PATHINFO_FILENAME))));
        $gallery[] = ['file' => $f, 'label' => $label];
    }
    json_out(['ok' => true, 'items' => $items, 'gallery' => $gallery]);
} catch (Throwable $e) {
    json_out(['ok' => false, 'error' => 'Menu is unavailable right now.'], 500);
}
