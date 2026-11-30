<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database};

RBAC::guard('listings.view');
$status = Request::str('status');
$params = [];
$sql = "SELECT l.id, l.title, l.price, l.status, l.province, c.name_th AS category, u.email AS owner
        FROM listings l JOIN categories c ON c.id=l.category_id JOIN users u ON u.id=l.user_id";
if ($status !== '') { $sql .= " WHERE l.status=?"; $params[] = $status; }
$sql .= " ORDER BY l.created_at DESC LIMIT 100";
Response::ok(['listings' => Database::i()->all($sql, $params)]);
