export default async function run(page, ui) {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('http://localhost/test/', { waitUntil: 'networkidle' });
  await page.waitForTimeout(1000);

  // Scroll down to the discovery showcase section where the 2-column grid is
  const grid = page.locator('#infinite-discovery-grid, .apple-discovery-grid, .kingdom-listing-grid').first();
  if (await grid.count() > 0) {
    await grid.scrollIntoViewIfNeeded();
    await page.waitForTimeout(800);
  }

  await page.screenshot({ path: 'test_mobile_current.png', fullPage: false });
  return { ok: true };
}
