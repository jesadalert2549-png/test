<?php
use Beluga\Core\{Database, Security, RBAC, Response, Auth};

RBAC::guard('staff.manage');
$db = Database::i();

$staffId = (int)($_POST['staff_id'] ?? 0);
$categoryIds = $_POST['category_ids'] ?? [];

if ($staffId <= 0) {
    Response::json(['ok' => false, 'error' => 'กรุณาระบุรหัสพนักงาน']);
}

// Verify staff exists
$targetUser = $db->row("SELECT id, first_name, last_name FROM users WHERE id = ?", [$staffId]);
if (!$targetUser) {
    Response::json(['ok' => false, 'error' => 'ไม่พบข้อมูลผู้ใช้นี้ในระบบ']);
}

// Clear current assignments
$db->exec("DELETE FROM staff_categories WHERE user_id = ?", [$staffId]);

// Insert new assignments
$assignedCount = 0;
if (is_array($categoryIds)) {
    foreach ($categoryIds as $cid) {
        $cid = (int)$cid;
        if ($cid > 0) {
            $db->exec(
                "INSERT INTO staff_categories (user_id, category_id, assigned_by) VALUES (?, ?, ?)",
                [$staffId, $cid, Auth::id()]
            );
            $assignedCount++;
        }
    }
}

// If they have assigned categories, make sure is_staff is enabled
if ($assignedCount > 0) {
    $db->exec("UPDATE users SET is_staff = 1 WHERE id = ?", [$staffId]);
}

Response::json([
    'ok' => true,
    'message' => 'บันทึกการมอบหมายหมวดหมู่สำเร็จ (' . $assignedCount . ' หมวด)',
    'assigned_count' => $assignedCount
]);
