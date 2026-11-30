<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit};

RBAC::guard('packages.archive');
$id = Request::int('id') ?: (int)(Request::jsonBody()['id'] ?? 0);
if (!$id) Response::fail('ต้องระบุแพ็กเกจ', 422);

// Archived = hidden from sale everywhere (public picker syncs automatically via is_active/is_archived)
Database::i()->q("UPDATE packages SET is_archived=1, is_active=0 WHERE id=?", [$id]);
Audit::log('packages.archive', 'packages', $id, []);
Response::ok();
