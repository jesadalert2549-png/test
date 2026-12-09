export default async function run(page, ui) {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('http://localhost/test/', { waitUntil: 'networkidle' });

  // Scroll to discovery section
  const el = await page.$('.all-in-one-discovery, #discovery-showcase');
  if (el) {
    await el.scrollIntoViewIfNeeded();
    await page.waitForTimeout(300);
    await page.screenshot({ path: 'mobile-discovery-view.png' });
  } else {
    // scroll down 500px
    await page.evaluate(() => window.scrollBy(0, 600));
    await page.waitForTimeout(300);
    await page.screenshot({ path: 'mobile-discovery-view.png' });
  }
  return { ok: true };
}