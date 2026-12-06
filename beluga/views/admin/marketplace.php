<?php
use Beluga\Core\{Database, RBAC, Security};

$db = Database::i();
$metricQueries = [
  'users' => ['users.view', 'SELECT COUNT(*) FROM users'],
  'active_listings' => ['listings.view', "SELECT COUNT(*) FROM listings WHERE status='active'"],
  'pending_listings' => ['listings.view', "SELECT COUNT(*) FROM listings WHERE status='pending'"],
  'boosted_listings' => ['listings.view', 'SELECT COUNT(*) FROM listings WHERE boosted_at IS NOT NULL'],
  'pending_verifications' => ['verifications.review', "SELECT COUNT(*) FROM user_verifications WHERE status='pending'"],
  'pending_payments' => ['payments.view', "SELECT COUNT(*) FROM payments WHERE status IN ('pending','pending_verification','processing')"],
  'dynamic_attributes' => ['categories.attributes', 'SELECT COUNT(*) FROM category_attributes'],
  'packages' => ['packages.view', 'SELECT COUNT(*) FROM packages'],
  'payment_accounts' => ['payments.configure', 'SELECT COUNT(*) FROM payment_accounts'],
  'media_assets' => ['media.manage', 'SELECT COUNT(*) FROM site_assets'],
  'homepage_sections' => ['homepage.view', 'SELECT COUNT(*) FROM homepage_sections'],
  'pages' => ['pages.view', 'SELECT COUNT(*) FROM pages'],
  'navigation_menus' => ['nav.view', 'SELECT COUNT(*) FROM nav_menus'],
  'redirects' => ['seo.view', 'SELECT COUNT(*) FROM redirects'],
  'chat_threads' => ['inbox.view', 'SELECT COUNT(*) FROM chat_threads'],
];
$metrics = [];
foreach ($metricQueries as $key => [$permission, $query]) {
  if (RBAC::can($permission)) $metrics[$key] = (int)$db->val($query);
}
if (RBAC::can('settings.view') || RBAC::can('settings.edit')) {
  $metrics['settings'] = (int)$db->val('SELECT COUNT(*) FROM settings');
}

$summaryStats = [];
foreach ([
  ['metric' => 'active_listings', 'label' => 'ประกาศที่เผยแพร่'],
  ['metric' => 'pending_listings', 'label' => 'ประกาศรอตรวจ'],
  ['metric' => 'pending_verifications', 'label' => 'คำขอ KYC รอตรวจ'],
  ['metric' => 'pending_payments', 'label' => 'รายการชำระเงินรอยืนยัน'],
] as $stat) {
  if (array_key_exists($stat['metric'], $metrics)) {
    $summaryStats[] = ['label' => $stat['label'], 'value' => $metrics[$stat['metric']]];
  }
}

$modules = [
  ['title' => 'ประกาศและการตรวจสอบ', 'description' => 'ตรวจข้อมูลจริงของประกาศ ผู้ขาย รูปภาพ และสเปก', 'url' => '/admin/listings', 'permission' => 'listings.view', 'metric' => 'pending_listings', 'metric_label' => 'รายการรอตรวจ'],
  ['title' => 'Boost ประกาศ', 'description' => 'ดูประวัติการดันประกาศและเวลาที่อัปเดตจากระบบ', 'url' => '/admin/boosts', 'permission' => 'listings.view', 'metric' => 'boosted_listings', 'metric_label' => 'ประกาศที่เคย Boost'],
  ['title' => 'ตัวกรองและสเปกหมวดหมู่', 'description' => 'จัดการ Attribute Schema ที่ใช้กับฟอร์มและการค้นหา', 'url' => '/admin/categories', 'permission' => 'categories.attributes', 'metric' => 'dynamic_attributes', 'metric_label' => 'ฟิลด์จากฐานข้อมูล'],
  ['title' => 'ยืนยันตัวตนผู้ขาย', 'description' => 'ตรวจคำขอ KYC และสถานะการอนุมัติ', 'url' => '/admin/verifications', 'permission' => 'verifications.review', 'metric' => 'pending_verifications', 'metric_label' => 'รอตรวจ'],
  ['title' => 'แพ็กเกจ', 'description' => 'จัดการรายการแพ็กเกจที่มีผลกับการลงประกาศ', 'url' => '/admin/packages', 'permission' => 'packages.view', 'metric' => 'packages', 'metric_label' => 'แพ็กเกจ'],
  ['title' => 'การชำระเงิน', 'description' => 'ตรวจสอบและอนุมัติรายการชำระเงินจริง', 'url' => '/admin/payments', 'permission' => 'payments.view', 'metric' => 'pending_payments', 'metric_label' => 'รอยืนยัน'],
  ['title' => 'บัญชีรับเงินและ QR', 'description' => 'จัดการบัญชีและ QR ที่ระบบแสดงให้ผู้ใช้', 'url' => '/admin/payment-accounts', 'permission' => 'payments.configure', 'metric' => 'payment_accounts', 'metric_label' => 'บัญชีที่ตั้งค่าไว้'],
  ['title' => 'Homepage Builder', 'description' => 'จัดการ Section หน้าแรกที่เชื่อมกับฐานข้อมูล', 'url' => '/admin/homepage', 'permission' => 'homepage.view', 'metric' => 'homepage_sections', 'metric_label' => 'Section'],
  ['title' => 'Page CMS', 'description' => 'สร้างและเผยแพร่หน้าเนื้อหาของเว็บไซต์', 'url' => '/admin/pages', 'permission' => 'pages.view', 'metric' => 'pages', 'metric_label' => 'หน้า'],
  ['title' => 'Navigation', 'description' => 'จัดการเมนูนำทางที่บันทึกในระบบ', 'url' => '/admin/navigation', 'permission' => 'nav.view', 'metric' => 'navigation_menus', 'metric_label' => 'เมนู'],
  ['title' => 'Media Manager', 'description' => 'จัดการภาพและไฟล์สื่อที่เว็บไซต์ใช้งาน', 'url' => '/admin/media', 'permission' => 'media.manage', 'metric' => 'media_assets', 'metric_label' => 'ไฟล์สื่อ'],
  ['title' => 'กล่องข้อความ', 'description' => 'ตรวจดูบทสนทนา Beluga Chat และข้อความช่องทางภายนอก พร้อมบันทึก Audit Log', 'url' => '/admin/inbox', 'permission' => 'inbox.view', 'metric' => 'chat_threads', 'metric_label' => 'บทสนทนาในระบบ'],
  ['title' => 'ผู้ใช้และทีมงาน', 'description' => 'จัดการบัญชีผู้ใช้ ทีมงาน และสิทธิ์ตาม RBAC', 'url' => '/admin/users', 'permission' => 'users.view', 'metric' => 'users', 'metric_label' => 'บัญชีผู้ใช้'],
  ['title' => 'ช่องทางข้อความ', 'description' => 'จัดการการเชื่อมต่อช่องทางข้อความที่เว็บไซต์ตั้งค่าไว้', 'url' => '/admin/integrations', 'permission' => 'settings.edit', 'metric' => 'settings', 'metric_label' => 'รายการตั้งค่า'],
  ['title' => 'ตั้งค่าเว็บไซต์', 'description' => 'ดูค่าการตั้งค่าเว็บไซต์ที่บันทึกในฐานข้อมูล', 'url' => '/admin/settings', 'permission' => 'settings.view', 'metric' => 'settings', 'metric_label' => 'รายการตั้งค่า'],
  ['title' => 'ทีมงาน & RBAC', 'description' => 'จัดการเจ้าหน้าที่และสิทธิ์ของแต่ละบทบาท', 'url' => '/admin/staff', 'permission' => 'staff.view', 'metric' => 'users', 'metric_label' => 'บัญชีผู้ใช้'],
  ['title' => 'SEO & Redirects', 'description' => 'จัดการข้อมูล SEO และ Redirects ของเว็บไซต์', 'url' => '/admin/seo', 'permission' => 'seo.view', 'metric' => 'redirects', 'metric_label' => 'Redirect'],
  ['title' => 'Universal Control', 'description' => 'เครื่องมือควบคุมระบบและการตั้งค่ากลาง', 'url' => '/admin/universal', 'permission' => 'settings.view', 'metric' => 'settings', 'metric_label' => 'รายการตั้งค่า'],
];

$active = '/admin/marketplace';
include BELUGA_ROOT . '/views/layouts/admin-shell.php';
?>
<h1>Marketplace Control Center</h1>
<p class="muted">ภาพรวมข้อมูลจากฐานข้อมูลจริง พร้อมทางเข้าหน้าจัดการที่ตรวจสิทธิ์ RBAC ก่อนแสดง</p>

<div class="card-grid mt-4">
  <?php foreach ($summaryStats as $stat): ?>
    <div class="card">
      <div class="muted" style="font-size:var(--fs-sm)"><?= Security::e($stat['label']) ?></div>
      <div class="price" style="font-size:var(--fs-3xl);font-weight:700"><?= number_format($stat['value']) ?></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="card-grid mt-4">
  <?php foreach ($modules as $module): ?>
    <?php if (!RBAC::can($module['permission'])) continue; ?>
    <a class="card" href="<?= BASE_URL . Security::e($module['url']) ?>" style="text-decoration:none;color:inherit;">
      <div class="row" style="justify-content:space-between;align-items:flex-start;gap:var(--sp-3);">
        <h2 style="font-size:var(--fs-lg);font-weight:700;"><?= Security::e($module['title']) ?></h2>
        <span class="badge"><?= number_format($metrics[$module['metric']]) ?> <?= Security::e($module['metric_label']) ?></span>
      </div>
      <p class="muted mt-2"><?= Security::e($module['description']) ?></p>
      <span class="btn btn-sm btn-ghost mt-3">เปิดหน้าจัดการ →</span>
    </a>
  <?php endforeach; ?>
</div>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
