<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database};

RBAC::guard('payments.view');
$status = Request::str('status');
$page = max(1, Request::int('page', 1));
$perPage = 20;

$sql = "SELECT p.id, p.payment_no, p.user_id, u.email, p.package_id, pk.name_th AS package_name,
               p.amount, p.currency, p.method, p.reference_no, p.status, p.reject_reason, p.created_at
        FROM payments p
        JOIN users u ON u.id=p.user_id
        LEFT JOIN packages pk ON pk.id=p.package_id";
$params = [];
if ($status !== '') { $sql .= " WHERE p.status=?"; $params[] = $status; }
$sql .= " ORDER BY p.created_at DESC LIMIT " . (int)$perPage . " OFFSET " . (int)(($page - 1) * $perPage);
Response::ok(['payments' => Database::i()->all($sql, $params)]);
