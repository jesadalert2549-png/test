<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit};

RBAC::guard('seo.edit');
$payload = Request::jsonBody();

$db = Database::i();
$db->transaction(function () use ($db, $payload) {
  // Site-wide meta
  foreach (['seo_default_title', 'seo_default_description', 'og_default_image', 'robots_txt'] as $key) {
    if (array_key_exists($key, $payload)) {
      $db->q("INSERT INTO settings (group_name, key_name, value_text, updated_by) VALUES ('seo',?,?,?)
              ON DUPLICATE KEY UPDATE value_text=VALUES(value_text)",
        [$key, (string)$payload[$key], Beluga\Core\Auth::id()]);
    }
  }
  // Redirects: add or replace
  foreach (($payload['redirects'] ?? []) as $r) {
    $from = '/' . trim((string)($r['from'] ?? ''), '/');
    $to = '/' . trim((string)($r['to'] ?? ''), '/');
    if ($from === '/' || $to === '/') continue;
    $code = (int)($r['code'] ?? 301) === 302 ? 302 : 301;
    $db->q("INSERT INTO redirects (from_path, to_path, status_code) VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE to_path=VALUES(to_path), status_code=VALUES(status_code)",
      [$from, $to, $code]);
  }
});

Audit::log('seo.save', 'settings', null, []);
Response::ok();
