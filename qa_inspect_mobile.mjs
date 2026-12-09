export default async function run(page, ui) {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('http://localhost/test/', { waitUntil: 'networkidle' });

  // 1. Capture top hero & category pills
  await page.screenshot({ path: 'mobile-top.png' });

  // 2. Scroll to discovery showcase
  const discovery = await page.$('.all-in-one-discovery');
  if (discovery) {
    await discovery.scrollIntoViewIfNeeded();
    await page.waitForTimeout(300);
    await page.screenshot({ path: 'mobile-discovery.png' });
  }

  // 3. Scroll to listing grid
  const grid = await page.$('.kingdom-listing-grid');
  if (grid) {
    await grid.scrollIntoViewIfNeeded();
    await page.waitForTimeout(300);
    await page.screenshot({ path: 'mobile-grid.png' });
  }

  // Check card dimensions in the grid
  const cardMetrics = await page.evaluate(() => {
    const cards = Array.from(document.querySelectorAll('.kingdom-listing-grid .apple-listing-card'));
    return cards.map(c => {
      const rect = c.getBoundingClientRect();
      const media = c.querySelector('.apple-card-media');
      const mediaRect = media ? media.getBoundingClientRect() : null;
      const compareBtn = c.querySelector('.apple-card-compare-btn');
      const compareVisible = compareBtn ? window.getComputedStyle(compareBtn).display : 'none';
      return {
        cardWidth: Math.round(rect.width),
        cardHeight: Math.round(rect.height),
        mediaHeight: mediaRect ? Math.round(mediaRect.height) : 0,
        compareVisible: compareVisible
      };
    });
  });

  return { cardMetrics };
}
