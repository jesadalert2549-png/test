<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit};

RBAC::guard('pages.publish');
$payload = Request::jsonBody();
$pageId = Request::int('page_id') ?: (int)($payload['page_id'] ?? 0);
$versionNo = Request::int('version_no') ?: (int)($payload['version_no'] ?? 0);
if (!$pageId) Response::fail('ต้องระบุหน้า', 422);

$db = Database::i();

// If version_no not passed or 0, roll back to the latest snapshot
if (!$versionNo) {
  $versionNo = (int)$db->val("SELECT MAX(version_no) FROM page_versions WHERE page_id=?", [$pageId]);
}
if (!$versionNo) Response::fail('หน้านี้ยังไม่มีประวัติเวอร์ชันสำหรับ Rollback', 404);

$snap = $db->one("SELECT snapshot_json FROM page_versions WHERE page_id=? AND version_no=?", [$pageId, $versionNo]);
if (!$snap) Response::fail('ไม่พบเวอร์ชันที่ต้องการย้อนกลับ', 404);

$s = json_decode((string)$snap['snapshot_json'], true);
$db->transaction(function () use ($db, $pageId, $s) {
  $db->q("UPDATE pages SET slug=?, title=?, content_html=?, status=?, seo_title=?, seo_description=?, seo_og_image=?, updated_by=?
          WHERE id=?",
    [$s['slug'], $s['title'], $s['content_html'], $s['status'], $s['seo_title'], $s['seo_description'], $s['seo_og_image'], Beluga\Core\Auth::id(), $pageId]);
});

Audit::log('pages.rollback', 'pages', $pageId, ['to_version' => $versionNo]);
Response::ok();
