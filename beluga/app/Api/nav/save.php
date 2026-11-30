<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit};

RBAC::guard('nav.edit');
$payload = Request::jsonBody();
$menuSlug = Request::str('menu') ?: (string)($payload['menu'] ?? '');
$items = $payload['items'] ?? [];
if (!is_array($items)) Response::fail('ข้อมูลไม่ถูกต้อง', 422);

$db = Database::i();
$menu = $db->one("SELECT * FROM nav_menus WHERE slug=?", [$menuSlug]);
if (!$menu) Response::fail('ไม่พบเมนูนี้', 404);

$db->transaction(function () use ($db, $menu, $items) {
  $db->q("DELETE FROM nav_items WHERE menu_id=?", [$menu['id']]);
  foreach ($items as $i => $it) {
    $db->q("INSERT INTO nav_items (menu_id, parent_id, label, url, permission_code, sort_order, is_visible)
            VALUES (?,?,?,?,?,?,?)",
      [$menu['id'],
       !empty($it['parent_id']) ? (int)$it['parent_id'] : null,
       (string)($it['label'] ?? ''),
       (string)($it['url'] ?? '#'),
       $it['permission_code'] ?: null,
       $i,
       !empty($it['visible']) ? 1 : 0]);
  }
});

Audit::log('nav.save', 'nav_menus', (int)$menu['id'], ['items' => count($items)]);
Response::ok();
