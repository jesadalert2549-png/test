export default async function run(page) {
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.waitForTimeout(800);
  const header = page.locator('.apple-nav-wrapper').first();
  await header.screenshot({ path: 'C:\\xampp\\htdocs\\test\\nav_header.png' }).catch(() => page.screenshot({ path: 'C:\\xampp\\htdocs\\test\\nav_header.png' }));
  // open dropdown
  const trigger = page.locator('[data-dropdown-trigger]').first();
  await trigger.click().catch(() => { });
  await page.waitForTimeout(400);
  await page.locator('.apple-fabs-header').evaluate(el => el.style.display = 'none').catch(() => { });
  await page.screenshot({ path: 'C:\\xampp\\htdocs\\test\\nav_dropdown.png' });
  return { ok: true };
}
