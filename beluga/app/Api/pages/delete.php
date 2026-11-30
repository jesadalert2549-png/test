<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit};

RBAC::guard('pages.delete');
$payload = Request::jsonBody();
$id = Request::int('id') ?: (int)($payload['id'] ?? 0);
if (!$id) Response::fail('ต้องระบุ id ของหน้า', 422);

$db = Database::i();
if (!$db->val("SELECT id FROM pages WHERE id=?", [$id])) Response::fail('ไม่พบหน้านี้', 404);

$db->q("DELETE FROM pages WHERE id=?", [$id]);
Audit::log('pages.delete', 'pages', $id, []);
Response::ok();
