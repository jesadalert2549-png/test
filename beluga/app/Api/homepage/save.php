<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit};

RBAC::guard('homepage.edit');

$payload = Request::jsonBody();
$sections = $payload['sections'] ?? [];
if (!is_array($sections)) Response::fail('รูปแบบข้อมูลไม่ถูกต้อง', 422);

$db = Database::i();
$validTypes = array_column($db->all("SELECT type FROM component_registry WHERE is_active=1"), 'type');

$db->transaction(function () use ($db, $sections, $validTypes) {
  $db->q("DELETE FROM homepage_sections WHERE 1=0"); // keep rows, we upsert below
  foreach ($sections as $i => $s) {
    $type = (string)($s['type'] ?? '');
    if (!in_array($type, $validTypes, true)) continue;
    $id = (int)($s['id'] ?? 0);
    $title = (string)($s['title'] ?? '');
    $config = json_encode($s['config'] ?? [], JSON_UNESCAPED_UNICODE);
    $visible = !empty($s['visible']) ? 1 : 0;
    if ($id > 0 && $db->val("SELECT id FROM homepage_sections WHERE id=?", [$id])) {
      $db->q("UPDATE homepage_sections SET component_type=?, title=?, config_json=?, sort_order=?, is_visible=? WHERE id=?",
        [$type, $title, $config, $i, $visible, $id]);
    } else {
      $db->q("INSERT INTO homepage_sections (component_type, title, config_json, sort_order, is_visible) VALUES (?,?,?,?,?)",
        [$type, $title, $config, $i, $visible]);
    }
  }
});

Audit::log('homepage.save', 'homepage_sections', null, ['count' => count($sections)]);
Response::ok();
