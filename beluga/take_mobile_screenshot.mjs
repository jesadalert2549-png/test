export default async function run(page, ui) {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('http://127.0.0.1/test/beluga/public/', { waitUntil: 'networkidle' });

  // Scroll down a bit to see the discovery showcase cards
  const el = await page.$('#discoveryGrid');
  if (el) {
    await el.scrollIntoViewIfNeeded();
  }
  await page.waitForTimeout(600);
  await page.screenshot({ path: 'mobile_before.png', fullPage: false });
  return { ok: true, scrolled: !!el };
}
