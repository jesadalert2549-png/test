<?php $title = 'เกิดข้อผิดพลาด'; include BELUGA_ROOT . '/views/layouts/head.php'; ?>
<div style="display:grid;place-items:center;min-height:100vh;text-align:center;padding:20px;">
  <div style="max-width:680px;width:100%;">
    <h1 style="font-size:var(--fs-hero);margin-bottom:8px;">เกิดข้อผิดพลาด</h1>
    <p class="muted">ระบบบันทึกเหตุการณ์ไว้ใน log แล้ว — ทีมงานจะแก้ไขโดยเร็ว</p>

    <?php if (isset($errorException) && ((\Beluga\Core\Auth::isStaff()) || !empty($_GET['debug']) || getenv('APP_DEBUG') === 'true')): ?>
      <div style="margin-top:20px;text-align:left;background:#1e293b;color:#f8fafc;padding:16px 20px;border-radius:12px;font-family:monospace;font-size:13px;overflow-x:auto;box-shadow:0 8px 24px rgba(0,0,0,0.15);">
        <strong style="color:#f87171;display:block;margin-bottom:6px;">รายละเอียดข้อผิดพลาด (Technical Details):</strong>
        <div style="color:#cbd5e1;word-break:break-word;"><?= htmlspecialchars($errorException->getMessage()) ?></div>
        <div style="color:#94a3b8;font-size:11px;margin-top:8px;">ไฟล์: <?= htmlspecialchars($errorException->getFile()) ?> : บรรทัดที่ <?= $errorException->getLine() ?></div>
      </div>
    <?php endif; ?>

    <div style="margin-top:24px;display:flex;gap:12px;justify-content:center;">
      <a class="btn btn-primary" href="<?= BASE_URL ?>/">กลับหน้าแรก</a>
      <a class="btn btn-ghost" href="javascript:location.reload()">ลองโหลดใหม่</a>
    </div>
  </div>
</div>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
