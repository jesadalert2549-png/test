<?php
declare(strict_types=1);
use Beluga\Core\{RBAC, Database, Request, Response, Auth, Audit};

RBAC::guard('settings.edit');
$payload = Request::jsonBody();
$channel = is_string($payload['channel'] ?? null) ? trim($payload['channel']) : '';
$action = is_string($payload['action'] ?? null) ? trim($payload['action']) : '';
$allowed = ['line', 'whatsapp', 'facebook', 'phone'];
if (!in_array($channel, $allowed, true) || !in_array($action, ['enable', 'disable', 'rotate'], true)) {
  Response::fail('ช่องทางหรือการดำเนินการไม่ถูกต้อง', 422);
}
$db = Database::i();
$existing = $db->one('SELECT id, config_json, is_enabled FROM notification_channels WHERE channel=?', [$channel]);
$decodedConfig = $existing ? json_decode((string)$existing['config_json'], true) : [];
$config = is_array($decodedConfig) ? $decodedConfig : [];
$secret = null;
if ($action === 'rotate') {
  $secret = bin2hex(random_bytes(32));
  $config['webhook_secret'] = $secret;
}
$enabled = $action === 'disable' ? 0 : 1;
$encoded = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$db->q(
  'INSERT INTO notification_channels (channel, is_enabled, config_json) VALUES (?,?,?)
   ON DUPLICATE KEY UPDATE is_enabled=VALUES(is_enabled), config_json=VALUES(config_json)',
  [$channel, $enabled, $encoded]
);
$id = (int)($existing['id'] ?? $db->val('SELECT id FROM notification_channels WHERE channel=?', [$channel]));
Audit::log('integrations.channel.configure', 'notification_channels', $id, [
  'channel' => $channel,
  'action' => $action,
  'enabled' => $enabled,
]);
Response::ok(['channel' => $channel, 'enabled' => (bool)$enabled, 'secret' => $secret]);
