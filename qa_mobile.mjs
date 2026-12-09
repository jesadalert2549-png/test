export default async function run(page, ui) {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('http://localhost/test/', { waitUntil: 'networkidle' });
  await page.screenshot({ path: 'mobile-viewport-before.png', fullPage: false });
  // Also scroll down to the discovery showcase / listing cards
  const el = await page.$('.kingdom-listing-grid, .apple-listing-card');
  if (el) {
    await el.scrollIntoViewIfNeeded();
    await page.waitForTimeout(400);
    await page.screenshot({ path: 'mobile-cards-before.png', fullPage: false });
  }
  return { done: true };
}
