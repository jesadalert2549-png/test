export default async function run(page, ui) {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('http://localhost/test/', { waitUntil: 'networkidle' });

  // Scroll down to Discovery showcase / grid
  const grid = page.locator('#discoveryGrid');
  if (await grid.count() > 0) {
    await grid.scrollIntoViewIfNeeded();
  } else {
    const cards = page.locator('.kingdom-listing-grid');
    if (await cards.count() > 0) {
      await cards.first().scrollIntoViewIfNeeded();
    }
  }
  await page.waitForTimeout(1000);
  await page.screenshot({ path: 'c:/xampp/htdocs/test/mobile_homepage_grid.png' });
  return { success: true };
}
