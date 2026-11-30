<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit, Security};

RBAC::guard('pages.edit');

$payload = Request::jsonBody();
$id = (int)($payload['id'] ?? 0);
$slug = preg_replace('#[^a-z0-9\-]#', '', strtolower(trim((string)($payload['slug'] ?? ''))));
$title = trim((string)($payload['title'] ?? ''));
$html = (string)($payload['content_html'] ?? '');
$status = in_array($payload['status'] ?? '', ['draft', 'published', 'scheduled'], true)
  ? $payload['status'] : 'draft';
$publishAt = $payload['publish_at'] ?? null;

$seoTitle = mb_substr(trim((string)($payload['seo_title'] ?? '')), 0, 200);
$seoDesc = mb_substr(trim((string)($payload['seo_description'] ?? '')), 0, 300);
$ogImage = trim((string)($payload['seo_og_image'] ?? ''));

if ($slug === '' || $title === '') Response::fail('Slug และหัวเรื่องจำเป็นต้องกรอก', 422);

$db = Database::i();
$uid = Beluga\Core\Auth::id();

$db->transaction(function () use ($db, $id, $slug, $title, $html, $status, $publishAt, $seoTitle, $seoDesc, $ogImage, $uid) {
  if ($id > 0) {
    $old = $db->one("SELECT * FROM pages WHERE id=?", [$id]);
    if (!$old) Response::fail('ไม่พบหน้าที่ต้องการแก้ไข', 404);
    // Slug changed → force 301 redirect to keep traffic
    if ($old['slug'] !== $slug) {
      $db->q("INSERT INTO redirects (from_path, to_path, status_code) VALUES (?,?,301)
              ON DUPLICATE KEY UPDATE to_path=VALUES(to_path)",
        ['/' . $old['slug'], BASE_URL . '/' . $slug]);
    }
    // snapshot for rollback
    $ver = (int)$db->val("SELECT COALESCE(MAX(version_no),0)+1 FROM page_versions WHERE page_id=?", [$id]);
    $db->q("INSERT INTO page_versions (page_id, version_no, snapshot_json, created_by) VALUES (?,?,?,?)",
      [$id, $ver, json_encode($old, JSON_UNESCAPED_UNICODE), $uid]);
    $db->q("UPDATE pages SET slug=?, title=?, content_html=?, status=?, publish_at=?, seo_title=?, seo_description=?, seo_og_image=?, updated_by=? WHERE id=?",
      [$slug, $title, $html, $status, $publishAt ?: null, $seoTitle ?: null, $seoDesc ?: null, $ogImage ?: null, $uid, $id]);
  } else {
    if ($db->val("SELECT id FROM pages WHERE slug=?", [$slug])) {
      Response::fail('Slug นี้ถูกใช้แล้ว', 409);
    }
    $db->q("INSERT INTO pages (slug, title, content_html, status, publish_at, seo_title, seo_description, seo_og_image, created_by, updated_by)
            VALUES (?,?,?,?,?,?,?,?,?,?)",
      [$slug, $title, $html, $status, $publishAt ?: null, $seoTitle ?: null, $seoDesc ?: null, $ogImage ?: null, $uid, $uid]);
  }
});

Audit::log($id ? 'pages.update' : 'pages.create', 'pages', $id ?: null, ['slug' => $slug, 'status' => $status]);
Response::ok(['slug' => $slug]);
