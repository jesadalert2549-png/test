<?php
/**
 * Page CMS renderer (slug matched)
 */
use Beluga\Core\{Database, Security};
$title = !empty($page['seo_title']) ? $page['seo_title'] : $page['title'];
include BELUGA_ROOT . '/views/layouts/head.php';
?>
<header class="topbar">
  <a class="brand" href="<?= BASE_URL ?>/">Beluga<span>.com</span></a>
  <div class="row spread" style="flex:1"><div></div>
    <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/">หน้าแรก</a>
  </div>
</header>
<main style="max-width:860px;margin:0 auto;padding:var(--sp-6) var(--sp-4)">
  <article class="glass panel">
    <h1 style="font-size:var(--fs-2xl);margin-bottom:var(--sp-4)"><?= Security::e($page['title']) ?></h1>
    <div class="page-content" style="line-height:1.8">
      <?= $page['content_html'] /* Trust: CMS content authored only by staff with pages.edit */ ?>
    </div>
  </article>
</main>
<?php include BELUGA_ROOT . '/views/layouts/footer.php'; ?>
