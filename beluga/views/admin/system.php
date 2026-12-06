<?php
use Beluga\Core\{Database, Security, RBAC};
RBAC::guard('system.status');
$db = Database::i();
$dbOk = false; $dbLatency = null; $dbVersion = '';
$t0 = microtime(true);
try { $dbVersion = (string)$db->val("SELECT VERSION()"); $dbOk = true; $dbLatency = round((microtime(true) - $t0) * 1000, 1); } catch (\Throwable $e) {}
$phpVer = PHP_VERSION;
$uploadsWritable = is_writable(BELUGA_ROOT . '/storage/uploads');
$logsWritable = is_writable(BELUGA_ROOT . '/storage/logs');
$tables = (int)$db->val("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='" . DB_NAME . "'");
$maintenance = $db->one("SELECT enabled FROM maintenance_state WHERE id=1");
$active = '/admin/system';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<h1>สถานะระบบ</h1>
<p class="muted">ข้อมูลลับฝั่ง Server (รหัสผ่าน DB, APP_KEY) ไม่ถูกแสดงที่นี่ตามนโยบายความปลอดภัย</p>
<div class="card-grid mt-4">
  <div class="card" style="cursor:default">
    <div class="muted">Database</div>
    <div><span class="badge <?= $dbOk ? 'success' : 'danger' ?>"><?= $dbOk ? 'เชื่อมต่อได้' : 'เชื่อมต่อไม่ได้' ?></span></div>
    <div class="muted mt-2" style="font-size:var(--fs-xs)">MySQL <?= Security::e(substr($dbVersion, 0, 20)) ?> • <?= $dbLatency ?> ms • <?= $tables ?> ตาราง</div>
  </div>
  <div class="card" style="cursor:default">
    <div class="muted">PHP</div>
    <div><span class="badge success"><?= Security::e($phpVer) ?></span></div>
    <div class="muted mt-2" style="font-size:var(--fs-xs)">error แสดงผล: ปิด (log only)</div>
  </div>
  <div class="card" style="cursor:default">
    <div class="muted">Storage</div>
    <div>
      <span class="badge <?= $uploadsWritable ? 'success' : 'danger' ?>">uploads <?= $uploadsWritable ? 'ok' : 'ล็อก' ?></span>
      <span class="badge <?= $logsWritable ? 'success' : 'danger' ?>">logs <?= $logsWritable ? 'ok' : 'ล็อก' ?></span>
    </div>
  </div>
  <div class="card" style="cursor:default">
    <div class="muted">Maintenance Mode</div>
    <div><span class="badge <?= $maintenance['enabled'] ? 'warning' : 'success' ?>"><?= $maintenance['enabled'] ? 'เปิดอยู่' : 'ปิด' ?></span></div>
  </div>
  <div class="card" style="cursor:default">
    <div class="muted">Backup Test</div>
    <div><button class="btn btn-sm btn-primary mt-2" onclick="testBackup()">ทดสอบ Backup</button></div>
    <div id="backupResult" class="muted mt-2" style="font-size:var(--fs-xs)"></div>
  </div>
  <div class="card" style="cursor:default">
    <div class="muted">Autonomous Cron Worker</div>
    <div><button class="btn btn-sm btn-primary mt-2" onclick="runCron()">รัน Cron Worker</button></div>
    <div id="cronResult" class="muted mt-2" style="font-size:var(--fs-xs)"></div>
  </div>
</div>
<script>
async function runCron() {
  const el = document.getElementById('cronResult');
  el.textContent = 'กำลังทำงาน…';
  try {
    const r = await BelugaAPI.get('/system/cron-run');
    el.textContent = '✓ สำเร็จ (' + r.execution_time_ms + ' ms) • แพ็กเกจ: ' + r.expired_packages + ' • ประกาศ: ' + r.expired_listings;
    BelugaToast.success('รัน Cron Worker เรียบร้อยแล้ว');
  } catch (e) { el.textContent = '✗ ' + e.message; BelugaToast.error(e.message); }
}
async function testBackup() {
  const el = document.getElementById('backupResult');
  el.textContent = 'กำลังทดสอบ…';
  try {
    const r = await BelugaAPI.get('/system/backup-test');
    el.textContent = '✓ Backup test ผ่าน (' + r.rows + ' แถวตรวจสอบ)';
    BelugaToast.success('Backup test ผ่าน');
  } catch (e) { el.textContent = '✗ ' + e.message; BelugaToast.error(e.message); }
}
</script>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
