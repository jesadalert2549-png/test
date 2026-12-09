export default async function run(page, ui) {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('http://127.0.0.1/test/beluga/public/', { waitUntil: 'domcontentloaded' });
  await page.waitForTimeout(1000);

  // Scroll down slightly to showcase listing grid
  await page.evaluate(() => {
    const grid = document.querySelector('.kingdom-listing-grid, .kingdom-trending-grid');
    if (grid) grid.scrollIntoView({ behavior: 'instant', block: 'center' });
  });
  await page.waitForTimeout(500);
  await page.screenshot({ path: 'mobile_before.png' });
  return { ok: true };
}
