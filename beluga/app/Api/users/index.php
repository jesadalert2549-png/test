<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database};

RBAC::guard('users.view');
$q = Request::str('q');
$params = [];
$sql = "SELECT u.id, u.email, u.first_name, u.last_name, u.phone, u.status, u.is_staff,
               r.name_th AS role_name, u.created_at
        FROM users u LEFT JOIN roles r ON r.id=u.role_id";
if ($q !== '') {
  $sql .= " WHERE u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?";
  $like = "%$q%"; $params = [$like, $like, $like];
}
$sql .= " ORDER BY u.created_at DESC LIMIT 100";
Response::ok(['users' => Database::i()->all($sql, $params)]);
